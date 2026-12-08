/* Cache the static emergency guide; never store authenticated portal pages or live readings. */
const CACHE_NAME = 'daguitan-flood-monitor-v14';
const PRECACHE = [
  './manifest.webmanifest',
  './assets/css/landing.css',
  './assets/js/landing.js',
  './assets/icons/pwa-icon-192.png',
  './assets/icons/pwa-icon-512.png',
  './offline-guide.html'
];
const OFFLINE_GUIDE_URL = new URL('./offline-guide.html', self.registration.scope).href;
const CACHEABLE_PAGES = new Set([OFFLINE_GUIDE_URL]);

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((key) => key.indexOf('daguitan-flood-monitor-') === 0 && key !== CACHE_NAME).map((key) => caches.delete(key)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('push', (event) => {
  let payload = {};
  if (event.data) {
    try {
      payload = event.data.json();
    } catch (error) {
      payload = { body: event.data.text() };
    }
  }

  const title = typeof payload.title === 'string' && payload.title
    ? payload.title
    : 'Daguitan Flood Monitor';
  const notificationId = Number(payload.notificationId);
  const notificationType = typeof payload.type === 'string' ? payload.type : '';
  const critical = notificationType === 'flood_alert' || notificationType === 'admin_flood_alert';
  const actionTitle = critical
    ? 'View flood alert'
    : notificationType === 'announcement'
      ? 'Read advisory'
      : 'Open update';
  const options = {
    body: typeof payload.body === 'string' ? payload.body : 'A new flood monitoring update is available.',
    icon: './assets/img/dulag-logo.png',
    badge: './assets/icons/pwa-icon-192.png',
    tag: typeof payload.tag === 'string' ? payload.tag : 'daguitan-update',
    data: {
      url: typeof payload.url === 'string' ? payload.url : './',
      type: notificationType,
      notificationId: Number.isSafeInteger(notificationId) ? notificationId : null
    },
    actions: [{ action: 'open', title: actionTitle }],
    timestamp: Date.now(),
    lang: 'en-PH',
    dir: 'auto',
    requireInteraction: critical,
    vibrate: critical ? [350, 120, 350, 120, 500] : [180, 90, 180],
    renotify: false
  };
  if (typeof payload.image === 'string' && payload.image) {
    try {
      const imageUrl = new URL(payload.image, self.registration.scope);
      if (imageUrl.origin === self.location.origin && /^https?:$/.test(imageUrl.protocol)) {
        options.image = imageUrl.href;
      }
    } catch (error) {
      console.warn('Push notification image URL is invalid.', error);
    }
  }

  const notifyOpenPages = Number.isSafeInteger(notificationId) && notificationId > 0
    ? self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
      clients.forEach((client) => client.postMessage({ type: 'daguitan:push', notificationId }));
    })
    : Promise.resolve();

  event.waitUntil(Promise.all([
    self.registration.showNotification(title, options),
    notifyOpenPages
  ]));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  let target = new URL(event.notification.data && event.notification.data.url || './', self.registration.scope);
  if (target.origin !== self.location.origin) {
    const localHost = target.hostname === 'localhost'
      || target.hostname.endsWith('.localhost')
      || target.hostname === '127.0.0.1'
      || target.hostname === '[::1]';
    if (!localHost) return;
    target = new URL(target.pathname + target.search + target.hash, self.location.origin);
  }

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
      for (const client of clients) {
        const clientUrl = new URL(client.url);
        if (clientUrl.origin === target.origin && clientUrl.pathname === target.pathname) {
          if ('navigate' in client) {
            return client.navigate(target.href).then((navigatedClient) =>
              navigatedClient && 'focus' in navigatedClient ? navigatedClient.focus() : client.focus()
            ).catch(() => self.clients.openWindow(target.href));
          }
          if ('focus' in client) return client.focus();
        }
      }
      return self.clients.openWindow(target.href);
    })
  );
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;

  const isPage = event.request.mode === 'navigate'
    || (event.request.headers.get('accept') || '').includes('text/html');

  if (isPage) {
    event.respondWith(
      fetch(event.request)
        .then((response) => {
          if (CACHEABLE_PAGES.has(event.request.url) && response && response.status === 200 && response.type === 'basic') {
            const clone = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(event.request, clone));
          }
          return response;
        })
        .catch(async () => {
          const cachedPage = CACHEABLE_PAGES.has(event.request.url)
            ? await caches.match(event.request)
            : null;
          const guide = cachedPage || await caches.match(OFFLINE_GUIDE_URL);
          return guide || new Response('The offline emergency guide is not available on this device yet. Open it once while connected.', {
            status: 503,
            headers: { 'Content-Type': 'text/plain; charset=utf-8' }
          });
        })
    );
    return;
  }

  const assetUrl = new URL(event.request.url);
  if (assetUrl.origin !== self.location.origin || !/\.(?:css|js|png|svg|webmanifest|woff2?)$/i.test(assetUrl.pathname)) return;

  event.respondWith(
    caches.open(CACHE_NAME).then((cache) =>
      fetch(event.request)
        .then((response) => {
          if (response && response.status === 200 && response.type === 'basic') {
            const clone = response.clone();
            return cache.put(event.request, clone).then(
              () => response,
              (error) => {
                console.warn('Static asset could not be cached.', error);
                return response;
              }
            );
          }
          return response;
        })
        .catch(() => cache.match(event.request).then((cached) => cached || Response.error()))
    )
  );
});
