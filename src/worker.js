/// <reference lib="webworker" />

/** @type {ServiceWorkerGlobalScope} */
const sw = (/** @type {any} */ (self));

const CACHE_PREFIX = 'tt-rss';
const CACHE_VERSION = BUILD_CACHE_VERSION;
const CACHE_NAME = CACHE_PREFIX + "-" + CACHE_VERSION;
const MANIFEST_ASSETS = BUILD_MANIFEST_ASSETS;

// Install: precache all assets from manifest using CACHE_VERSION for cache-busting
sw.addEventListener('install', (event) => {
    event.waitUntil(
        (async () => {
            console.log('[worker] install started', CACHE_NAME);

            const cache = await caches.open(CACHE_NAME);

            try {
                // 1. Fetch all assets concurrently with version parameters
                const fetchPromises = MANIFEST_ASSETS.map(async (url) => {
                    const cleanUrl = new URL(url, location.href);

                    // normalize = strip CACHE_VERSION suffix from pathname
                    cleanUrl.pathname = cleanUrl.pathname.replace("_" + CACHE_VERSION, "");

                    // this is our original URL from manifest (with suffix if set)
                    const networkUrl = new URL(url, location.href);

                    let response;
                    try {
                        response = await fetch(networkUrl.toString(), { cache: 'reload' });
                    } catch (err) {
                        // a rejected fetch (network blip) on an optional asset must not
                        // wedge the install either
                        if (networkUrl.pathname.startsWith('/lib/dojo/')) throw err;
                        console.warn('[worker] precache fetch failed, skipped:', cleanUrl, err);
                        return null;
                    }

                    // the dojo layer is fatal if missing; everything else is a nice-to-have
                    // and a 404 (stale manifest entry, removed asset) must not wedge the
                    // install: a worker that never activates leaves serviceWorker.ready
                    // pending forever and App.init hangs on its first await
                    if (!response.ok) {
                        if (networkUrl.pathname.startsWith('/lib/dojo/'))
                            throw new Error(`Failed to fetch ${cleanUrl} (Status: ${response.status})`);
                        console.warn('[worker] precache miss, skipped:', cleanUrl, response.status);
                        return null;
                    }

                    return {
                        cleanUrlStr: cleanUrl.toString(),
                        response: response.clone()
                    };
                });

                const results = (await Promise.all(fetchPromises)).filter((item) => item);

                // 2. Write everything to the cache concurrently using clean keys without ?version=...
                const savePromises = results.map((item) => cache.put(item.cleanUrlStr, item.response));
                await Promise.all(savePromises);

                console.log('[worker] all assets cached successfully');
                // Only skip waiting if the entire process completed without errors
                sw.skipWaiting();

            } catch (err) {
                console.error('[worker] Critical precache failed! Critical asset missing:', err);
                // Do NOT call skipWaiting(). Let this installation fail so the old worker stays safe.

                // we need to tell the browser the install failed so it throws away this worker, otherwise it gets stuck in waiting
                throw err;
            }
        })()
    );
});

sw.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'GET_CACHE_NAME') {
        // Respond directly to the specific frontend window/tab that asked
        event.ports[0].postMessage({ cacheName: CACHE_NAME });
    } else if (event.data && event.data.type === 'GET_CACHE_VERSION') {
        // Respond directly to the specific frontend window/tab that asked
        event.ports[0].postMessage({ cacheName: CACHE_VERSION });
    }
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
