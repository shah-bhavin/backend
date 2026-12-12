const CACHE_NAME = 'laravel-pwa-v1';

const urlsToCache = [
    '/',
    '/offline.html'
];

// Install Event
self.addEventListener('install', event => {

    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => {
                return cache.addAll(urlsToCache);
            })
    );

    self.skipWaiting();
});

// Activate Event
self.addEventListener('activate', event => {

    event.waitUntil(
        caches.keys().then(cacheNames => {

            return Promise.all(
                cacheNames
                    .filter(name => name !== CACHE_NAME)
                    .map(name => caches.delete(name))
            );

        })
    );

    self.clients.claim();
});

// Fetch Event
self.addEventListener('fetch', event => {

    if (event.request.method !== 'GET') {
        return;
    }

    event.respondWith(

        fetch(event.request)
            .then(response => response)
            .catch(async () => {

                const cachedResponse =
                    await caches.match(event.request);

                if (cachedResponse) {
                    return cachedResponse;
                }

                if (event.request.mode === 'navigate') {
                    return caches.match('/offline.html');
                }

                return Response.error();

            })

    );

});