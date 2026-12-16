/**
 * Service Worker — Website Resmi Pondok Pesantren Darul Hikmah Kyai Abdan (Frontend PWA)
 *
 * Keamanan Caching:
 * - HANYA meng-cache aset statis publik (CSS, JS, font, ikon, gambar publik) dan halaman fallback offline.
 * - TIDAK PERNAH meng-cache request non-GET (POST/PUT/DELETE), respons ber-Set-Cookie,
 *   respons Cache-Control: no-store/private, halaman PPDB/daftar-ulang/login/signup/contact,
 *   atau berkas privat (/uploads/berkas_*).
 * - Semua navigasi HTML selalu Network-First (langsung ke server) dengan fallback ke offline.html
 *   hanya ketika koneksi terputus.
 */
'use strict';

const CACHE_VERSION = 'ppdh-frontend-v1.3.0';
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
];

const STATIC_EXT_RE = /\.(?:css|js|png|jpe?g|webp|gif|woff2?|ttf|eot|ico)$/i;
const SENSITIVE_PATH_RE = /(?:\/uploads\/(?:berkas_ppdb|berkas_santri|soal-ujian|proposal|surat_dokter)|login|logout|signup|reset-password|verify-email|daftar-ulang|download-berkas|ppdb|contact|wilayah)/i;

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
          .filter((key) => key.startsWith('ppdh-frontend-') && key !== STATIC_CACHE)
          .map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

function isSafeStaticAsset(url) {
  if (url.origin !== self.location.origin) {
    return false;
  }
  if (SENSITIVE_PATH_RE.test(url.pathname + url.search)) {
    return false;
  }
  return STATIC_EXT_RE.test(url.pathname);
}

function isCacheableResponse(response) {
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

  // Abaikan seluruh request mutasi (POST/PUT/DELETE) agar CSRF, form PPDB, & login 100% langsung ke server
  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);

  // Navigasi halaman HTML: selalu ambil langsung dari jaringan (tidak pernah di-cache), fallback offline.html jika putus
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(async () => {
        const cache = await caches.open(STATIC_CACHE);
        const offlineResp = await cache.match(OFFLINE_URL);
        return offlineResp || new Response('Anda sedang offline.', {
          status: 503,
          headers: { 'Content-Type': 'text/plain; charset=utf-8' },
        });
      })
    );
    return;
  }

  // Aset statis publik same-origin: Stale-While-Revalidate
  if (isSafeStaticAsset(url)) {
    event.respondWith(
      caches.open(STATIC_CACHE).then(async (cache) => {
        const cached = await cache.match(request);
        const networkPromise = fetch(request)
          .then((response) => {
            if (isCacheableResponse(response)) {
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
