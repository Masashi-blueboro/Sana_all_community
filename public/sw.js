self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

// Pass-through handler; requests always go to the network.
self.addEventListener('fetch', () => {});

self.addEventListener('push', (event) => {
    const data = event.data ? event.data.json() : {};
    const tasks = [
        self.registration.showNotification(data.title || 'Sana All Community', {
            body: data.body || '',
            icon: '/images/pwa-icon-192.png',
            tag: data.tag,
            data: { url: data.url || '/' },
        }),
    ];

    if ('count' in data && 'setAppBadge' in self.navigator) {
        tasks.push(data.count > 0 ? self.navigator.setAppBadge(data.count) : self.navigator.clearAppBadge());
    }

    event.waitUntil(Promise.all(tasks));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = event.notification.data?.url || '/';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            const client = clients.find((c) => 'focus' in c);
            if (client) {
                client.navigate(url);
                return client.focus();
            }
            return self.clients.openWindow(url);
        })
    );
});
