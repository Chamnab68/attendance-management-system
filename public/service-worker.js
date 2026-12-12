self.addEventListener('install', (event) => {
  event.waitUntil(caches.open('beltei-app-v1').then((cache) => cache.addAll(['/app', '/manifest.webmanifest', '/images/beltei-logo.png'])));
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
  const url = new URL(event.request.url);
  if (url.pathname.startsWith('/api/') || event.request.method !== 'GET') return;
  if (url.pathname.startsWith('/app')) {
    event.respondWith(fetch(event.request).catch(() => caches.match('/app')));
  }
});
