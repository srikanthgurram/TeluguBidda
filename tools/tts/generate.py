#!/usr/bin/env python3
"""
Make the kids' audio clips: the word on each letter card (వీణ, చేప) and the ఒత్తులు words.

Letters and గుణింతాలు get no clips on purpose. Tested in December 2026 with Indic Parler-TTS: said on their
own (or even as a whole chanted row) they come out wrong: long vowels no longer than short ones (కా = క,
కీ = కి, కూ = కు), an extra syllable after a bare letter (క = "kaka", చ = "chana"), rare letters misread (ఙ).
On the page they fall back to the device's Telugu voice. Correct letter audio needs a human recording.

Reads  telugubidda-home/includes/kids-data.json
Writes telugubidda-home/assets/audio/<key>.mp3 and assets/audio/index.json
       (key = first 12 hex chars of md5(text), the same rule as tb_kids_key() in kids.php)

Only the Telugu letters and words below are sent to the provider; nothing about the site or
its visitors. Clips that already exist are skipped, so it is safe to run again after editing
the word list. Then rebuild the plugin zip and upload it.

Free, no account (recommended): AI4Bharat Indic Parler-TTS, Apache-2.0, runs on this computer.
    python3 -m venv ~/tb-tts && ~/tb-tts/bin/pip install torch lameenc soundfile \
        git+https://github.com/huggingface/parler-tts.git
    ~/tb-tts/bin/python tools/tts/generate.py parler      # first run downloads the model (~3.7 GB)

Cloud providers instead (the key stays in your shell, never in the repo):
    GOOGLE_TTS_KEY=...                         python3 tools/tts/generate.py google
    AZURE_TTS_KEY=... AZURE_TTS_REGION=centralindia python3 tools/tts/generate.py azure
    python3 tools/tts/generate.py list        # just print what would be made

Voices: Google te-IN-Standard-A (female; set GOOGLE_TTS_VOICE to change),
        Azure te-IN-ShrutiNeural (set AZURE_TTS_VOICE=te-IN-MohanNeural for male).
"""
import base64
import hashlib
import json
import os
import sys
import time
import urllib.request
from xml.sax.saxutils import escape

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
DATA = os.path.join(ROOT, 'telugubidda-home', 'includes', 'kids-data.json')
OUT = os.environ.get('TB_AUDIO_OUT') or os.path.join(ROOT, 'telugubidda-home', 'assets', 'audio')


def texts():
    d = json.load(open(DATA, encoding='utf-8'))
    out = [r[1] for k in ('achchulu', 'hallulu') for r in d[k]]  # card words (see the note above)
    out += [r[1] for k in ('dvitva', 'samyuktha') for r in d[k]]
    seen, uniq = set(), []
    for t in out:
        if t and t not in seen:
            seen.add(t)
            uniq.append(t)
    return uniq


def key(t):
    return hashlib.md5(t.encode('utf-8')).hexdigest()[:12]


def google(text):
    k = os.environ['GOOGLE_TTS_KEY']
    body = json.dumps({
        'input': {'text': text},
        'voice': {'languageCode': 'te-IN', 'name': os.environ.get('GOOGLE_TTS_VOICE', 'te-IN-Standard-A')},
        'audioConfig': {'audioEncoding': 'MP3', 'speakingRate': 0.8, 'sampleRateHertz': 24000},
    }).encode()
    req = urllib.request.Request('https://texttospeech.googleapis.com/v1/text:synthesize',
                                 data=body, headers={'Content-Type': 'application/json', 'X-Goog-Api-Key': k})
    with urllib.request.urlopen(req, timeout=30) as r:
        return base64.b64decode(json.load(r)['audioContent'])


def azure(text):
    k, region = os.environ['AZURE_TTS_KEY'], os.environ.get('AZURE_TTS_REGION', 'centralindia')
    voice = os.environ.get('AZURE_TTS_VOICE', 'te-IN-ShrutiNeural')
    ssml = ("<speak version='1.0' xml:lang='te-IN'><voice name='%s'><prosody rate='-20%%'>%s</prosody></voice></speak>"
            % (voice, escape(text))).encode('utf-8')
    req = urllib.request.Request('https://%s.tts.speech.microsoft.com/cognitiveservices/v1' % region, data=ssml, headers={
        'Ocp-Apim-Subscription-Key': k,
        'Content-Type': 'application/ssml+xml',
        'X-Microsoft-OutputFormat': 'audio-24khz-48kbitrate-mono-mp3',
        'User-Agent': 'telugubidda-tts',
    })
    with urllib.request.urlopen(req, timeout=30) as r:
        return r.read()


PARLER = {}


def _trim(wav, sr, pad=0.1):
    """Cut silence at both ends, keeping a little padding."""
    import numpy as np
    loud = np.where(np.abs(wav) > 0.02)[0]
    if not loud.size:
        return wav
    return wav[max(0, loud[0] - int(pad * sr)):loud[-1] + int(pad * sr)]


