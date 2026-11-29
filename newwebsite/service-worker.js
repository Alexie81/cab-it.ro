const CACHE_VERSION = "cabit-pwa-20261130-mobile-1";
const BASE_URL = new URL("./", self.registration.scope);
const OFFLINE_URL = new URL("offline.html", BASE_URL).href;
const HOME_URL = BASE_URL.href;
const PRECACHE_URLS = [
  HOME_URL,
  OFFLINE_URL,
  new URL("assets/css/cabit-editorial-contact.css?v=20261130-mobile-nav-1", BASE_URL).href,
  new URL("assets/css/cabit-article.css", BASE_URL).href,
  new URL("assets/css/cabit-home.min.css?v=20260819-5", BASE_URL).href,
  new URL("assets/js/cabit-next.min.js?v=20261130-mobile-nav-1", BASE_URL).href,
  new URL("assets/js/cabit-assistant-engine.min.js?v=20260821-26", BASE_URL).href,
  new URL("assets/img/brand/cab-it-header-symbol-clean.webp", BASE_URL).href,
  new URL("assets/img/brand/cab-it-c-symbol-app-v7.png", BASE_URL).href
];

self.addEventListener("install", (event) => {
  const requests = PRECACHE_URLS.map((url) => new Request(url, { cache: "reload" }));
  event.waitUntil(caches.open(CACHE_VERSION).then((cache) => cache.addAll(requests)).then(() => self.skipWaiting()));
});

self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((key) => key.startsWith("cabit-pwa-") && key !== CACHE_VERSION).map((key) => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener("fetch", (event) => {
  const request = event.request;
  if (request.method !== "GET") return;

  if (request.mode === "navigate") {
    event.respondWith(
      (async () => {
        const cache = await caches.open(CACHE_VERSION);

        try {
          const response = await fetch(request, { cache: "no-cache" });
          if (response.ok && response.type === "basic") {
            event.waitUntil(cache.put(request, response.clone()));
          }
          return response;
        } catch {
          // Query parameters can select different documents, including blog pages.
          return (await cache.match(request))
            || (await cache.match(OFFLINE_URL))
            || new Response("Sunteți offline. Pagina solicitată nu este disponibilă în cache.", {
              status: 503, headers: { "Content-Type": "text/plain; charset=utf-8" }
            });
        }
      })()
    );
    return;
  }

  const requestUrl = new URL(request.url);
  if (requestUrl.origin !== self.location.origin || !["style", "script", "font", "image"].includes(request.destination)) return;

  const sharedScript = requestUrl.pathname.match(/\/(cabit-(?:next|assistant-engine)\.min\.js)$/);
  if (sharedScript) {
    const latestUrl = new URL("assets/js/" + sharedScript[1] + "?v=20260821-26", BASE_URL).href;
    event.respondWith(
      caches.open(CACHE_VERSION).then(async (cache) => {
        const cached = await cache.match(latestUrl);
        if (cached) return cached;
        const response = await fetch(latestUrl, { cache: "no-cache" });
        if (response.ok && response.type === "basic") await cache.put(latestUrl, response.clone());
        return response;
      })
    );
    return;
  }

  event.respondWith(
    caches.match(request).then((cached) => {
      const refreshed = fetch(request).then((response) => {
        if (response.ok && response.type === "basic") {
          const copy = response.clone();
          event.waitUntil(caches.open(CACHE_VERSION).then((cache) => cache.put(request, copy)));
        }
        return response;
      }).catch(() => cached);
      return cached || refreshed;
    })
  );
});
