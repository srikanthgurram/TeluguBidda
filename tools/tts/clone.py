#!/usr/bin/env python3
"""
Read a story aloud in a copied voice: AI4Bharat IndicF5 (MIT licence), run on this computer.

It needs one short recording of the voice (5–12 seconds of clear Telugu speech) and the exact
words said in it. Use only the voice of someone who has agreed in writing that it may be used to
make new speech for the site. Members' recordings on the site do not carry that permission.

The voice recording and the MP3s made from it stay on this computer (tools/tts/voices/ and
tools/tts/out/ are not committed). Nothing is sent anywhere; the model is downloaded once.

Setup (once):
    python3 -m venv ~/tb-clone
    ~/tb-clone/bin/pip install git+https://github.com/ai4bharat/IndicF5.git lameenc soundfile

The voice: put the recording in tools/tts/voices/, e.g. amma.m4a (any format the Mac can open:
m4a from the iPhone Voice Memos app, wav, mp3) and next to it amma.txt with exactly the words said.

Use:
    ~/tb-clone/bin/python tools/tts/clone.py list                       # the stories, numbered
    ~/tb-clone/bin/python tools/tts/clone.py story 1 --voice amma       # story 1 → tools/tts/out/
    ~/tb-clone/bin/python tools/tts/clone.py story "దాహం వేసిన కాకి" --voice amma
    ~/tb-clone/bin/python tools/tts/clone.py say "ఒక అడవిలో ఒక సింహం ఉండేది." --voice amma

The first run downloads the model (about 1.5 GB). A story takes a few minutes on a Mac.
Listen to every file before it goes on the site: a copied voice can still misread a word.
"""
import argparse
import glob
import os
import re
import subprocess
import sys
import tempfile

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '..', '..'))
VOICES = os.path.join(HERE, 'voices')
OUT = os.path.join(HERE, 'out')
SR = 24000  # IndicF5's output rate

sys.path.insert(0, os.path.join(ROOT, 'tools', 'stories'))
from make_wxr import parse  # noqa: E402  (the same reader that makes the WordPress import)


def stories():
    out = []
    for f in sorted(glob.glob(os.path.join(ROOT, 'content', 'kids-stories', '*.md'))):
        if os.path.basename(f) == 'README.md':
            continue
        md = open(f, encoding='utf-8').read()
        # only the story sections (notes and tables in a file have no "level:" line)
        md = '\n---\n'.join(c for c in re.split(r'^---\s*$', md, flags=re.M) if re.search(r'^level:\s*[123]\s*$', c, re.M))
        out += parse(md)
    return out


def find_story(which):
    all_ = stories()
    if which.isdigit() and 1 <= int(which) <= len(all_):
        return all_[int(which) - 1]
    for s in all_:
        if s['title'] == which.strip():
            return s
    sys.exit('No story %r. See: clone.py list' % which)


def script_for(s):
    """What is read: the title, the story, then the moral (the hard-words list is left out)."""
    parts = [[s['title']]]
    parts += [[p] for p in s['story']]
    if s['moral']:
        parts.append(['ఈ కథలో నీతి: ' + ' '.join(s['moral'].split())])
    return parts


def pieces(paragraph, limit=180):
    """Split a paragraph into pieces the model reads well (it drifts on long text): whole
    sentences, joined while they stay under `limit` characters."""
    sents = [x.strip() for x in re.split(r'(?<=[.!?।])\s+', paragraph) if x.strip()]
    out, cur = [], ''
    for x in sents:
        if cur and len(cur) + 1 + len(x) > limit:
            out.append(cur)
            cur = x
        else:
            cur = (cur + ' ' + x).strip()
    if cur:
        out.append(cur)
    return out


