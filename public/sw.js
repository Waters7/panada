/*
 * Service worker PANADA. Sengaja minimal dan aman untuk data pribadi:
 * - hanya aset statis (/build, /img, /fonts) yang disimpan di cache;
 * - halaman, PDF, foto, dan respons Livewire TIDAK pernah disimpan (bisa berisi data lulusan);
 * - bila jaringan putus saat membuka halaman, tampil /offline.html.
 */
const VERSI = 'panada-v1';
const STATIS = ['/offline.html', '/img/panada-ikon.svg', '/img/pwa-192.png', '/manifest.webmanifest'];

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(VERSI).then((c) => c.addAll(STATIS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((k) => Promise.all(k.filter((n) => n !== VERSI).map((n) => caches.delete(n)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== location.origin) return;

    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
        return;
    }

    if (/^\/(build|img|fonts)\//.test(url.pathname)) {
        e.respondWith(caches.open(VERSI).then(async (c) => {
            const ada = await c.match(req);
            const baru = fetch(req).then((r) => { if (r.ok) c.put(req, r.clone()); return r; }).catch(() => ada);
            return ada || baru;
        }));
    }
});
