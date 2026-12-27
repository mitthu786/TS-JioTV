// TS-JioTV Service Worker
// Author: Techie Sneh (SnehTV) <techiesneh@protonmail.com>
'use strict';

const CACHE_NAME = 'ts-jiotv-static-v1';
const STATIC_ASSETS = [
    'manifest.json',
    'app/assets/css/app.css',
    'app/assets/css/player.css',
    'app/assets/css/watch.css',
    'app/assets/js/app.js',
    'app/assets/js/banner.js',
    'app/assets/js/catalog.js',
    'app/assets/js/guide.js',
    'app/assets/js/player.js',
    'app/assets/js/settings.js',
    'app/assets/images/mark.svg',
    'app/assets/vendor/manrope.woff2',
    'app/assets/vendor/hls.min.js',
];

function isCacheableStatic(url) {
    if (url.search && /(?:^|[?&])(?:ticket|format)=/i.test(url.search)) {
        return false;
    }
    const path = url.pathname;
    if (/(?:\.php|\.m3u8?|\.mpd|\.ts|\.m4s|\.mp4|\.aac|\.vtt)$/i.test(path)) {
        return false;
    }
    if (/\/(?:login|settings|catchup|watch|channel|guide|replay|live|storage|app\/assets\/data)(?:\/|$)/i.test(path)) {
        return false;
    }
    return /\/(?:app\/assets\/(?:css|js|images|vendor)\/.+|manifest\.json)$/i.test(path);
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key)),
            ))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET' || request.mode === 'navigate') {
        return;
    }
    const url = new URL(request.url);
    if (url.origin !== self.location.origin || !isCacheableStatic(url)) {
        return;
    }
    event.respondWith(
        caches.open(CACHE_NAME).then(async (cache) => {
            const cached = await cache.match(request);
            const network = fetch(request).then((response) => {
                if (response && response.ok && response.type === 'basic') {
                    cache.put(request, response.clone());
                }
                return response;
            }).catch(() => cached);
            return cached || network;
        }),
    );
});
