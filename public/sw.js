/*
 * Teamras service worker: keeps the app's own files (styles, scripts, fonts, icons) on the phone so it
 * opens fast, and shows an offline page instead of the browser's error when there is no connection.
 * Pages and Livewire requests always go to the server, so nobody ever sees stale or someone else's data.
 */
const CACHE = 'teamras-static-v1'
const OFFLINE_URL = '/offline.html'
const PRECACHE = [OFFLINE_URL, '/manifest.webmanifest', '/icons/icon-192.png', '/icons/app-icon.svg']
const STATIC_PATHS = ['/build/', '/icons/', '/images/', '/splash/']

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()))
})

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    )
})

self.addEventListener('fetch', (event) => {
    const request = event.request
    const url = new URL(request.url)

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return
    }

    // Pages: always from the server; the offline page only when the network fails.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)))

        return
    }

    // Versioned build files, fonts and icons: from the phone first, then the server.
    if (STATIC_PATHS.some((path) => url.pathname.startsWith(path))) {
        event.respondWith(
            caches.match(request).then((cached) => cached || fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone()
                    caches.open(CACHE).then((cache) => cache.put(request, copy))
                }

                return response
            })),
        )
    }
})
