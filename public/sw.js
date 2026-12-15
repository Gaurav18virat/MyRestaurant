/* MyRestaurant service worker — caches static assets; network-first for pages with an offline fallback.
   Private pages (owner, admin, khata, earnings) are never cached. */
const VERSION = 'mr-v2';
const BASE = self.registration.scope;
const STATIC = [
    'css/app.css', 'css/restaurant-theme.css', 'js/app.js', 'offline',
    'icons/icon-192.png', 'icons/icon-512.png', 'manifest.webmanifest'
].map(p => new URL(p, BASE).toString());

self.addEventListener('install', e => {
    e.waitUntil(caches.open(VERSION).then(c => c.addAll(STATIC)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', e => {
    e.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(k => k !== VERSION).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});

const PRIVATE = /\/(owner|admin|my-khata|khata|favorites|t)\b/;

self.addEventListener('fetch', e => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);

    if (url.origin === location.origin && PRIVATE.test(url.pathname.replace(new URL(BASE).pathname, '/'))) return;

    // Static assets: cache-first
    if (url.origin === location.origin && /\.(css|js|png|webp|jpg|jpeg|svg|woff2?)$/.test(url.pathname)) {
        e.respondWith(caches.match(req).then(hit => hit || fetch(req).then(res => {
            if (res.ok && !url.pathname.includes('/storage/')) { const copy = res.clone(); caches.open(VERSION).then(c => c.put(req, copy)); }
            return res;
        })));
        return;
    }

    // Pages: network-first, offline fallback
    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(() => caches.match(new URL('offline', BASE).toString())));
    }
});

// Order alert notifications (shown by the owner panel): focus an open panel tab or open the orders page.
self.addEventListener('notificationclick', e => {
    e.notification.close();
    const url = (e.notification.data && e.notification.data.url) || BASE;
    e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(list => {
        const tab = list.find(c => c.url.includes('/owner'));
        if (tab) { tab.navigate(url).catch(() => {}); return tab.focus(); }
        return self.clients.openWindow(url);
    }));
});