{{--
    BIP podmiotu nie jest uruchomiony w panelu usługi SektorCMS („Uruchom BIP podmiotu” przy witrynie).
    Prosta strona bez zależności od ustawień witryny, kontrast tekstu ≥ 4,5:1.
--}}
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Moduł BIP nieaktywny</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f9fafb; color: #1d1d1a; }
        main { max-width: 40rem; margin: 10vh auto; padding: 2rem; background: #fff; border-radius: .5rem; }
        h1 { margin: 0 0 1rem; font-size: 1.75rem; line-height: 1.25; }
        p { margin: 0 0 1rem; line-height: 1.6; color: #374151; }
        a { color: #1650c8; font-weight: 600; }
        a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
    </style>
</head>
<body>
    <main id="main-content">
        <h1>Moduł BIP nieaktywny</h1>
        @if ($inAdmin ?? false)
            <p>Biuletyn Informacji Publicznej nie został uruchomiony dla tej witryny. Uruchamia go administrator usługi SektorCMS: przy witrynie zaznacza „Uruchom BIP podmiotu”. Zmiana działa po najbliższej synchronizacji z usługą (w panelu: Licencje i płatności → Synchronizuj).</p>
            <p><a href="{{ url(config('app.admin_prefix', 'admin')) }}">Wróć do panelu</a></p>
        @else
            <p>Biuletyn Informacji Publicznej tego podmiotu nie jest jeszcze dostępny.</p>
            <p><a href="{{ url('/') }}">Przejdź na stronę główną</a></p>
        @endif
    </main>
</body>
</html>
