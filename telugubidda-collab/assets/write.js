/* Members' writing page: formatting editor (WordPress's TinyMCE), fields per kind, keep-as-you-type copy on the device, preview, save via tb/v1/me/posts. */
(function () {
  'use strict';
  var form = document.getElementById('tbw-form');
  if (!form || !window.TBW) return;

  var $ = function (s) { return form.querySelector(s); };
  var id = parseInt(form.dataset.id, 10) || 0;
  var msg = document.getElementById('tbw-msg');
  var photoIn = $('#tbw-photo-in'), photoImg = $('#tbw-photo-img'), photoRm = $('#tbw-photo-rm');
  var photoLabel = form.querySelector('label[for="tbw-photo-in"]');
  var removePhoto = false, dirty = false, busy = false;
  var TEXT = ['title', 'body', 'meaning', 'source'];
  var key = function () { return 'tbw:' + TBW.user + ':' + (id || 'new'); };
  var ed = null; // the editor, once it has started; until then (or if it can't load) the plain text box
  function getBody() { return ed ? ed.getContent() : form.elements.body.value; }
  function setBody(v) { if (ed) ed.setContent(v || ''); else form.elements.body.value = v || ''; }
  function isPoem() { var t = form.querySelector('input[name=type]:checked'); return !!t && t.dataset.poem === '1'; }

  function say(text, err) {
    msg.textContent = text;
    msg.className = 'tbw-msg' + (err ? ' tbw-err' : '');
    msg.hidden = !text;
    if (text) msg.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }
  function type() { var r = form.querySelector('input[name=type]:checked'); return r ? r : null; }
  function values() {
    var o = form.querySelector('input[name=origin]:checked');
    var v = { type: type() ? type().value : '', origin: o ? o.value : '' };
    TEXT.forEach(function (n) { v[n] = n === 'body' ? getBody() : form.elements[n].value; });
    return v;
  }

  /* fields shown for each kind */
  function showFields() {
    var t = type();
    var f = t ? t.dataset.fields.split(' ') : ['title', 'body'];
    form.querySelectorAll('[data-for]').forEach(function (el) {
      el.hidden = !el.dataset.for.split(' ').some(function (n) { return f.indexOf(n) > -1; });
    });
    form.querySelectorAll('[data-opt]').forEach(function (el) { el.hidden = f.indexOf(el.dataset.opt) < 0; });
    var muggu = t && t.value === 'muggu';
    var opt = form.querySelector('[data-opt-photo]');
    if (opt) opt.textContent = muggu ? '(తప్పనిసరి)' : '(ఐచ్ఛికం)';
    var title = form.elements.title;
    title.placeholder = t ? t.dataset.hint : '';
    var poem = isPoem();
    form.querySelectorAll('[data-kind]').forEach(function (el) { el.hidden = el.dataset.kind !== (poem ? 'poem' : 'prose'); });
    if (ed && ed.getBody()) ed.getBody().classList.toggle('tbw-poem', poem);
    var o = form.querySelector('input[name=origin]:checked');
    var help = document.getElementById('tbw-origin-help');
    help.textContent = o ? o.dataset.help : '';
    help.hidden = !(o && o.dataset.help);
    var other = o && o.value === 'other';
    document.getElementById('tbw-source-label').textContent = other ? 'రచయిత పేరు, మూలం' : 'మూలం';
    document.getElementById('tbw-source-opt').textContent = other ? '(తప్పనిసరి: రచయిత, పుస్తకం లేదా లింక్)' : (o && o.value === 'folk' ? '(తెలిస్తే: కవి, పుస్తకం, ఊరు)' : '(ఐచ్ఛికం: కవి, పుస్తకం, ఊరు, లింక్)');
  }

  /* a copy on this device, so a locked phone or a lost connection loses nothing */
  var timer;
  function keep() {
    dirty = true;
    clearTimeout(timer);
    timer = setTimeout(function () {
      try { localStorage.setItem(key(), JSON.stringify({ t: Date.now(), v: values() })); } catch (e) {}
    }, 400);
  }
  function restore() {
    var raw; try { raw = localStorage.getItem(key()); } catch (e) {}
    if (!raw) return;
    var saved; try { saved = JSON.parse(raw).v; } catch (e) { return; }
    var now = values();
    if (JSON.stringify(saved) === JSON.stringify(now)) return;
    var orig = now;
    if (saved.type) { var r = form.querySelector('input[name=type][value="' + saved.type + '"]'); if (r) r.checked = true; }
    if (saved.origin) { var ro = form.querySelector('input[name=origin][value="' + saved.origin + '"]'); if (ro) ro.checked = true; }
    TEXT.forEach(function (n) { if (typeof saved[n] === 'string') { if (n === 'body') setBody(saved[n]); else form.elements[n].value = saved[n]; } });
    dirty = true;
    say('మీరు దాచని రచనను ఈ పరికరం నుండి తిరిగి తెచ్చాం.');
    var undo = document.createElement('button');
    undo.type = 'button'; undo.className = 'tbw-link'; undo.textContent = ' వద్దు, పాతదే ఉంచండి';
    undo.addEventListener('click', function () {
      if (orig.type) { var r2 = form.querySelector('input[name=type][value="' + orig.type + '"]'); if (r2) r2.checked = true; }
      TEXT.forEach(function (n) { if (n === 'body') setBody(orig[n]); else form.elements[n].value = orig[n]; });
      try { localStorage.removeItem(key()); } catch (e) {}
      dirty = false; say(''); showFields(); preview();
    });
    msg.appendChild(undo);
  }

  /* preview: the editor's HTML copied node by node, keeping only the tags the server keeps */
  var prevBody = form.querySelector('.tbw-preview-body');
  var SAFE = { P: 1, BR: 1, STRONG: 1, EM: 1, B: 1, I: 1, H3: 1, H4: 1, BLOCKQUOTE: 1, UL: 1, OL: 1, LI: 1, A: 1 };
  function el(tag, text) { var e = document.createElement(tag); if (text) e.textContent = text; return e; }
  function copySafe(from, to) {
    from.childNodes.forEach(function (n) {
      if (n.nodeType === 3) { to.appendChild(document.createTextNode(n.nodeValue)); return; }
      if (n.nodeType !== 1) return;
      if (!SAFE[n.tagName]) { copySafe(n, to); return; }
      var c = document.createElement(n.tagName);
      if (n.tagName === 'A') { var h = n.getAttribute('href') || ''; if (/^(https?:|mailto:)/i.test(h)) c.href = h; c.rel = 'nofollow noopener'; }
      copySafe(n, c); to.appendChild(c);
    });
  }
  function paras(parent, text) {
    text.trim().split(/\n\s*\n/).forEach(function (p) {
      p = p.trim(); if (!p) return;
      var e = el('p');
      p.split('\n').forEach(function (line, i) { if (i) e.appendChild(el('br')); e.appendChild(document.createTextNode(line)); });
      parent.appendChild(e);
    });
  }
  function preview() {
    var v = values();
    prevBody.textContent = '';
    prevBody.classList.toggle('tbw-poem', isPoem());
    if (photoImg && !photoImg.hidden && photoImg.src) { var im = el('img'); im.src = photoImg.src; im.alt = ''; im.style.maxWidth = '100%'; prevBody.appendChild(im); }
    prevBody.appendChild(el('h2', v.title || '(శీర్షిక)'));
    var f = type() ? type().dataset.fields : 'body';
    if (/body/.test(f)) {
      var doc = new DOMParser().parseFromString(/</.test(v.body) ? v.body : '', 'text/html'); // inert: nothing runs
      if (/</.test(v.body)) copySafe(doc.body, prevBody); else paras(prevBody, v.body);
    }
    if (/meaning/.test(f) && v.meaning.trim()) { prevBody.appendChild(el('h3', 'తాత్పర్యము')); paras(prevBody, v.meaning); }
    var src = v.source.trim(), credit = '';
    if (v.origin === 'other') credit = 'రచన / మూలం: ' + src;
    else if (v.origin === 'folk') credit = src ? 'మూలం: ' + src : 'జానపదం / సంప్రదాయం';
    else if (src) credit = 'మూలం: ' + src;
    if (credit) { var s = el('p'); s.appendChild(el('em', credit)); prevBody.appendChild(s); }
  }

  /* photo */
  photoIn.addEventListener('change', function () {
    var f = photoIn.files[0];
    if (!f) return;
    if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) < 0) { photoIn.value = ''; return say('JPG, PNG లేదా WEBP ఫొటో మాత్రమే.', true); }
    if (f.size > 5 * 1024 * 1024) { photoIn.value = ''; return say('ఫొటో 5MB లోపు ఉండాలి. చిన్న ఫొటో ఎంచుకోండి.', true); }
    photoImg.src = URL.createObjectURL(f); photoImg.hidden = false; photoRm.hidden = false;
    photoLabel.textContent = 'ఫొటో మార్చండి';
    removePhoto = false; dirty = true; say(''); preview();
  });
  photoRm.addEventListener('click', function () {
    photoIn.value = ''; photoImg.hidden = true; photoImg.removeAttribute('src'); photoRm.hidden = true;
    photoLabel.textContent = 'ఫొటో ఎంచుకోండి';
    removePhoto = true; dirty = true; preview();
  });

  /* save */
  function check(submit) {
    if (!type()) return 'ఏం పంపుతున్నారో (సామెత, పద్యం…) ఎంచుకోండి.';
    if (!submit) return '';
    var t = type().value, f = type().dataset.fields, v = values();
    if (t !== 'muggu' && !v.title.trim()) return 'శీర్షిక రాయండి.';
    var words = v.body.replace(/<[^>]*>/g, '').replace(/&nbsp;|\s/g, '');
    if (/(^| )body( |$)/.test(f) && !words) return 'రచనను రాయండి.';
    if (t === 'muggu' && photoImg.hidden) return 'ముగ్గు ఫొటో జతచేయండి.';
    if (!v.origin) return 'ఇది ఎవరి రచనో ఎంచుకోండి.';
    if (v.origin === 'other' && !v.source.trim()) return 'వేరొకరి రచనకు రచయిత పేరు, మూలం రాయండి.';
    if (!form.elements.agree.checked) return 'పంపే ముందు నియమాలను అంగీకరించండి (కింద టిక్ చేయండి).';
    return '';
  }
  function save(submit) {
    if (busy) return;
    var problem = check(submit);
    if (problem) return say(problem, true);
    var fd = new FormData();
    var v = values();
    Object.keys(v).forEach(function (k) { fd.append(k, v[k]); });
    fd.append('submit', submit ? '1' : '0');
    if (form.elements.agree.checked) fd.append('agree', '1');
    if (photoIn.files[0]) fd.append('photo', photoIn.files[0]);
    if (removePhoto) fd.append('remove_photo', '1');
    busy = true;
    var btns = form.querySelectorAll('.tbw-actions button');
    btns.forEach(function (b) { b.disabled = true; });
    say(photoIn.files[0] ? 'ఫొటోతో సహా పంపుతున్నాం…' : 'దాస్తున్నాం…');
    fetch(TBW.api + (id ? '/' + id : ''), { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-WP-Nonce': TBW.nonce } })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (!res.ok) throw new Error(res.j && res.j.message ? res.j.message : 'దాచలేకపోయాం. మళ్ళీ ప్రయత్నించండి.');
        try { localStorage.removeItem(key()); } catch (e) {}
        dirty = false;
        if (submit) { location.href = TBW.list + '?sent=1'; return; }
        id = res.j.id; form.dataset.id = id;
        history.replaceState(null, '', TBW.list + id + '/');
        photoIn.value = ''; removePhoto = false;
        say('చిత్తు ప్రతిగా దాచాం. ఎప్పుడైనా వచ్చి పూర్తి చేసి పంపవచ్చు.');
      })
      .catch(function (e) {
        say(e.message && !/fetch|network/i.test(e.message) ? e.message : 'ఇంటర్నెట్ కనెక్షన్ లేదు. మీ రచన ఈ పరికరంలో భద్రంగా ఉంది; కనెక్షన్ వచ్చాక మళ్ళీ నొక్కండి.', true);
      })
      .then(function () { busy = false; btns.forEach(function (b) { b.disabled = false; }); });
  }
  form.addEventListener('submit', function (e) { e.preventDefault(); save(true); });
  form.querySelector('[data-submit="0"]').addEventListener('click', function () { save(false); });

  var del = document.getElementById('tbw-delete');
  if (del) del.addEventListener('click', function () {
    if (!confirm('ఈ రచనను తొలగించాలా?')) return;
    fetch(TBW.api + '/' + id, { method: 'DELETE', credentials: 'same-origin', headers: { 'X-WP-Nonce': TBW.nonce } })
      .then(function (r) { if (!r.ok) throw new Error(); try { localStorage.removeItem(key()); } catch (e) {} dirty = false; location.href = TBW.list; })
      .catch(function () { say('తొలగించలేకపోయాం. మళ్ళీ ప్రయత్నించండి.', true); });
  });

  form.addEventListener('input', function (e) { if (e.target.type !== 'file') { keep(); if (e.target.name === 'type') showFields(); preview(); } });
  form.addEventListener('change', function (e) { if (e.target.name === 'type' || e.target.name === 'origin') { showFields(); keep(); preview(); } });
  window.addEventListener('beforeunload', function (e) { if (dirty && !busy) { e.preventDefault(); e.returnValue = ''; } });

  function start() { restore(); showFields(); preview(); }

  if (window.tinymce && TBW.tinymce) {
    tinymce.baseURL = TBW.tinymce;
    tinymce.suffix = '.min';
    tinymce.init({
      selector: '#tbw-body',
      menubar: false, statusbar: false, branding: false, inline: false,
      plugins: 'lists paste link',
      toolbar: 'bold italic tbh blockquote bullist numlist link | undo redo',
      skin_url: TBW.tinymce + '/skins/lightgray',
      content_css: TBW.content,
      min_height: 320, height: 360, resize: true,
      entity_encoding: 'raw', convert_urls: false,
      valid_elements: 'p,br,strong/b,em/i,h3,h4,blockquote,ul,ol,li,a[href]',
      paste_word_valid_elements: 'p,br,strong,b,em,i,h3,h4,blockquote,ul,ol,li,a[href]',
      paste_webkit_styles: 'none', paste_retain_style_properties: 'none',
      link_title: false, target_list: false, link_assume_external_targets: true,
      setup: function (e) {
        e.addButton('tbh', { text: 'శీర్షిక', tooltip: 'ఉపశీర్షిక', onclick: function () { e.execCommand('mceToggleFormat', false, 'h3'); } });
        e.on('input change keyup undo redo ExecCommand', function () { keep(); preview(); });
      },
      init_instance_callback: function (e) {
        ed = e;
        e.getBody().setAttribute('aria-labelledby', 'tbw-body-label');
        start();
      }
    }).then(function (eds) { if (!eds || !eds.length) start(); }, start); // editor could not start: plain text box
  } else {
    start();
  }
})();
