importScripts("https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js");

const OFFERZONE_PWA_PREFIX = 'offerzone-pwa';
const OFFERZONE_PWA_VERSION = 'v1';
const OFFERZONE_PWA_CACHE = `${OFFERZONE_PWA_PREFIX}-static-${OFFERZONE_PWA_VERSION}`;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(OFFERZONE_PWA_CACHE).then((cache) => {
            return cache.addAll(['/offline.html', '/assets/images/logo.png']);
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key.startsWith(OFFERZONE_PWA_PREFIX) && key !== OFFERZONE_PWA_CACHE)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

function isSafeOfferZoneAsset(request) {
    if (request.method !== 'GET') return false;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return false;

    const sensitivePaths = [
        '/api/', '/livewire/', '/admin/', '/login', '/register', '/logout',
        '/auth/', '/storage/', '/checkout', '/payment', '/transactions',
        '/my-orders', '/add-balance', '/bill-pay',
    ];

    if (sensitivePaths.some((path) => url.pathname === path || url.pathname.startsWith(path))) {
        return false;
    }

    return url.pathname.startsWith('/assets/')
        || url.pathname.startsWith('/build/')
        || url.pathname === '/offline.html'
        || url.pathname === '/manifest.json';
}

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (!isSafeOfferZoneAsset(request)) return;

    event.respondWith(
        caches.match(request).then((cached) => {
            const networkUpdate = fetch(request).then((response) => {
                if (response && response.status === 200) {
                    const copy = response.clone();
                    caches.open(OFFERZONE_PWA_CACHE).then((cache) => cache.put(request, copy));
                }
                return response;
            }).catch(() => cached);

            return cached || networkUpdate;
        }).catch(() => fetch(request))
    );
});
