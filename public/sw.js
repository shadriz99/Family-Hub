// Family Hub - Service Worker v2 (TWA/Android Ready)
const STATIC_CACHE = 'fh-static-v2';
const DYNAMIC_CACHE = 'fh-dynamic-v2';
const MAX_DYNAMIC_ENTRIES = 30;

const STATIC_ASSETS = [
    '/offline.html',
    '/manifest.json',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/icon-maskable-512.png',
    '/icons/badge-72.png',
];

const ALLOWLIST_HTML_PREFIXES = [
    '/finance',
    '/calendar',
    '/tasks',
    '/shopping',
    '/notes',
    '/assets',
    '/notifications',
];

const EXCLUDED_PATH_PREFIXES = [
    '/login',
    '/register',
    '/logout',
    '/forgot-password',
    '/reset-password',
    '/two-factor',
    '/invitation',
    '/onboarding',
    '/admin',
    '/settings',
    '/exports',
    '/pwa',
    '/push-subscriptions',
    '/telegram',
    '/livewire',
    '/up',
];

function isCacheableHtmlPath(pathname) {
    if (EXCLUDED_PATH_PREFIXES.some((prefix) => pathname === prefix || pathname.startsWith(prefix + '/'))) {
        return false;
    }

    if (pathname === '/') {
        return true;
    }

    return ALLOWLIST_HTML_PREFIXES.some((prefix) => pathname === prefix || pathname.startsWith(prefix + '/'));
}

async function trimCache(cacheName, maxEntries) {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    if (keys.length > maxEntries) {
        const excess = keys.slice(0, keys.length - maxEntries);
        await Promise.all(excess.map((key) => cache.delete(key)));
    }
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) => cache.addAll(STATIC_ASSETS))
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== STATIC_CACHE && key !== DYNAMIC_CACHE)
                        .map((key) => caches.delete(key))
                )
            )
            .then(() => self.clients.claim())
    );
});

// Controlled update & auth cache purge messages
self.addEventListener('message', (event) => {
    const type = event.data && event.data.type;

    if (type === 'SKIP_WAITING') {
        self.skipWaiting();
        return;
    }

    if (type === 'CLEAR_CACHE' || type === 'AUTH_CHANGED') {
        event.waitUntil(
            caches.delete(DYNAMIC_CACHE).then(() => {
                if (event.ports && event.ports[0]) {
                    event.ports[0].postMessage({ success: true });
                }
            })
        );
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    // Same-origin guard: never intercept third-party requests
    if (url.origin !== self.location.origin) {
        return;
    }

    // Never intercept Livewire AJAX, SW itself, manifest, or sensitive endpoints
    if (
        url.pathname === '/sw.js' ||
        url.pathname === '/manifest.json' ||
        url.pathname.startsWith('/livewire/') ||
        url.pathname.startsWith('/push-subscriptions') ||
        url.pathname.startsWith('/pwa/') ||
        url.pathname.startsWith('/telegram/')
    ) {
        return;
    }

    // HTML navigation: network-first, allowlisted cache fallback, then /offline.html
    if (request.mode === 'navigate') {
        const canCache = isCacheableHtmlPath(url.pathname);

        event.respondWith(
            fetch(request)
                .then((networkResponse) => {
                    const contentType = networkResponse.headers.get('content-type') || '';
                    if (
                        canCache &&
                        networkResponse.status === 200 &&
                        !networkResponse.redirected &&
                        contentType.includes('text/html')
                    ) {
                        const clone = networkResponse.clone();
                        caches.open(DYNAMIC_CACHE).then((cache) => {
                            cache.put(request, clone).then(() => trimCache(DYNAMIC_CACHE, MAX_DYNAMIC_ENTRIES));
                        });
                    }
                    return networkResponse;
                })
                .catch(async () => {
                    if (canCache) {
                        const cached = await caches.match(request);
                        if (cached) {
                            return cached;
                        }
                    }
                    return (await caches.match('/offline.html')) || Response.error();
                })
        );
        return;
    }

    // Static assets (build bundles, icons, fonts, styles, scripts, images): cache-first
    const isStaticAsset =
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/icons/') ||
        request.destination === 'style' ||
        request.destination === 'script' ||
        request.destination === 'image' ||
        request.destination === 'font';

    if (!isStaticAsset) {
        return;
    }

    event.respondWith(
        caches.match(request).then((cached) => {
            if (cached) {
                return cached;
            }

            return fetch(request).then((networkResponse) => {
                if (networkResponse.status === 200) {
                    const clone = networkResponse.clone();
                    caches.open(STATIC_CACHE).then((cache) => cache.put(request, clone));
                }
                return networkResponse;
            });
        })
    );
});

// Web Push event listener (PNG icon + monochrome Android status-bar badge)
self.addEventListener('push', (event) => {
    let payload = { title: 'Family Hub', body: 'Pemberitahuan baru', data: { url: '/' } };

    if (event.data) {
        try {
            payload = event.data.json();
        } catch (_) {
            payload.body = event.data.text();
        }
    }

    const options = {
        body: payload.body || '',
        icon: payload.icon || '/icons/icon-192.png',
        badge: payload.badge || '/icons/badge-72.png',
        tag: payload.tag || 'family-hub-notification',
        renotify: true,
        data: payload.data || { url: '/' },
        actions: payload.actions || [],
    };

    event.waitUntil(
        self.registration.showNotification(payload.title || 'Family Hub', options)
    );
});

// Notification click: resolve full URL and focus/navigate existing PWA window before opening new one
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const rawUrl = (event.notification.data && event.notification.data.url) ? event.notification.data.url : '/';
    const targetUrl = new URL(rawUrl, self.location.origin).href;

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if (client.url === targetUrl && 'focus' in client) {
                    return client.focus();
                }
            }
            for (const client of clientList) {
                if (client.url.startsWith(self.location.origin) && 'focus' in client) {
                    if ('navigate' in client) {
                        return client.navigate(targetUrl).then((c) => (c ? c.focus() : client.focus()));
                    }
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
