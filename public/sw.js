const CACHE_PREFIX = 'offerzone-pwa';
const CACHE_VERSION = 'v1';
const STATIC_CACHE = `${CACHE_PREFIX}-static-${CACHE_VERSION}`;
const APP_SHELL = ['/offline.html', '/assets/images/logo.png'];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE).then((cache) => cache.addAll(APP_SHELL)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((key) => key.startsWith(CACHE_PREFIX) && key !== STATIC_CACHE)
          .map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

function isSensitiveRequest(request) {
  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return true;

  const sensitivePaths = [
    '/api/',
    '/livewire/',
    '/admin/',
    '/login',
    '/register',
    '/logout',
    '/auth/',
    '/storage/',
    '/billing/',
    '/checkout',
    '/payment',
    '/transactions',
    '/my-orders',
    '/add-balance',
    '/bill-pay',
  ];

  return sensitivePaths.some((path) => url.pathname === path || url.pathname.startsWith(path));
}

function isSafePublicAsset(request) {
  if (request.method !== 'GET') return false;
  if (isSensitiveRequest(request)) return false;

  const url = new URL(request.url);
  return url.pathname.startsWith('/assets/')
    || url.pathname.startsWith('/build/')
    || url.pathname === '/offline.html'
    || url.pathname === '/manifest.json'
    || url.pathname === '/favicon.ico';
}

self.addEventListener('fetch', (event) => {
  const request = event.request;

  if (!isSafePublicAsset(request)) {
    return;
  }

  event.respondWith(
    caches.match(request).then((cached) => {
      if (cached) {
        const update = fetch(request)
          .then((response) => {
            if (response && response.status === 200) {
              const copy = response.clone();
              caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
            }
            return response;
          })
          .catch(() => cached);

        return cached;
      }

      return fetch(request)
        .then((response) => {
          if (response && response.status === 200) {
            const copy = response.clone();
            caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
          }
          return response;
        })
        .catch(() => {
          if (request.destination === 'document') {
            return caches.match('/offline.html');
          }
          return Response.error();
        });
    })
  );
});

self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});
