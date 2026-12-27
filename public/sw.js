const CACHE_NAME = 'dahab-pwa-shell-v7';
const CACHE_LIMIT = 500;
const REFRESH_AFTER_MS = 24 * 60 * 60 * 1000;
const CUTOUT_CACHE = 'tish-versioned-cutouts-v1';
const CUTOUT_LIMIT = 160;

function isVersionedCutout(request, url) {
    return request.destination === 'image' && !url.search
        && !request.headers.has('Range')
        && /^\/menu-assets\/menu-cutouts\/[a-f0-9]{40}\.v1-[0-9]+-[0-9]+\/webp$/.test(url.pathname);
}

function validCutout(response) {
    return response && response.status === 200
        && !response.redirected
        && /^image\/webp(?:\s*;|$)/i.test(response.headers.get('content-type') || '');
}

async function versionedCutout(request) {
    let cache;
    try {
        cache = await caches.open(CUTOUT_CACHE);
        const cached = await cache.match(request);
        if (validCutout(cached)) return cached;
    } catch (_) { /* Storage failure must not block an image. */ }

    const response = await fetch(request);
    if (cache && validCutout(response)) {
        try {
            await cache.put(request, response.clone());
            const keys = await cache.keys();
            await Promise.all(keys.slice(0, Math.max(0, keys.length - CUTOUT_LIMIT))
                .map(key => cache.delete(key)));
        } catch (_) { /* Quota or storage errors are non-fatal. */ }
    }
    return response;
}

/**
 * True for an address that changes whenever its content changes: it has a
 * version (?v=...), or a content hash or a numbered folder in its path. A saved
 * copy of it can never be out of date, so the network is not asked again.
 */
function isFixedAsset(url) {
    const path = url.pathname;

    return (path.startsWith('/assets/') && Boolean(url.searchParams.get('v')))
        || /^\/assets\/tish-paper\/light-\d+\//.test(path)
        || /^\/build\/assets\/[^/]+-[\w-]{8}\.\w+$/.test(path)
        || /^\/storage\/tish-optimized\/menu\/[0-9a-f]{64}(-\d+)?\.webp$/.test(path);
}

/** Pictures and fonts of the application that have no version in their address. */
function isPlainArtwork(request, url) {
    return url.pathname.startsWith('/assets/') && ['image', 'font'].includes(request.destination);
}

let trimmed = false;
async function keep(request, response) {
    if (!response || response.status !== 200 || response.redirected) return;

    // Clone immediately, before the page reads the body. A failure here must
    // never break the page itself.
    const copy = response.clone();
    try {
        const cache = await caches.open(CACHE_NAME);
        await cache.put(request, copy);
        if (trimmed) return;
        trimmed = true;
        const keys = await cache.keys();
        await Promise.all(keys.slice(0, Math.max(0, keys.length - CACHE_LIMIT)).map(key => cache.delete(key)));
    } catch (_) { /* Quota or storage errors are non-fatal. */ }
}

async function savedCopy(request) {
    try { return await caches.match(request); } catch (_) { return undefined; }
}

async function fixedAsset(event) {
    const saved = await savedCopy(event.request);
    if (saved) return saved;

    const response = await fetch(event.request);
    event.waitUntil(keep(event.request, response));
    return response;
}

/** Show the copy on the phone at once; look for a newer one at most once a day. */
async function plainArtwork(event) {
    const { request } = event;
    const saved = await savedCopy(request);
    const response = saved || await fetch(request);
    if (!saved) event.waitUntil(keep(request, response));

    // The Date header is the moment the server sent it, also for a copy that
    // came from the browser's own cache.
    const age = Date.now() - Date.parse(response.headers.get('date') || '');
    if (!(age < REFRESH_AFTER_MS)) {
        event.waitUntil(fetch(request, { cache: 'no-cache' }).then(newer => keep(request, newer)).catch(() => {}));
    }
    return response;
}

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(cacheNames => {
            return Promise.all(
                cacheNames
                    .filter(name => /^dahab-pwa-shell-v\d+$/.test(name) && name !== CACHE_NAME)
                    .map(name => caches.delete(name))
            );
        })
    );

    self.clients.claim();
});

