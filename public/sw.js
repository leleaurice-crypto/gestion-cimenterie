/*
 * Service worker de l'application installable (PWA).
 *
 * Les pages ne sont jamais mises en cache : elles contiennent des données privées
 * (commissions, montants) et doivent toujours venir du serveur. Seuls les fichiers
 * statiques (styles, scripts, icônes) sont gardés pour accélérer le chargement.
 * Sans connexion, une page d'information s'affiche.
 */
const CACHE = 'cimenterie-v1';
// Chemins relatifs à l'emplacement du site (racine ou sous-dossier).
const BASE = new URL(self.registration.scope).pathname;
const HORS_LIGNE = BASE + 'offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE)
            .then((cache) => cache.addAll([HORS_LIGNE, BASE + 'icons/icon-192.png']))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((cles) => Promise.all(cles.filter((cle) => cle !== CACHE).map((cle) => caches.delete(cle))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const requete = event.request;

    if (requete.method !== 'GET') {
        return;
    }

    // Pages : toujours le réseau ; page d'information si la connexion est coupée.
    if (requete.mode === 'navigate') {
        event.respondWith(fetch(requete).catch(() => caches.match(HORS_LIGNE)));
        return;
    }

    // Fichiers statiques versionnés par Vite et icônes : cache d'abord.
    const url = new URL(requete.url);
    if (url.origin === self.location.origin && (url.pathname.startsWith(BASE + 'build/') || url.pathname.startsWith(BASE + 'icons/'))) {
        event.respondWith(
            caches.match(requete).then((enCache) => enCache || fetch(requete).then((reponse) => {
                if (reponse.ok) {
                    const copie = reponse.clone();
                    caches.open(CACHE).then((cache) => cache.put(requete, copie));
                }

                return reponse;
            }))
        );
    }
});
