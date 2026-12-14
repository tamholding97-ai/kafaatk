// Service Worker for HRM PWA with mobile optimization
const CACHE_NAME = 'hrm-pwa-v3';
const STATIC_CACHE_URLS = [
    '/',
    '/manifest.json',
    '/pwa-icons/icon-192x192.png',
    '/pwa-icons/icon-512x512.png',
    '/assets/css/admin.css',
    '/assets/js/main.js',
    '/assets/plugins/bootstrap/css/bootstrap.min.css',
    '/assets/plugins/jquery/jquery-3.7.1.min.js',
];

// Important routes that should be cached for better PWA experience
const IMPORTANT_ROUTES = [
    '/admin/dashboard',
    '/hr/dashboard',
    '/staff/dashboard',
    '/attendance',
    '/leave/request',
    '/employee-directories',
    '/notices',
    '/sticky-notes',
    '/users/profile'
];

// Install event - cache essential resources
self.addEventListener("install", (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => {
                return cache.addAll(STATIC_CACHE_URLS);
            })
            .then(() => {
                return self.skipWaiting();
            })
            .catch((error) => {
                console.error('Service Worker installation failed:', error);
            })
    );
});

// Activate event - clean up old caches and take control
self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches.keys()
            .then((cacheNames) => {
                return Promise.all(
                    cacheNames.map((cacheName) => {
                        if (cacheName !== CACHE_NAME) {
                            return caches.delete(cacheName);
                        }
                    })
                );
            })
            .then(() => {
                return self.clients.claim();
            })
    );
});

// Fetch event - implement caching strategies for mobile performance
self.addEventListener("fetch", (event) => {
    const {request} = event;
    const url = new URL(request.url);

    // Skip non-GET requests
    if (request.method !== 'GET') {
        return;
    }

    // Skip chrome-extension and other non-http requests
    if (!url.protocol.startsWith('http')) {
        return;
    }

    // Check if this is an important route that should be cached
    const isImportantRoute = IMPORTANT_ROUTES.some(route => url.pathname.startsWith(route));

    // Handle different types of requests with appropriate strategies
    if (url.pathname === '/' || url.pathname === '/sign-in' || isImportantRoute) {
        // For main app pages and important routes, use network-first strategy with aggressive caching
        event.respondWith(networkFirstStrategy(request, true));
    } else if (url.pathname.includes('/assets/') || url.pathname.includes('/pwa-icons/') ||
        url.pathname.includes('/build/') || url.pathname.includes('/vendor/') ||
        url.pathname.endsWith('.css') || url.pathname.endsWith('.js') ||
        url.pathname.endsWith('.png') || url.pathname.endsWith('.jpg') ||
        url.pathname.endsWith('.jpeg') || url.pathname.endsWith('.gif') ||
        url.pathname.endsWith('.svg') || url.pathname.endsWith('.ico') ||
        url.pathname.endsWith('.woff') || url.pathname.endsWith('.woff2') ||
        url.pathname.endsWith('.ttf') || url.pathname.endsWith('.eot')) {
        // For static assets, use cache-first strategy
        event.respondWith(cacheFirstStrategy(request));
    } else if (url.pathname.includes('/api/') || url.pathname.includes('/ajax/') ||
        url.pathname.includes('/checkin') || url.pathname.includes('/checkout') ||
        url.pathname.includes('/break/') || url.pathname.includes('/store') ||
        url.pathname.includes('/update') || url.pathname.includes('/delete')) {
        // For API calls and dynamic actions, use network-first with limited caching
        event.respondWith(networkFirstStrategy(request, false));
    } else if (url.pathname.startsWith('/admin/') || url.pathname.startsWith('/hr/') ||
        url.pathname.startsWith('/staff/') || url.pathname.startsWith('/users/') ||
        url.pathname.startsWith('/employee-directories')) {
        // For authenticated pages, use network-first strategy
        event.respondWith(networkFirstStrategy(request, true));
    } else {
        // For other requests, try network first, then cache
        event.respondWith(networkFirstStrategy(request, false));
    }
});

// Network-first strategy (good for dynamic content)
async function networkFirstStrategy(request, shouldCache = true) {
    try {
        const networkResponse = await fetch(request);
        // Cache successful responses
        if (networkResponse && networkResponse.status === 200 && networkResponse.ok && shouldCache) {
            const cache = await caches.open(CACHE_NAME);
            const contentLength = networkResponse.headers.get('content-length');
            // Only cache if it's a valid response and not too large
            if (!contentLength || contentLength < 5000000) { // 5MB limit
                await cache.put(request, networkResponse.clone());
            }
        }

        return networkResponse;
    } catch (error) {
        const cachedResponse = await caches.match(request);

        if (cachedResponse) {
            return cachedResponse;
        }

        // Return offline page for navigation requests
        if (request.mode === 'navigate') {
            return caches.match('/pwa/offline');
        }

        throw error;
    }
}

// Cache-first strategy (good for static assets)
async function cacheFirstStrategy(request) {
    const cachedResponse = await caches.match(request);

    if (cachedResponse) {
        return cachedResponse;
    }

    try {
        const networkResponse = await fetch(request);

        if (networkResponse.ok && networkResponse.status === 200) {
            const cache = await caches.open(CACHE_NAME);
            // Only cache if it's a valid response and not too large
            if (networkResponse.headers.get('content-length') < 5000000) {
                cache.put(request, networkResponse.clone());
            }
        }

        return networkResponse;
    } catch (error) {
        console.error('Failed to fetch static asset:', request.url, error);
        // Try to return a cached version if available
        const fallbackCache = await caches.match(request);
        if (fallbackCache) {
            return fallbackCache;
        }
        throw error;
    }
}

// Push notification event
self.addEventListener("push", (event) => {
    const options = {
        body: event.data
            ? event.data.text()
            : "New notification from HRM Application",
        icon: "/pwa-icons/icon-192x192.png",
        badge: "/pwa-icons/icon-192x192.png",
        vibrate: [100, 50, 100],
        data: {
            dateOfArrival: Date.now(),
            primaryKey: 1,
        },
        actions: [
            {
                action: "explore",
                title: "View",
                icon: "/pwa-icons/icon-192x192.png",
            },
            {
                action: "close",
                title: "Close",
                icon: "/pwa-icons/icon-192x192.png",
            },
        ],
    };

    event.waitUntil(
        self.registration.showNotification("HRM Application", options)
    );
});

// Notification click event
self.addEventListener("notificationclick", (event) => {
    event.notification.close();

    if (event.action === "explore") {
        event.waitUntil(clients.openWindow("/"));
    }
});

// Message event for debugging and PWA updates
self.addEventListener("message", (event) => {
    if (event.data && event.data.type === "SKIP_WAITING") {
        self.skipWaiting();
    }
});





