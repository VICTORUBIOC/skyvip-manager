const SKYVIP_CACHE = 'skyvip-demo-v1';
const SKYVIP_STATIC_ASSETS = [
    '/offline.html',
    '/manifest.webmanifest',
    '/favicon.ico',
    '/icons/skyvip-icon.svg',
    '/icons/skyvip-maskable.svg',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(SKYVIP_CACHE)
            .then((cache) => cache.addAll(SKYVIP_STATIC_ASSETS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key !== SKYVIP_CACHE)
                    .map((key) => caches.delete(key)),
            ))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/offline.html')),
        );

        return;
    }

    if (url.origin !== self.location.origin) {
        return;
    }

    if (
        url.pathname.startsWith('/build/')
        || url.pathname.startsWith('/icons/')
        || SKYVIP_STATIC_ASSETS.includes(url.pathname)
    ) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                const freshResponse = fetch(request).then((response) => {
                    const responseClone = response.clone();

                    caches.open(SKYVIP_CACHE)
                        .then((cache) => cache.put(request, responseClone));

                    return response;
                });

                return cachedResponse || freshResponse;
            }),
        );
    }
});
