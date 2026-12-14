/*
 * తెలుగు బిడ్డ as an app: registers the service worker, offers to install (after a few pages, easy
 * to dismiss for 30 days), shows a note when a saved page is being read offline, and reports
 * anonymous counts (see includes/pwa.php). The device remembers what it has already reported; only
 * the event name is ever sent.
 */
(function () {
  'use strict';
  var C = window.tbPwa;
  if (!C || !('serviceWorker' in navigator)) return;

  window.addEventListener('load', function () {
    navigator.serviceWorker.register(C.sw, { scope: C.scope }).catch(function () {});
  });

  function store(key, value) {
    try {
      if (value === undefined) return localStorage.getItem(key);
      localStorage.setItem(key, value);
      return value;
    } catch (e) {
      return null; // private mode or storage blocked: then nothing is counted or remembered
    }
  }
  var canStore = store('tb_app_probe', '1') === '1';

  function send(event) {
    var body = new URLSearchParams({ event: event });
    if (navigator.sendBeacon && navigator.sendBeacon(C.stats, body)) return;
    fetch(C.stats, { method: 'POST', body: body, keepalive: true, credentials: 'omit' }).catch(function () {});
  }

  var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

  /* ---------- counting (only when opened from the home-screen icon) */
  if (standalone && canStore) {
    if (!store('tb_app_first')) {
      store('tb_app_first', String(Date.now()));
      send('first_open');
    }
    var d = new Date();
    var today = d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate();
    if (store('tb_app_day') !== today) {
      store('tb_app_day', today);
      send('open');
    }
  }
  window.addEventListener('appinstalled', function () {
    send('install');
    hideBanner();
  });

  /* ---------- styles */
  var css = document.createElement('style');
  css.textContent =
    '.tb-app{position:fixed;left:12px;right:12px;bottom:calc(12px + env(safe-area-inset-bottom));z-index:99999;max-width:520px;margin:0 auto;' +
    'display:flex;gap:12px;align-items:center;background:#fff;color:#2a2420;border:1px solid #ece6dd;border-radius:16px;padding:12px 14px;' +
    'box-shadow:0 8px 28px rgba(0,0,0,.16);font:15px/1.5 "Noto Sans Telugu",system-ui,-apple-system,"Segoe UI",sans-serif}' +
    '.tb-app img{width:44px;height:44px;flex:none}.tb-app-t{flex:1;min-width:0}.tb-app-t b{display:block;font-size:15px}' +
    '.tb-app-t span{display:block;font-size:13px;color:#4d4540}' +
    '.tb-app-go{font:inherit;font-weight:600;background:#9e1b1b;color:#fff;border:0;border-radius:999px;padding:8px 16px;cursor:pointer;flex:none}' +
    '.tb-app-x{font:inherit;font-size:22px;line-height:1;background:none;border:0;color:#6b625a;cursor:pointer;padding:4px 6px;flex:none}' +
    // never cover the recorder's stop button (Telugu Bidda Collaboration), which is fixed at the bottom too
    'body:has([data-step="recording"]:not([hidden])) .tb-app{display:none}' +
    '.tb-off{position:sticky;top:0;z-index:99999;background:#7a5600;color:#fff;text-align:center;font:14px/1.5 "Noto Sans Telugu",system-ui,sans-serif;padding:6px 12px}';
  document.head.appendChild(css);

  /* ---------- offline note */
  var offBar = null;
  function showOffline() {
    if (offBar || navigator.onLine) return;
    offBar = document.createElement('div');
    offBar.className = 'tb-off';
    offBar.setAttribute('role', 'status');
    offBar.textContent = 'ఇంటర్నెట్‌ లేదు — మీ ఫోన్‌లో సేవ్‌ అయిన పేజీ చూస్తున్నారు.';
    document.body.insertBefore(offBar, document.body.firstChild);
  }
  window.addEventListener('offline', showOffline);
  window.addEventListener('online', function () {
    if (offBar) { offBar.remove(); offBar = null; }
  });
  if (document.readyState !== 'loading') showOffline();
  else document.addEventListener('DOMContentLoaded', showOffline);

  /* ---------- install banner */
  if (standalone || !canStore) return;
  var hiddenUntil = Number(store('tb_app_hide') || 0);
  if (hiddenUntil > Date.now()) return;
  var views = Number(store('tb_app_views') || 0) + 1;
  store('tb_app_views', String(views));
  var ready = views >= 3; // not on someone's first visit

  var ua = navigator.userAgent;
  var inApp = /FBAN|FBAV|Instagram|Line\/|WhatsApp|Snapchat/i.test(ua); // these browsers can't install
  var ios = /iPhone|iPad|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var banner = null;
  var deferred = null;

  function hideBanner() {
    if (banner) { banner.remove(); banner = null; }
  }

  function showBanner(text, withButton) {
    if (banner || !ready || inApp) return;
    banner = document.createElement('div');
    banner.className = 'tb-app';
    banner.setAttribute('role', 'region');
    banner.setAttribute('aria-label', 'యాప్‌గా వాడండి');
    var icon = document.querySelector('link[rel="apple-touch-icon"]');
    banner.innerHTML =
      (icon ? '<img alt="" src="' + icon.href.replace(/"/g, '&quot;') + '">' : '') +
      '<div class="tb-app-t"><b>తెలుగు బిడ్డను యాప్‌లా వాడండి</b><span></span></div>' +
      (withButton ? '<button type="button" class="tb-app-go">ఇన్‌స్టాల్‌</button>' : '') +
      '<button type="button" class="tb-app-x" aria-label="మూసివేయండి">×</button>';
    banner.querySelector('.tb-app-t span').textContent = text;
    banner.querySelector('.tb-app-x').addEventListener('click', function () {
      store('tb_app_hide', String(Date.now() + 30 * 864e5));
      hideBanner();
    });
    var go = banner.querySelector('.tb-app-go');
    if (go) {
      go.addEventListener('click', function () {
        if (!deferred) return;
        deferred.prompt();
        deferred.userChoice.then(function (choice) {
          if (choice.outcome !== 'accepted') store('tb_app_hide', String(Date.now() + 30 * 864e5));
          deferred = null;
          hideBanner();
        });
      });
    }
    document.body.appendChild(banner);
  }

  // Android, Chrome, Edge: the browser says when the site can be installed
  window.addEventListener('beforeinstallprompt', function (e) {
    if (!ready || inApp) return; // leave the browser's own install option alone
    e.preventDefault();
    deferred = e;
    showBanner('హోమ్‌ స్క్రీన్‌ నుంచి నేరుగా తెరవండి; చదివిన పేజీలు ఇంటర్నెట్‌ లేకపోయినా తెరుచుకుంటాయి.', true);
  });

  // iPhone and iPad never offer it themselves: explain where the option is
  if (ios) {
    var showIos = function () {
      // iOS 26 keeps Share under the ⋯ menu, and its "Open as Web App" switch decides app vs bookmark
      showBanner('⋯ లేదా షేర్‌ (⬆) నొక్కి "Add to Home Screen" ఎంచుకోండి. "Open as Web App" ఆన్‌లో ఉంచండి.', false);
    };
    if (document.readyState !== 'loading') showIos();
    else document.addEventListener('DOMContentLoaded', showIos);
  }
})();
