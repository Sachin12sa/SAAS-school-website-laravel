/**
 * Shikshara Service Worker — Web Push Notifications
 *
 * Handles:
 *  - push events  → show browser notification
 *  - notificationclick → focus/open the URL from the notification
 *  - fetch        → passthrough (no caching strategy here; add offline later)
 *
 * Installed at scope '/' so it covers the entire admin panel.
 */

const CACHE_NAME = 'shikshara-sw-v1';

// ─── Install ──────────────────────────────────────────────────────────────────
self.addEventListener('install', () => {
    // Skip waiting so the new SW activates immediately on update
    self.skipWaiting();
});

// ─── Activate ─────────────────────────────────────────────────────────────────
self.addEventListener('activate', (event) => {
    event.waitUntil(
        // Claim all open tabs immediately (no page-reload required)
        self.clients.claim()
    );
});

// ─── Push ─────────────────────────────────────────────────────────────────────
self.addEventListener('push', (event) => {
    let data = {};

    if (event.data) {
        try {
            data = event.data.json();
        } catch {
            // Plain-text payload fallback
            data = { title: event.data.text() };
        }
    }

    const title   = data.title  || 'Shikshara';
    const options = {
        body:    data.body   || '',
        icon:    data.icon   || '/images/pwa-icon-192.png',
        badge:   data.badge  || '/images/pwa-badge-72.png',
        tag:     data.tag    || 'shikshara-alert',
        // Store the target URL so notificationclick can open it
        data:    { url: data.url || '/admin' },
        // Vibrate pattern: buzz, pause, buzz
        vibrate: [200, 100, 200],
        // Keep the notification visible until the user dismisses it
        requireInteraction: false,
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

// ─── Notification Click ───────────────────────────────────────────────────────
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = (event.notification.data && event.notification.data.url)
        ? event.notification.data.url
        : '/admin';

    event.waitUntil(
        self.clients
            .matchAll({ type: 'window', includeUncontrolled: true })
            .then((clientList) => {
                // If there's already a window open on the same origin, focus it
                for (const client of clientList) {
                    const clientUrl = new URL(client.url);
                    const target    = new URL(targetUrl, self.location.origin);

                    if (clientUrl.origin === target.origin && 'focus' in client) {
                        client.navigate(target.href);
                        return client.focus();
                    }
                }
                // Otherwise open a new window
                if (self.clients.openWindow) {
                    return self.clients.openWindow(targetUrl);
                }
            })
    );
});
