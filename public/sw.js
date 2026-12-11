/*
 * FacePresensi - Service Worker (P5: Mode PWA)
 * - Model face-api.js (~7 MB) dan pustaka dari CDN disimpan di cache setelah unduhan pertama,
 *   sehingga membuka kamera berikutnya jauh lebih cepat dan hemat kuota.
 * - File statis aplikasi (/assets/) memakai strategi stale-while-revalidate.
 * - Halaman & API TIDAK disimpan di cache (data presensi selalu dari server).
 */
const VERSI = 'facepresensi-v1';
const CDN = 'https://cdn.jsdelivr.net/';

const HALAMAN_OFFLINE = `<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1"><title>Offline · FacePresensi</title>
<style>body{font-family:system-ui,sans-serif;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;background:#f5f7fb;color:#222}
div{text-align:center;padding:24px}h1{font-size:1.3rem}button{padding:10px 18px;border:0;border-radius:8px;background:#0d6efd;color:#fff;font-size:1rem}</style></head>
<body><div><h1>Tidak ada koneksi internet</h1><p>Presensi membutuhkan koneksi ke server. Periksa jaringan lalu coba lagi.</p>
<button onclick="location.reload()">Coba lagi</button></div></body></html>`;

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys()
            .then((nama) => Promise.all(nama.filter((n) => n !== VERSI).map((n) => caches.delete(n))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);

    // 1) Pustaka & model wajah dari CDN: cache-first
    if (url.href.startsWith(CDN)) {
        e.respondWith(caches.open(VERSI).then(async (cache) => {
            const ada = await cache.match(req);
            if (ada) return ada;
            const res = await fetch(req);
            if (res.ok || res.type === 'opaque') cache.put(req, res.clone());
            return res;
        }));
        return;
    }

    // 2) File statis aplikasi: stale-while-revalidate
    if (url.origin === self.location.origin && url.pathname.includes('/assets/')) {
        e.respondWith(caches.open(VERSI).then(async (cache) => {
            const ada = await cache.match(req);
            const baru = fetch(req).then((res) => { if (res.ok) cache.put(req, res.clone()); return res; }).catch(() => ada);
            return ada || baru;
        }));
        return;
    }

    // 3) Halaman: selalu dari jaringan; tampilkan pesan jika offline
    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(() => new Response(HALAMAN_OFFLINE, { headers: { 'Content-Type': 'text/html; charset=utf-8' } })));
    }
});
