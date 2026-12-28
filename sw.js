// Application installable. Aucune page n'est gardée en mémoire (les comptes restent privés).
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', e => {
  if (e.request.mode === 'navigate') e.respondWith(fetch(e.request).catch(() => new Response('<meta charset="utf-8"><p>Pas de connexion. Réessaie.', { headers: { 'Content-Type': 'text/html; charset=utf-8' } })));
});
