const CACHE_NAME = 'font-cache-v1';
const FONT_PATH = 'lib/flat-ttrss/fonts/';

// Force this Service Worker to become active immediately
self.addEventListener('install', (event) => {
  self.skipWaiting();
});

// Force it to take control of the current open page immediately without a reload
self.addEventListener('activate', (event) => {
  event.waitUntil(clients.claim());
});

// Intercept font requests
self.addEventListener('fetch', (event) => {
  if (event.request.url.includes(FONT_PATH)) {
    event.respondWith(
      caches.match(event.request).then((cachedResponse) => {
        if (cachedResponse) {
          return cachedResponse;
        }
        // eslint-disable-next-line arrow-body-style
        return fetch(event.request).then((networkResponse) => {
          return caches.open(CACHE_NAME).then((cache) => {
            cache.put(event.request, networkResponse.clone());
            return networkResponse;
          });
        });
      })
    );
  }
});
