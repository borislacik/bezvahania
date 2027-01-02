/**
 * Service worker of the phone admin (served at /app/sw). Shows notifications and a page for lost connection.
 * No pages or data of the administration are ever stored in the phone.
 */
const CACHE = 'offline-1';
const OFFLINE_URL = '/app/offline';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE)
            .then((cache) => cache.add(new Request(OFFLINE_URL, { cache: 'reload' })))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((names) => Promise.all(names.filter((name) => name !== CACHE).map((name) => caches.delete(name))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    if (event.request.mode === 'navigate' && event.request.method === 'GET') {
        event.respondWith(fetch(event.request).catch(() => caches.match(OFFLINE_URL)));
    }
});

self.addEventListener('push', (event) => {
    const { title, body, url } = event.data.json();

    event.waitUntil(
        self.registration.showNotification(title, {
            body,
            icon: '/app-icons/icon-192.png',
            badge: '/app-icons/badge-96.png',
            data: { url },
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const { url } = event.notification.data;

    event.waitUntil(
        self.clients.matchAll({ type: 'window' }).then(async ([client]) => {
            if (!client) {
                return self.clients.openWindow(url);
            }

            await client.focus();

            return client.navigate(url);
        }),
    );
});
