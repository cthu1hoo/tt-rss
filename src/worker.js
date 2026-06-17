/// <reference lib="webworker" />

/** @type {ServiceWorkerGlobalScope} */
const sw = (/** @type {any} */ (self));

const CACHE_PREFIX = 'tt-rss';
const CACHE_VERSION = BUILD_CACHE_VERSION;
const CACHE_NAME = CACHE_PREFIX + "-" + CACHE_VERSION;
const MANIFEST_ASSETS = BUILD_MANIFEST_ASSETS;

// Install: precache all assets from manifest
sw.addEventListener('install', (event) => {
    event.waitUntil(
        (async () => {
            console.log('[worker] install started', CACHE_NAME);

            const cache = await caches.open(CACHE_NAME);

            // 1. Map assets to Request objects that bypass old service worker caches
            const requests = MANIFEST_ASSETS.map((url) => new Request(url, { cache: 'reload' }));

            try {
                // 2. Atomic install: fills cache entirely, or fails completely if one file is missing
                await cache.addAll(requests);
                console.log('[worker] all assets cached successfully');

                // Only skip waiting if the entire cache was successfully built
                sw.skipWaiting();
            } catch (err) {
                console.error('[worker] Critical precache failed! Critical asset missing:', err);
                // Do NOT call skipWaiting(). Let this installation fail so the old worker stays safe.
            }
        })()
    );
});

// Activate: clean up old caches and take control of all pages
sw.addEventListener('activate', (event) => {
    console.log('[worker] activate');

    // Create the async task block
    const activationTask = async () => {
        const keyList = await caches.keys();
        for (const key of keyList) {
            if (key.includes(CACHE_PREFIX) && key !== CACHE_NAME) {
                /* eslint-disable no-await-in-loop */
                await caches.delete(key);
            }
        }

        await sw.clients.claim();
    };

    // Hand the executed promise directly to the event
    event.waitUntil(activationTask());
});

// Fetch: cache-first with network fallback
sw.addEventListener('fetch', (event) => {
    event.respondWith(
        (async () => {
            const cache = await caches.open(CACHE_NAME);

            // create a special barebones URL for cache comparison and refresh without any cache-busting stuff
            const requestUrl = new URL(event.request.url);

            requestUrl.search = '';
            requestUrl.hash = '';

            const cacheKey = requestUrl.href;

            // we can specifically ignore cache-busting ?ts=123456 etc here because we only
            // pre-cache known static assets from manifest
            const cached = await cache.match(cacheKey, { ignoreSearch: true });

            if (cached) {
                // console.log('[worker] cached: ', event.request);

                // if cached, try to update: fire background network check without waiting for it (no await)
                fetch(event.request)
                    .then((networkResp) => {
                        if (networkResp.ok) cache.put(cacheKey, networkResp.clone());
                    })
                    .catch((e) => console.warn('[worker] Background update failed:', e));

                // Return cached asset immediately
                return cached;
            }

            // Cache miss: fetch from network
            return fetch(event.request);
        })()
    );
});
