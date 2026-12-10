{{--
    503 — krótka przerwa przy wgrywaniu nowej wersji portalu (deploy.sh: artisan down --render="errors::503").
    Strona jest samodzielna: bez Vite i bez zewnętrznych czcionek, ikon i skryptów. Widok renderuje się raz, przy
    `artisan down`, więc nazwę i logo witryny bierzemy wtedy z bazy (z zabezpieczeniem, gdy baza nie odpowiada).
    Wygląd płaski i czysty: biała strona, pasek postępu na całą szerokość u góry, logo, nagłówek z pomarańczowym
    akcentem marki, przycisk i odliczanie w jednym rzędzie. Bez kart, ramek, cieni i ilustracji.
    Kolory marki są stałe (kontrast ≥ 7:1), nie z palety witryny: strona nie może zależeć od ustawień.
    Sama odświeża się po 15 s (meta refresh + odliczanie). Pasek postępu animuje CSS, a przy ograniczonym ruchu
    przesuwa się co sekundę razem z odliczaniem. Komunikat w regionie role="status".
--}}
@php
    $site = (function () {
        try { return \App\Models\SiteSetting::current(); } catch (\Throwable $e) { return null; }
    })();
    $siteName = $site?->site_name ?: config('app.name');
    // Logo jako ścieżka na tym samym serwerze (pliki z storage działają też w trakcie wdrożenia).
    $logo = (function () use ($site) {
        try { $url = $site?->logoUrl(); } catch (\Throwable $e) { $url = null; }

        return $url ? (parse_url($url, PHP_URL_PATH) ?: null) : null;
    })();
    $retry = 15;
@endphp
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta http-equiv="refresh" content="{{ $retry }}">
    <title>Wgrywamy nową wersję — {{ $siteName }}</title>
    <style>
        :root { --brand: #1752bf; --brand-bright: #1e6dff; --brand-light: #e8f0ff; --accent: #ea8f00; --ink: #1d1d1a; --muted: #4b5563; }
        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body { min-height: 100vh; display: flex; flex-direction: column; color: var(--ink); background: #fff;
               font-family: Montserrat, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; line-height: 1.6; }
        .progress { height: .5rem; background: var(--brand-light); }
        .progress span { display: block; height: 100%; width: 0; background: var(--brand-bright); animation: fill {{ $retry }}s linear forwards; }
        @keyframes fill { to { width: 100%; } }
        main { flex: 1; display: flex; align-items: center; padding: 3rem 1.5rem; }
        .wrap { width: 100%; max-width: 40rem; margin: 0 auto; }
        .logo { display: block; height: 3.5rem; width: auto; max-width: 16rem; object-fit: contain; }
        .site { margin: 0; font-size: 1rem; font-weight: 700; }
        .kicker { margin: 3rem 0 0; font-size: .8125rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--brand); }
        h1 { margin: .5rem 0 0; font-size: 2.5rem; line-height: 1.15; font-weight: 800; letter-spacing: -.01em; }
        .accent { display: block; width: 4rem; height: .3rem; margin-top: 1.25rem; background: var(--accent); }
        p.lead { max-width: 32rem; margin: 1.5rem 0 0; font-size: 1.125rem; }
        .actions { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem 1.5rem; margin-top: 2.25rem; }
        a.btn { display: inline-flex; align-items: center; min-height: 3rem; padding: 0 1.5rem; background: var(--brand); color: #fff;
                font-weight: 700; text-decoration: none; }
        a.btn:hover { background: var(--ink); }
        a.btn:focus-visible { outline: 3px solid var(--ink); outline-offset: 3px; }
        .meta { margin: 0; font-size: 1rem; color: var(--muted); }
        .meta strong { color: var(--ink); font-variant-numeric: tabular-nums; }
        footer { padding: 1.25rem 1.5rem; font-size: .875rem; color: var(--muted); }
        footer .wrap { max-width: 40rem; }
        @media (prefers-reduced-motion: reduce) { .progress span { animation: none; } }
        @media (max-width: 30rem) { h1 { font-size: 1.875rem; } .kicker { margin-top: 2rem; } }
        @media (forced-colors: active) { .progress span, .accent { background: CanvasText; forced-color-adjust: none; } a.btn { border: 2px solid ButtonText; } }
    </style>
</head>
<body>
    <div class="progress" aria-hidden="true"><span></span></div>
    <main>
        <div class="wrap">
            @if ($logo)
                <img class="logo" src="{{ $logo }}" alt="{{ $siteName }}">
            @else
                <p class="site">{{ $siteName }}</p>
            @endif
            <p class="kicker">Przerwa techniczna</p>
            <h1>Wgrywamy nową wersję portalu</h1>
            <span class="accent" aria-hidden="true"></span>
            <div role="status">
                <p class="lead">Za kilkanaście sekund wszystko będzie działać. Strona odświeży się sama. Nie musisz nic robić.</p>
            </div>
            <div class="actions">
                <a class="btn" href="">Odśwież teraz</a>
                <p class="meta" aria-hidden="true">Odświeżenie za <strong id="countdown">{{ $retry }}</strong> s</p>
            </div>
        </div>
    </main>
    <footer><div class="wrap">SektorCMS</div></footer>
    <script>
        (function () {
            var total = {{ $retry }}, left = total, el = document.getElementById('countdown'), bar = document.querySelector('.progress span');
            var t = setInterval(function () {
                left -= 1;
                if (el) el.textContent = Math.max(left, 0);
                // Przy ograniczonym ruchu pasek nie jest animowany CSS-em: przesuwamy go co sekundę, żeby zgadzał się z odliczaniem.
                if (bar) bar.style.width = Math.min(100, (total - Math.max(left, 0)) / total * 100) + '%';
                if (left <= 0) { clearInterval(t); location.reload(); }
            }, 1000);
        })();
    </script>
</body>
</html>
