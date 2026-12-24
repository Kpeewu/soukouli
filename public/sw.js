// Service worker minimal : rend l'application installable.
// Volontairement aucun cache ni interception des requêtes (pas de mode hors-ligne,
// aucune donnée d'élève/parent stockée sur l'appareil).
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
