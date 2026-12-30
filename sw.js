// Solo guardamos el aviso sin conexión y el icono. Nunca guardamos citas ni respuestas de la API.
const prefijo = 'guaperia-' + self.registration.scope + '-';
const version = prefijo + '1';
const inicio = self.registration.scope;
const aviso = new URL('sin-conexion.html', inicio).href;
const icono = new URL('iconos/icon-192.png', inicio).href;

self.addEventListener('install', evento => {
  evento.waitUntil(caches.open(version).then(cache => cache.addAll([aviso, icono])));
});
self.addEventListener('activate', evento => {
  evento.waitUntil((async () => {
    for (const clave of await caches.keys()) {
      if (clave.startsWith(prefijo) && clave !== version) await caches.delete(clave);
    }
    await self.clients.claim();
  })());
});
self.addEventListener('fetch', evento => {
  const peticion = evento.request;
  if (peticion.method !== 'GET') return;
  if (peticion.url === icono) {
    evento.respondWith(fetch(peticion).catch(() => caches.match(icono)));
  } else if (peticion.mode === 'navigate' && [inicio, inicio + 'index.html'].includes(peticion.url.split('?')[0])) {
    evento.respondWith(fetch(peticion).catch(() => caches.match(aviso)));
  }
});
