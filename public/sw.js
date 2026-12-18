// Safe self-unregistering Service Worker to replace any stale cached sw.js on this origin
self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys()
            .then(function (keys) {
                return Promise.all(keys.map(function (key) { return caches.delete(key); }));
            })
            .then(function () {
                return self.registration.unregister();
            })
            .catch(function () {})
    );
});

self.addEventListener('fetch', function (event) {
    // Never intercept non-http(s) requests (e.g., chrome-extension://)
    if (!event.request || !event.request.url || !event.request.url.startsWith('http')) {
        return;
    }
});
