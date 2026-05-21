/**
 * NOXARA - Service Worker
 */

const CACHE_NAME = 'noxara-v2.0.0';
const STATIC_ASSETS = [
    '/',
    '/assets/css/style.css',
    '/assets/css/animations.css',
    '/assets/css/mobile.css',
    '/assets/js/main.js',
    '/assets/img/icons/icons.svg',
    '/assets/img/pwa/icon-192.svg',
    '/manifest.json'
];

// Install
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting())
    );
});

// Activate
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys => {
            return Promise.all(
                keys.filter(key => key !== CACHE_NAME)
                    .map(key => caches.delete(key))
            );
        }).then(() => self.clients.claim())
    );
});

// Fetch
self.addEventListener('fetch', event => {
    // Skip non-GET requests
    if (event.request.method !== 'GET') return;
    
    // Skip API requests
    if (event.request.url.includes('/api/')) return;
    
    event.respondWith(
        caches.match(event.request)
            .then(cached => {
                // Network first for HTML pages
                if (event.request.headers.get('accept').includes('text/html')) {
                    return fetch(event.request)
                        .then(response => {
                            const clone = response.clone();
                            caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
                            return response;
                        })
                        .catch(() => cached);
                }
                
                // Cache first for assets
                return cached || fetch(event.request).then(response => {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
                    return response;
                });
            })
    );
});
