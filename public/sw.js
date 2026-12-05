self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

// Pass-through handler; requests always go to the network.
self.addEventListener('fetch', () => {});

self.addEventListener('push', (event) => {
    const data = event.data ? event.data.json() : {};
    const isMessageCall = data.kind === 'message_call' && data.call;
    const notificationData = { url: data.url || '/' };
    const options = {
        body: data.body || '',
        icon: '/images/pwa-icon-192.png',
        tag: data.tag,
        data: notificationData,
    };

    if (isMessageCall) {
        notificationData.kind = data.kind;
        notificationData.call = data.call;
        options.requireInteraction = true;
        options.actions = Array.isArray(data.actions) ? data.actions : [];
    }

    const notificationTask = self.registration.showNotification(data.title || 'Sana All Community', options)
        .catch((error) => {
            console.error('Unable to display a push notification:', error);
        });
    const tasks = [notificationTask];

    if (isMessageCall) {
        tasks.push(
            self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
                clients.forEach((client) => {
                    client.postMessage({ type: 'incoming-message-call', call: data.call });
                });
            }),
        );
    }

    if ('count' in data && 'setAppBadge' in self.navigator) {
        tasks.push(data.count > 0 ? self.navigator.setAppBadge(data.count) : self.navigator.clearAppBadge());
    }

    event.waitUntil(Promise.all(tasks));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const data = event.notification.data || {};
    const url = new URL(data.url || '/', self.location.origin);

    if (url.origin !== self.location.origin) {
        url.href = `${self.location.origin}/`;
    }

    if (data.kind === 'message_call' && data.call?.id) {
        url.searchParams.set('messageCallId', data.call.id);
        if (['answer', 'decline'].includes(event.action)) {
            url.searchParams.set('messageCallAction', event.action);
        }
    }

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (clients) => {
            const client = clients.find((candidate) => new URL(candidate.url).origin === self.location.origin);
            if (client) {
                await client.navigate(url.href);
                return client.focus();
            }
            return self.clients.openWindow(url.href);
        })
    );
});