def _first_part(wav, sr, gap=0.25):
    """Keep only the first stretch of speech, up to the first pause of `gap` seconds."""
    import numpy as np
    f = int(0.02 * sr)
    n = len(wav) // f
    if not n:
        return wav
    on = np.sqrt((wav[:n * f].reshape(n, f) ** 2).mean(1)) > 0.015
    idx = np.where(on)[0]
    if not idx.size:
        return wav
    start = end = idx[0]
    quiet = 0
    for i in range(start, n):
        if on[i]:
            end, quiet = i, 0
        else:
            quiet += 1
            if quiet * 0.02 >= gap:
                break
    pad = int(0.1 * sr)
    return wav[max(0, start * f - pad):(end + 1) * f + pad]


def _parler_gen(text, seed, cap=None):
    import numpy as np
    import torch
    m, dev = PARLER['model'], PARLER['dev']
    torch.manual_seed(seed)  # 7 first: the same voice every clip
    p = PARLER['tok'](text if text.endswith(('.', '?', '!')) else text + '.', return_tensors='pt').to(dev)
    kw = {'max_new_tokens': int(cap * 86)} if cap else {}
    with torch.no_grad():
        out = m.generate(input_ids=PARLER['desc'].input_ids, attention_mask=PARLER['desc'].attention_mask,
                         prompt_input_ids=p.input_ids, prompt_attention_mask=p.attention_mask, **kw)
    return np.atleast_1d(out.cpu().numpy().squeeze().astype('float32'))  # an empty result comes back 0-d


def _parler_short(text):
    """A word: Parler rambles on after short input, so keep only the first stretch of speech."""
    sr = PARLER['model'].config.sampling_rate
    limit = 0.25 * len(text) + 0.6
    for seed in (7, 8, 9, 10):
        wav = _first_part(_parler_gen(text, seed, limit + 1.0), sr)
        if 0.2 <= len(wav) / sr <= limit:
            return wav
    print('check by ear:', text, '%.2fs' % (len(wav) / sr), file=sys.stderr)
    return wav


def parler(text):
    """Local AI4Bharat Indic Parler-TTS: one fixed Telugu voice, slow and clear, as MP3."""
    import numpy as np
    import torch
    import lameenc
    if not PARLER:
        from parler_tts import ParlerTTSForConditionalGeneration
        from transformers import AutoTokenizer
        dev = 'mps' if torch.backends.mps.is_available() else 'cpu'
        name = 'ai4bharat/indic-parler-tts'
        model = ParlerTTSForConditionalGeneration.from_pretrained(name).to(dev)
        desc = os.environ.get('PARLER_VOICE', 'Lalitha speaks slowly and clearly in a warm, friendly voice, '
                              'like a teacher reading to a small child. Very clear audio with no background noise.')
        dtok = AutoTokenizer.from_pretrained(model.config.text_encoder._name_or_path)
        PARLER.update(dev=dev, model=model, tok=AutoTokenizer.from_pretrained(name),
                      desc=dtok(desc, return_tensors='pt').to(dev))
    sr = PARLER['model'].config.sampling_rate
    wav = _parler_short(text) if ' ' not in text.strip() else _trim(_parler_gen(text, 7), sr)
    pcm = (np.clip(wav, -1, 1) * 32767).astype('<i2').tobytes()
    enc = lameenc.Encoder()
    enc.set_bit_rate(48)
    enc.set_in_sample_rate(sr)
    enc.set_channels(1)
    enc.set_quality(2)
    return enc.encode(pcm) + enc.flush()


def main():
    mode = sys.argv[1] if len(sys.argv) > 1 else 'list'
    items = texts()
    if mode == 'list':
        for t in items:
            print(key(t), t)
        print(len(items), 'clips')
        return
    synth = {'google': google, 'azure': azure, 'parler': parler}.get(mode)
    if not synth:
        sys.exit(__doc__)
    os.makedirs(OUT, exist_ok=True)
    made = skipped = failed = 0
    for i, t in enumerate(items, 1):
        path = os.path.join(OUT, key(t) + '.mp3')
        if os.path.exists(path) and os.path.getsize(path) > 0:
            skipped += 1
            continue
        try:
            audio = synth(t)
            with open(path, 'wb') as f:
                f.write(audio)
            made += 1
        except Exception as e:  # keep going; a rerun retries what failed
            failed += 1
            print('failed', t, e, file=sys.stderr)
        if i % 50 == 0:
            print(i, '/', len(items), flush=True)
        if mode != 'parler':
            time.sleep(0.12)  # be gentle with the cloud APIs
    have = sorted(f[:-4] for f in os.listdir(OUT) if f.endswith('.mp3'))
    json.dump(have, open(os.path.join(OUT, 'index.json'), 'w'))
    print('made %d, already there %d, failed %d; index lists %d clips' % (made, skipped, failed, len(have)))


if __name__ == '__main__':
    main()