self.addEventListener('fetch', event => {
    const request = event.request;

    if (request.method !== 'GET' || request.mode === 'navigate') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (
        url.pathname.startsWith('/api/')
        || url.pathname.startsWith('/login')
        || url.pathname.startsWith('/logout')
    ) {
        return;
    }

    // HTML, stock, meal availability, orders, payment and other requests are
    // never answered from a saved copy while the phone is online.
    if (isVersionedCutout(request, url)) {
        event.respondWith(versionedCutout(request));
        return;
    }

    const cacheableDestination = [
        'style',
        'script',
        'image',
        'font',
        'manifest'
    ].includes(request.destination);

    const isPwaAsset = url.pathname.startsWith('/pwa/');

    if (! cacheableDestination && ! isPwaAsset) {
        return;
    }

    if (!request.headers.has('Range')) {
        if (isFixedAsset(url)) {
            event.respondWith(fixedAsset(event));
            return;
        }

        if (isPlainArtwork(request, url)) {
            event.respondWith(plainArtwork(event));
            return;
        }
    }

    // Everything else is asked for first; a saved copy is the offline fallback.
    event.respondWith(
        (async () => {
            const cached = await savedCopy(request);

            try {
                const response = await fetch(request, { cache: 'no-cache' });
                event.waitUntil(keep(request, response));

                return response;
            } catch (error) {
                return cached || Response.error();
            }
        })()
    );
});


/* Real background Web Push, separate from page polling. */
self.addEventListener('push', event => {
    event.waitUntil((async () => {
        let data = {};
        try { data = event.data ? event.data.json() : {}; } catch (_) {}
        const target = new URL(String(data.url || '/menu/'), self.location.origin);
        // TISH-MEAL-PUSH-ROUTING-V1
        const orderTarget = target.pathname.startsWith('/menu/track/');

        const mealTarget = data.type === 'meal_reminder'
            && /^\/menu\/[A-Za-z0-9_-]+\/?$/.test(target.pathname);

        // An offer opens its own counted address, or the menu or item it is about.
        const offerTarget = data.type === 'offer'
            && /^\/menu\/[A-Za-z0-9_-]+(\/product\/\d+|\/[A-Za-z0-9]{40})?\/?$/.test(target.pathname);

        const destination = target.origin === self.location.origin
            && (orderTarget || mealTarget || offerTarget)
            ? target.href
            : new URL('/menu/', self.location.origin).href;

        // Only the restaurant's own pictures are shown.
        let image;
        try {
            const picture = data.type === 'offer' && data.image && new URL(String(data.image), self.location.origin);
            if (picture && picture.origin === self.location.origin) image = picture.href;
        } catch (_) {}
        await self.registration.showNotification(String(data.title || 'TISH — تحديث الطلب').slice(0, 100), {
            body: String(data.body || 'تم تحديث حالة طلبك.').slice(0, 240),
            icon: '/assets/tish-paper/pwa/apple-touch-icon-180.png',
            badge: '/assets/tish-paper/pwa/apple-touch-icon-180.png',
            tag: String(data.tag || 'tish-status'),
            renotify: true,
            ...(image ? {image} : {}),
            data: {url: destination},
        });
    })());
});
self.addEventListener('notificationclick', event => {
    event.notification.close();
    event.waitUntil((async () => {
        const url = new URL(String(event.notification.data?.url || '/menu/'), self.location.origin);
        if (url.origin !== self.location.origin) return;
        const windows = await self.clients.matchAll({type: 'window', includeUncontrolled: true});
        for (const windowClient of windows) {
            if (windowClient.url === url.href && 'focus' in windowClient) {
                return windowClient.focus();
            }
        }
        return self.clients.openWindow(url.href);
    })());
});