def load_voice(name):
    base = os.path.join(VOICES, name)
    txt = base + '.txt'
    clips = [f for f in glob.glob(base + '.*') if not f.endswith('.txt')]
    if not clips or not os.path.exists(txt):
        sys.exit('Need %s.<m4a|wav|mp3> and %s.txt (the exact words said) in tools/tts/voices/' % (name, name))
    words = ' '.join(open(txt, encoding='utf-8').read().split())
    if not words:
        sys.exit('%s is empty: write the exact words said in the recording' % txt)
    # 24 kHz mono WAV, made with the Mac's own afconvert (no ffmpeg needed)
    wav = os.path.join(tempfile.mkdtemp(), name + '.wav')
    subprocess.run(['afconvert', '-f', 'WAVE', '-d', 'LEI16@%d' % SR, '-c', '1', clips[0], wav], check=True)
    import soundfile as sf
    secs = sf.info(wav).duration
    if secs < 3 or secs > 15:
        print('Note: the recording is %.1f s; 5–12 s of clear speech works best.' % secs)
    return wav, words


MODEL = []


def model():
    if not MODEL:
        from transformers import AutoModel
        print('Loading IndicF5 (the first time it downloads about 1.5 GB)...')
        MODEL.append(AutoModel.from_pretrained('ai4bharat/IndicF5', trust_remote_code=True))
    return MODEL[0]


def speak(text, voice):
    import numpy as np
    a = model()(text, ref_audio_path=voice[0], ref_text=voice[1])
    a = np.asarray(a)
    if a.dtype == np.int16:
        a = a.astype(np.float32) / 32768.0
    return a.astype(np.float32).reshape(-1)


def save_mp3(audio, path):
    import lameenc
    import numpy as np
    peak = float(np.max(np.abs(audio))) or 1.0
    pcm = (np.clip(audio / max(peak, 1e-6) * 0.9, -1, 1) * 32767).astype(np.int16)
    enc = lameenc.Encoder()
    enc.set_bit_rate(64)
    enc.set_in_sample_rate(SR)
    enc.set_channels(1)
    enc.set_quality(2)
    data = enc.encode(pcm.tobytes()) + enc.flush()
    os.makedirs(os.path.dirname(path), exist_ok=True)
    open(path, 'wb').write(data)
    print('Wrote %s (%.1f min)' % (os.path.relpath(path, ROOT), len(audio) / SR / 60))


def read_aloud(paragraphs, voice, path):
    import numpy as np
    gap = lambda s: np.zeros(int(SR * s), dtype=np.float32)  # noqa: E731
    out, total = [], sum(len(pieces(p)) for para in paragraphs for p in para)
    n = 0
    for i, para in enumerate(paragraphs):
        for p in para:
            for bit in pieces(p):
                n += 1
                print('  %d/%d  %s' % (n, total, bit[:60]))
                out += [speak(bit, voice), gap(0.35)]
        out.append(gap(1.0 if i == 0 else 0.6))  # longer after the title and between paragraphs
    save_mp3(np.concatenate(out), path)


def slug(t):
    return re.sub(r'[^\w]+', '-', t, flags=re.U).strip('-')[:60] or 'story'


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = ap.add_subparsers(dest='cmd', required=True)
    sub.add_parser('list')
    st = sub.add_parser('story')
    st.add_argument('which', help='number from "list", or the exact title')
    st.add_argument('--voice', required=True, help='name of the recording in tools/tts/voices/ (without extension)')
    sy = sub.add_parser('say')
    sy.add_argument('text')
    sy.add_argument('--voice', required=True)
    a = ap.parse_args()

    if a.cmd == 'list':
        for i, s in enumerate(stories(), 1):
            print('%3d  %s' % (i, s['title']))
        return
    voice = load_voice(a.voice)
    if a.cmd == 'say':
        read_aloud([[a.text]], voice, os.path.join(OUT, a.voice, 'say.mp3'))
    else:
        s = find_story(a.which)
        read_aloud(script_for(s), voice, os.path.join(OUT, a.voice, slug(s['title']) + '.mp3'))


if __name__ == '__main__':
    main()
