/*
 * Reloop service worker (Developer 1).
 *
 * Privacy first: pages and data are NEVER cached, because phones are often
 * shared. Only public, versioned files are cached:
 *   - /build/assets/*  (Vite files, names change on every build)
 *   - /icons/*, /offline.html
 * When a page can't load because there is no connection, the offline page
 * is shown instead of the browser's error.
 *
 * Bump VERSION to drop old caches.
 */
const VERSION = 'reloop-v1';
const PRECACHE = ['/offline.html', '/icons/icon-192.png', '/icons/reloop.svg'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Full page loads: always from the network; offline page if there is none.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
        return;
    }

    // Versioned static files: cache first, then network (and keep a copy).
    if (url.pathname.startsWith('/build/assets/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(request).then((hit) => hit || fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(VERSION).then((cache) => cache.put(request, copy));
                }
                return response;
            })),
        );
    }
    // Everything else (Inertia page data, uploads, documents): network only.
});
