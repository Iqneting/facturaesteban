/* App instalable: solo se cachean icono y manifiesto.
   La pantalla (index.php), la navegación y api.php NUNCA se cachean:
   siempre se piden frescos al servidor, para que una corrección de
   seguridad llegue de inmediato y nunca se sirva una versión vieja. */
const CACHE = "facturacion-esteban-v2";
const ESTATICOS = ["./manifest.webmanifest", "./icono.svg"];

self.addEventListener("install", (e) => {
  e.waitUntil(
    caches.open(CACHE)
      .then((c) => c.addAll(ESTATICOS))
      .then(() => self.skipWaiting())
  );
});
self.addEventListener("activate", (e) => {
  e.waitUntil(
    caches.keys()
      .then((claves) => Promise.all(claves.map((k) => caches.delete(k))))
      .then(() => caches.open(CACHE).then((c) => c.addAll(ESTATICOS)))
      .then(() => self.clients.claim())
  );
});
self.addEventListener("fetch", (e) => {
  const url = new URL(e.request.url);
  const esEstatico = ESTATICOS.some((p) => url.pathname.endsWith(p.replace("./", "/")));
  if (e.request.method === "GET" && esEstatico) {
    e.respondWith(
      caches.match(e.request).then((r) => r || fetch(e.request))
    );
    return;
  }
  /* Navegación, index.php, api.php y todo lo demás: red siempre,
     sin pasar por la caché HTTP del navegador. */
  e.respondWith(fetch(e.request, { cache: "no-store" }));
});
