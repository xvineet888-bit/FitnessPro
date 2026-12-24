// Never store or replay pages, form submissions, uploads or API responses.
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET' || req.mode !== 'navigate' ||
      !req.url.startsWith(self.registration.scope)) return;
  event.respondWith(fetch(req).catch(() => new Response(
    `<!doctype html><html lang="en"><meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Connection lost | FitnessPro</title>
    <style>body{background:#101210;color:white;display:grid;place-items:center;min-height:95vh;font:16px/1.55 system-ui}main{max-width:26rem;padding:24px}b{color:#c5f467}a{display:inline-block;background:#c5f467;padding:12px 18px;border-radius:10px;color:#101210;font-weight:700;text-decoration:none}</style>
    <main><strong>FITNESS<b>PRO</b></strong><h1>Can’t connect</h1>
    <p>Check your internet connection and try again. FitnessPro needs a connection to load your logs.</p>
    <a href="${new URL('index.php',self.registration.scope).href}">Reopen FitnessPro</a></main></html>`,
    {status:503,headers:{'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store'}}
  )));
});
