/* Service worker SANTOSO: hanya mempercepat aset statis dan menampilkan halaman offline.
   Halaman dan data (Inertia/API) selalu diambil dari server, tidak pernah disimpan. */
const VERSI = 'santoso-v5';
const OFFLINE = '/offline.html';
const ASET = [OFFLINE, '/icons/icon-192.png', '/images/santoso-mark.svg', '/images/maskot-normal.webp', '/images/maskot-tutup.webp', '/images/maskot-tunjuk.webp', '/images/maskot-intip.webp', '/images/maskot-sedih.webp', '/images/maskot-lambai.webp', '/images/maskot-bawah.webp'];

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(VERSI).then((c) => c.addAll(ASET)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys().then((ks) => Promise.all(ks.filter((k) => k !== VERSI).map((k) => caches.delete(k)))).then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== location.origin) return;

    // Berpindah halaman: selalu ke server; offline -> halaman offline
    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
        return;
    }

    // Aset statis hasil build (nama berhash) dan gambar: cache dulu
    if (url.pathname.startsWith('/build/assets/') || url.pathname.startsWith('/icons/') || url.pathname.startsWith('/images/') || url.pathname.startsWith('/fonts/')) {
        e.respondWith(
            caches.match(req).then(
                (hit) =>
                    hit ||
                    fetch(req).then((res) => {
                        if (res.ok) {
                            const salin = res.clone();
                            caches.open(VERSI).then((c) => c.put(req, salin));
                        }
                        return res;
                    }),
            ),
        );
    }
});
