/**
 * Service Worker — SIAKAD Pondok Pesantren Darul Hikmah Kyai Abdan (Backend PWA)
 *
 * Kebijakan Keamanan Ketat (Zero Sensitive Caching):
 * - TIDAK PERNAH meng-cache dokumen HTML/PHP, respons JSON/API, data login/sesi,
 *   data keuangan/tagihan/pembayaran/uang saku/bank mini/kantin, data santri/guru/nilai/rapor,
 *   maupun seluruh berkas di /uploads/*.
 * - HANYA meng-cache aset antarmuka statis murni (/css/, /js/, /icons/, /assets/, /images/)
 *   serta halaman fallback offline.html.
 * - Menjamin login, redirect per-role, session, CSRF, dan transaksi berjalan 100% langsung ke server.
 */
'use strict';

const CACHE_VERSION = 'ppdh-siakad-v1.4.0';
const STATIC_CACHE = `${CACHE_VERSION}-static`;
const OFFLINE_URL = './offline.html';

const PRECACHE_ASSETS = [
  OFFLINE_URL,
  './manifest.webmanifest?v=4',
  './favicon.ico?v=3',
  './icons/icon-192.png?v=3',
  './icons/icon-256.png?v=3',
  './icons/icon-512.png?v=3',
  './icons/apple-touch-icon.png?v=3',
  './js/html5-qrcode.min.js',
];

const ALLOWED_STATIC_PREFIX_RE = /\/(?:css|js|icons|assets|images)\//i;
const STATIC_EXT_RE = /\.(?:css|js|png|jpe?g|webp|gif|woff2?|ttf|eot|ico)$/i;

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE)
      .then((cache) => cache.addAll(PRECACHE_ASSETS))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((key) => key.startsWith('ppdh-siakad-') && key !== STATIC_CACHE)
          .map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

function isSafeBackendStaticAsset(url) {
  if (url.origin !== self.location.origin) {
    return false;
  }
  // Tolak keras seluruh PHP entrypoint, endpoint API, dan seluruh folder /uploads/
  if (url.pathname.includes('index.php') || url.pathname.includes('/uploads/')) {
    return false;
  }
  return ALLOWED_STATIC_PREFIX_RE.test(url.pathname) && STATIC_EXT_RE.test(url.pathname);
}

function isCacheableStaticResponse(response) {
  if (!response || response.status !== 200 || response.type !== 'basic') {
    return false;
  }
  const cc = (response.headers.get('Cache-Control') || '').toLowerCase();
  if (cc.includes('no-store') || cc.includes('private')) {
    return false;
  }
  if (response.headers.has('Set-Cookie')) {
    return false;
  }
  return true;
}

self.addEventListener('fetch', (event) => {
  const { request } = event;

  // Seluruh mutasi (POST/PUT/DELETE) langsung melewati SW tanpa intersepsi
  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);

  // Navigasi HTML/PHP SIAKAD: 100% Network-Only (tidak pernah di-cache); fallback offline.html hanya jika jaringan mati
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(async () => {
        const cache = await caches.open(STATIC_CACHE);
        const offlineResp = await cache.match(OFFLINE_URL);
        return offlineResp || new Response('Koneksi internet terputus. Silakan periksa jaringan Anda.', {
          status: 503,
          headers: { 'Content-Type': 'text/plain; charset=utf-8' },
        });
      })
    );
    return;
  }

  // Hanya aset UI statis (CSS/JS/font/ikon/assets) yang di-cache dengan Stale-While-Revalidate
  if (isSafeBackendStaticAsset(url)) {
    event.respondWith(
      caches.open(STATIC_CACHE).then(async (cache) => {
        const cached = await cache.match(request);
        const networkPromise = fetch(request)
          .then((response) => {
            if (isCacheableStaticResponse(response)) {
              cache.put(request, response.clone()).catch(() => {});
            }
            return response;
          })
          .catch(() => cached);

        return cached || networkPromise;
      })
    );
  }
});
