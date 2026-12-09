const CACHE_NAME = "autodash-v4"; // Naikkan versi agar cache lama bersih
const urlsToCache = [
  "./manifest.json",
  "./image/icon.png"
];

// 1. Install Service Worker
self.addEventListener("install", (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      console.log("Install SW: Caching static files");
      return cache.addAll(urlsToCache);
    })
  );
  self.skipWaiting();
});

// 2. Activate (Hapus cache lama)
self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames.map((cacheName) => {
          if (cacheName !== CACHE_NAME) {
            console.log("Menghapus cache lama:", cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
  self.clients.claim();
});

// 3. Fetch (Hanya cache aset statis, JANGAN cache halaman PHP)
self.addEventListener("fetch", (event) => {
  if (event.request.method !== 'GET') {
    return;
  }

  const url = new URL(event.request.url);

  // Abaikan request non-HTTP/HTTPS (seperti chrome-extension://)
  if (!url.protocol.startsWith('http')) {
    return;
  }

  // JANGAN cache halaman PHP, navigasi HTML, atau folder root agar session login tidak nyangkut
  if (
    event.request.mode === 'navigate' ||
    url.pathname.endsWith('.php') ||
    url.pathname.endsWith('/')
  ) {
    return;
  }

  event.respondWith(
    fetch(event.request)
      .then((response) => {
        if (!response || response.status !== 200 || response.type !== 'basic') {
          return response;
        }

        const responseToCache = response.clone();
        caches.open(CACHE_NAME).then((cache) => {
          cache.put(event.request, responseToCache);
        });

        return response;
      })
      .catch(() => {
        return caches.match(event.request);
      })
  );
});