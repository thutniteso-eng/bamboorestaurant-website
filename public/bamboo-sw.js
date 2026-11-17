const CACHE_NAME = 'bamboo-pos-v2';

self.addEventListener('install', event => {
    self.skipWaiting();
});

self.addEventListener('activate', event => {
    event.waitUntil(self.clients.claim());
});

// Real-time System Notification Click on Phone Lock Screen / Status Bar
self.addEventListener('notificationclick', event => {
    event.notification.close();
    const action = event.action;
    const data = event.notification.data || {};

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clientList => {
            for (let client of clientList) {
                if (client.url && client.url.includes('/pos') && 'focus' in client) {
                    client.postMessage({
                        type: 'NOTIFICATION_ACTION',
                        action: action,
                        data: data
                    });
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow('/pos-app');
            }
        })
    );
});

self.addEventListener('fetch', event => {
    // Only cache static images and css, pass-through api and dynamic endpoints
    if (event.request.method !== 'GET') return;
    const url = new URL(event.request.url);
    if (url.pathname.startsWith('/bamboo/api/') || url.pathname.startsWith('/v1/mobile/')) {
        return; // Always fetch network directly for APIs
    }
});
