/*
 * తెలుగు బిడ్డ service worker. Served by includes/pwa.php at /?tb_pwa=sw, which fills in CONFIG.
 *
 * Pages: network first; a copy is kept for offline reading only when the page carries
 *        <meta name="tb-offline"> (logged out, nothing personal on it). Newest 150 are kept.
 * Images: from the device once saved (newest 300). Scripts, styles, fonts: served from the
 *        device and refreshed in the background.
 * Everything else (forms, admin, login, API, audio) goes straight to the network.
 */
'use strict';

const CONFIG = /*TB_CONFIG*/{};
const PAGES = 'tb-pages';
const IMAGES = 'tb-images';
const ASSETS = 'tb-assets-' + CONFIG.version;
const CORE = 'tb-core-' + CONFIG.version;
const LIMITS = { [PAGES]: 150, [IMAGES]: 300, [ASSETS]: 120 };

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CORE)
      .then((c) => c.addAll([new Request(CONFIG.offline, { credentials: 'omit' }), CONFIG.icon]))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  const keep = new Set([PAGES, IMAGES, ASSETS, CORE]);
  event.waitUntil((async () => {
    for (const name of await caches.keys()) {
      if (name.startsWith('tb-') && !keep.has(name)) await caches.delete(name);
    }
    await self.clients.claim();
  })());
});

function skip(url, request) {
  if (request.method !== 'GET' || url.origin !== self.location.origin) return true;
  if (request.headers.has('range')) return true; // audio/video seeking
  if (CONFIG.skip.some((p) => p && url.pathname.startsWith(p))) return true;
  const q = url.searchParams;
  if (q.has('tb_pwa') || q.has('tb_random') || q.has('preview') || q.has('unapproved')) return true;
  return /\.(mp3|m4a|wav|ogg|mp4|webm|pdf|zip)$/i.test(url.pathname);
}

self.addEventListener('fetch', (event) => {
  const request = event.request;
  const url = new URL(request.url);
  if (skip(url, request)) return;

  if (request.mode === 'navigate') {
    event.respondWith(page(event));
  } else if (request.destination === 'image') {
    event.respondWith(cacheFirst(request, IMAGES, event));
  } else if (['style', 'script', 'font'].includes(request.destination)) {
    event.respondWith(staleWhileRevalidate(request, ASSETS, event));
  }
});

async function page(event) {
  try {
    const res = await fetch(event.request);
    event.waitUntil(savePage(res.clone()));
    return res;
  } catch (e) {
    const saved = await caches.match(event.request.url, { cacheName: PAGES });
    return saved || (await caches.match(CONFIG.offline, { cacheName: CORE })) || Response.error();
  }
}

async function savePage(res) {
  if (!res.ok || res.type !== 'basic') return;
  if (!(res.headers.get('Content-Type') || '').includes('text/html')) return;
  const html = await res.text();
  if (!/<meta name="tb-offline"/.test(html)) return; // logged in, or something personal on the page
  const m = html.match(/<title[^>]*>([^<]*)<\/title>/i);
  const title = m ? m[1].trim().slice(0, 200) : '';
  const copy = new Response(html, {
    status: 200,
    headers: {
      'Content-Type': res.headers.get('Content-Type'),
      'X-TB-Title': encodeURIComponent(title),
    },
  });
  const cache = await caches.open(PAGES);
  await cache.put(res.url, copy); // under the final address, after any redirect
  await trim(PAGES);
}

async function cacheFirst(request, name, event) {
  const hit = await caches.match(request, { cacheName: name });
  if (hit) return hit;
  const res = await fetch(request);
  if (res.ok && res.type === 'basic') {
    const copy = res.clone();
    event.waitUntil(caches.open(name).then((c) => c.put(request, copy)).then(() => trim(name)));
  }
  return res;
}

async function staleWhileRevalidate(request, name, event) {
  const hit = await caches.match(request, { cacheName: name });
  const fresh = fetch(request).then((res) => {
    if (res.ok && res.type === 'basic') {
      const copy = res.clone();
      return caches.open(name).then((c) => c.put(request, copy)).then(() => trim(name)).then(() => res);
    }
    return res;
  });
  if (hit) {
    event.waitUntil(fresh.catch(() => {}));
    return hit;
  }
  return fresh;
}

/** Keep each cache under its limit, dropping the oldest entries first. */
async function trim(name) {
  const limit = LIMITS[name];
  if (!limit) return;
  const cache = await caches.open(name);
  const keys = await cache.keys();
  for (let i = 0; i < keys.length - limit; i++) await cache.delete(keys[i]);
}
