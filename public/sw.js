// Service Worker: powiadomienia push, kliknięcia powiadomień i komunikat przy braku połączenia.
// Stron nie zapisujemy: po wdrożeniu stara kopia szukałaby skasowanych plików CSS i pokazywała się bez wyglądu.
const OFFLINE = `<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Brak połączenia</title>
<style>
body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #fff; color: #1d1d1a; font: 1.125rem/1.6 system-ui, sans-serif; }
main { max-width: 32rem; padding: 2rem; }
h1 { margin: 0 0 1rem; font-size: 2rem; line-height: 1.2; }
a { display: inline-block; margin-top: 1rem; padding: .75rem 1.5rem; border-radius: .375rem; background: #1d1d1a; color: #fff; font-weight: 700; text-decoration: none; }
a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 3px; }
</style>
</head>
<body>
<main>
<h1>Brak połączenia</h1>
<p>Nie udało się wczytać strony. Sprawdź połączenie z internetem i spróbuj ponownie.</p>
<a href="">Spróbuj ponownie</a>
</main>
</body>
</html>`;

self.addEventListener('install', () => self.skipWaiting());

// Kasuje też kopie zapisane przez wcześniejsze wersje tego pliku.
self.addEventListener('activate', e => {
    e.waitUntil(
        caches.keys()
            .then(keys => Promise.all(keys.map(k => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', e => {
    if (e.request.method !== 'GET' || e.request.mode !== 'navigate') return;
    e.respondWith(
        fetch(e.request).catch(() => new Response(OFFLINE, {
            status: 503,
            headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' },
        }))
    );
});

// Odbiór powiadomienia push — wyświetla natywne powiadomienie systemowe.
self.addEventListener('push', e => {
    if (!e.data) return;

    const data = e.data.json();

    e.waitUntil(
        self.registration.showNotification(data.title || 'FEER', {
            body:  data.body  || '',
            icon:  data.icon  || '/img/pwa-icon-192.png',
            badge: '/img/pwa-icon-192.png',
            data:  { url: data.url || '/' },
        })
    );
});

// Kliknięcie powiadomienia — otwiera lub skupia właściwy URL.
self.addEventListener('notificationclick', e => {
    e.notification.close();

    e.waitUntil(
        clients.matchAll({ type: 'window' }).then(wins => {
            const target = e.notification.data?.url || '/';
            const match = wins.find(w => w.url === target && 'focus' in w);
            return match ? match.focus() : clients.openWindow(target);
        })
    );
});
