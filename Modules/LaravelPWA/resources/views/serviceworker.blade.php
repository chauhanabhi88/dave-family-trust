{{-- Served as JavaScript at /serviceworker.js (route pwa.serviceworker). --}}
// Community Trust service worker. Built by the LaravelPWA module.
'use strict';

const VERSION = {!! json_encode($version) !!};
const OFFLINE = {!! json_encode($offline, JSON_UNESCAPED_SLASHES) !!};
const PRECACHE = {!! json_encode($precache, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!};
const NEVER = {!! json_encode($never, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}.map((pattern) => new RegExp(pattern));
const PUBLIC_PAGES = {!! json_encode($publicPages, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}.map((pattern) => new RegExp(pattern));
const DONATION = new RegExp({!! json_encode($donation, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!});

const STATIC = `trust-static-${VERSION}`;
const PAGES = `trust-pages-${VERSION}`;
const IMAGES = 'trust-images';

const matches = (patterns, path) => patterns.some((pattern) => pattern.test(path));

// A response marked no-store (every page of a signed-in member) is never kept.
const cacheable = (response) =>
    response.status === 200 &&
    response.type === 'basic' &&
    !response.redirected &&
    !/no-store/i.test(response.headers.get('Cache-Control') || '');

async function store(name, request, response, limit) {
    try {
        const cache = await caches.open(name);
        await cache.put(request, response);
        if (limit) {
            const keys = await cache.keys();
            await Promise.all(keys.slice(0, Math.max(0, keys.length - limit)).map((key) => cache.delete(key)));
        }
    } catch (error) {
        // A full disk must not turn a good response into the offline page.
    }
}

async function offlinePage() {
    return (await caches.match(OFFLINE, { ignoreVary: true })) || Response.error();
}

const networkOrOffline = (request) => fetch(request).catch(() => offlinePage());

// Network first; a stored copy answers when the network is down or takes longer than 4 seconds.
async function page(event) {
    const { request } = event;
    const url = new URL(request.url);
    const stored = async () => {
        const cache = await caches.open(PAGES);
        return (await cache.match(request)) || (url.search === '?source=pwa' ? cache.match('/') : undefined);
    };

    const network = fetch(request).then(async (response) => {
        if (cacheable(response)) {
            await store(PAGES, request, response.clone(), 25);
        }
        return response;
    });
    const slow = new Promise((resolve) => setTimeout(resolve, 4000));

    try {
        const first = await Promise.race([network, slow]);
        if (first) {
            return first;
        }
        const copy = await stored();
        if (copy) {
            event.waitUntil(network.catch(() => {}));
            return copy;
        }
        return await network;
    } catch (error) {
        return (await stored()) || offlinePage();
    }
}

async function cacheFirst(request) {
    const hit = await caches.match(request);
    if (hit) {
        return hit;
    }
    const response = await fetch(request);
    if (cacheable(response)) {
        await store(STATIC, request, response.clone());
    }
    return response;
}

// Images: show the stored copy at once and refresh it. A removed image is dropped.
async function staleWhileRevalidate(event) {
    const { request } = event;
    const cache = await caches.open(IMAGES);
    const hit = await cache.match(request);

    const network = fetch(request).then(async (response) => {
        if (cacheable(response)) {
            await store(IMAGES, request, response.clone(), 80);
        } else if ([403, 404, 410].includes(response.status)) {
            await cache.delete(request);
        }
        return response;
    });

    if (hit) {
        event.waitUntil(network.catch(() => {}));
        return hit;
    }
    return network;
}

// Images asked for by a private page (member directory, account, admin) stay out of the cache.
function fromPrivatePage(request) {
    if (!request.referrer) {
        return false;
    }
    const path = new URL(request.referrer).pathname;
    return matches(NEVER, path) || DONATION.test(path);
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC).then(async (cache) => {
            await cache.add(new Request(OFFLINE, { cache: 'reload' }));
            await Promise.all(PRECACHE.map((url) => cache.add(url).catch(() => {})));
        }),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((names) =>
                Promise.all(
                    names
                        .filter((name) => name.startsWith('pwa-') || (name.startsWith('trust-') && name !== IMAGES && !name.endsWith(VERSION)))
                        .map((name) => caches.delete(name)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
    if (event.data?.type === 'CLEAR_PAGES') {
        event.waitUntil(caches.delete(PAGES));
    }
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin || matches(NEVER, url.pathname)) {
        return;
    }

    if (request.mode === 'navigate') {
        // The donation page shows payment details: always from the network, never stored.
        if (!DONATION.test(url.pathname) && matches(PUBLIC_PAGES, url.pathname)) {
            event.respondWith(page(event));
        } else {
            event.respondWith(networkOrOffline(request));
        }
        return;
    }

    if (PRECACHE.includes(url.pathname + url.search) || url.pathname.startsWith('/build/assets/')) {
        event.respondWith(cacheFirst(request));
    } else if (
        request.destination === 'image' &&
        (url.pathname.startsWith('/storage/') || url.pathname.startsWith('/modules/')) &&
        !fromPrivatePage(request)
    ) {
        event.respondWith(staleWhileRevalidate(event));
    }
});
