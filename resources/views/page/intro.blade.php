{{--
    Strona typu „Intro” (App\PageTypes\Types\Intro, PageController::show): samodzielny, pełnoekranowy ekran wyboru
    z dwiema połówkami. Bez nagłówka, menu i stopki witryny; zostają <title>, opis, język, analityka, baner cookies
    i skip-link. Style są tutaj (bez builda): płasko, kolory marki, Montserrat.

    Dostępność: każda połowa to jeden link z nazwą „Wejdź: …”; napisy stoją na jednolitym polu (kontrast ≥ 6:1 także
    na zdjęciu, w hover i w fokusie); fokus = ciemna i biała obwódka wewnątrz połowy; zdjęcia tła są ozdobą (CSS);
    prefers-reduced-motion wyłącza przejścia; na wąskim albo niskim ekranie połowy stoją jedna pod drugą.
--}}
@php
    $mourningOn = $siteSettings->mourningActive() && ! (auth()->check() && auth()->user()->isAdmin());
    $description = trim((string) ($page->meta_description ?: ($intro['tagline'] ?: $siteSettings->meta_description)));
@endphp
<!DOCTYPE html>
<html lang="pl"@if ($mourningOn) class="mourning-mode"@endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ ($intro['as_home'] ?? false) && request()->is('/') ? $siteSettings->site_name : $page->title.' — '.$siteSettings->site_name }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ $siteSettings->allow_indexing ? 'index, follow' : 'noindex, nofollow' }}">
    <link rel="canonical" href="{{ ($intro['as_home'] ?? false) ? url('/') : url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteSettings->site_name }}">
    <meta property="og:title" content="{{ $page->title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($ogImage = $siteSettings->ogImageUrl())<meta property="og:image" content="{{ $ogImage }}">@endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&display=swap">
    {{-- Ikony Font Awesome, baner cookies i banery korzystają z gotowego pakietu witryny. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @if ($mourningOn) html.mourning-mode { filter: grayscale(1); } @endif
        .intro-body { margin: 0; min-height: 100vh; min-height: 100dvh; display: flex; flex-direction: column; background: #fff; color: #1D1D1A;
            font-family: Montserrat, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; line-height: 1.4; }
        .intro-skip { position: absolute; left: 1rem; top: -10rem; z-index: 50; padding: .75rem 1.25rem; background: #1D1D1A; color: #fff; font-weight: 700; text-decoration: none; }
        .intro-skip:focus { top: 1rem; outline: 3px solid #fff; outline-offset: 2px; }
        .intro-main { flex: 1; display: flex; flex-direction: column; }
        .intro-stage { position: relative; flex: 1; display: flex; min-height: 34rem; }
        .intro-nav { flex: 1; display: flex; }
        .intro-nav:focus { outline: none; }
        .intro-halves { flex: 1; display: grid; grid-template-columns: 1fr 1fr; margin: 0; padding: 0; list-style: none; }
        .intro-halves > li { display: flex; }

        /* Połowa = jeden link. Bez zdjęcia: płaski kolor. Ze zdjęciem: zdjęcie pod barwną nakładką (--a = krycie). */
        .intro-half { --a: .35; position: relative; flex: 1; display: block; background-color: var(--bg); color: var(--ink); text-decoration: none; }
        .intro-half--photo { background-image: linear-gradient(rgba(var(--tint), var(--a)), rgba(var(--tint), var(--a))), var(--photo); background-size: cover; background-position: center; }
        .intro-half--photo:hover, .intro-half--photo:focus-visible { --a: .6; }
        .intro-half:focus-visible { outline: 4px solid #fff; outline-offset: -8px; box-shadow: inset 0 0 0 12px #1D1D1A; }
        .intro-half-body { position: absolute; top: calc(50% + 1.5rem); display: flex; flex-direction: column; gap: 1.25rem; max-width: calc(100% - 3rem); }
        .intro-half--left .intro-half-body { right: 2rem; align-items: flex-end; text-align: right; }
        .intro-half--right .intro-half-body { left: 2rem; align-items: flex-start; text-align: left; }
        /* Napisy na jednolitym polu w kolorze połowy: czytelne na każdym zdjęciu. */
        .intro-label { display: block; padding: .5rem 1rem; background: var(--bg); color: var(--ink); font-size: clamp(1.25rem, 2.2vw, 1.875rem); font-weight: 700; letter-spacing: .04em; text-transform: uppercase; overflow-wrap: anywhere; }
        .intro-go { display: inline-flex; align-items: center; gap: .75rem; min-height: 3rem; padding: 0 1.5rem; background: #fff; color: #1D1D1A; font-size: 1rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .intro-go i { transition: transform .15s ease; }
        .intro-half:hover .intro-go, .intro-half:focus-visible .intro-go { background: #EA8F00; color: #1D1D1A; }
        .intro-half--orange:hover .intro-go, .intro-half--orange:focus-visible .intro-go { background: #1D1D1A; color: #fff; }
        .intro-half--left:hover .intro-go i { transform: translateX(-.25rem); }
        .intro-half--right:hover .intro-go i { transform: translateX(.25rem); }

        /* Nagłówek na białym polu na styku połówek, tuż nad podpisami. */
        .intro-head { position: absolute; left: 50%; bottom: calc(50% + 1.5rem); transform: translateX(-50%); z-index: 2; box-sizing: border-box; width: max-content; max-width: min(44rem, calc(100% - 3rem));
            padding: 1.75rem 2.5rem; background: #fff; color: #1D1D1A; text-align: center; }
        .intro-title { margin: 0; font-size: clamp(2rem, 5vw, 4rem); line-height: 1.05; font-weight: 800; letter-spacing: -.01em; overflow-wrap: anywhere; }
        .intro-logo { display: block; margin: 0 auto; width: auto; height: auto; max-width: 100%; max-height: 9rem; }
        .intro-accent { display: block; width: 4rem; height: .3rem; margin: 1.25rem auto 0; background: #EA8F00; }
        .intro-tagline { margin: 1rem 0 0; font-size: 1.125rem; font-weight: 600; }

        .intro-badge { position: absolute; top: 1.25rem; right: 1.25rem; z-index: 3; padding: .5rem; background: #fff; }
        .intro-badge img { display: block; width: auto; height: auto; max-width: 9rem; max-height: 9rem; }
        .intro-badge a, .intro-logos a { display: block; }
        .intro-badge a:focus-visible, .intro-logos a:focus-visible { outline: 3px solid #1D1D1A; outline-offset: 3px; }

        /* Układ „jedno zdjęcie na cały ekran”: logo na środku u góry, bezpośrednio na zdjęciu (bez białego pasa);
           nagłówek tekstem i zdanie pod spodem stoją na ciemnym polu, żeby były czytelne na każdym zdjęciu. */
        .intro-stage--full { flex-direction: column; background-color: #1D1D1A; }
        .intro-stage--full.intro-stage--photo { background-image: linear-gradient(rgba(29, 29, 26, .3), rgba(29, 29, 26, .3)), var(--photo); background-size: cover; background-position: center; }
        .intro-stage--full .intro-head { position: static; transform: none; width: auto; max-width: none; padding: 2.5rem 1.5rem 0; background: transparent; color: #fff; }
        .intro-stage--full .intro-logo { max-height: 8rem; }
        .intro-stage--full .intro-title--text, .intro-stage--full .intro-tagline { display: table; margin-left: auto; margin-right: auto; padding: .4rem 1rem; background: #1D1D1A; color: #fff; }
        .intro-stage--full .intro-title { font-size: clamp(1.75rem, 4vw, 3rem); }
        .intro-stage--full .intro-accent { margin-top: .75rem; }
        .intro-stage--full .intro-nav { align-items: center; justify-content: center; padding: 2.5rem 1.5rem 4rem; }
        .intro-stage--full .intro-halves { flex: 0 1 62rem; gap: 1.5rem; }
        .intro-stage--full .intro-half { display: flex; align-items: center; justify-content: center; min-height: 14rem; padding: 2.5rem 1.5rem; }
        .intro-stage--full .intro-half-body, .intro-stage--full .intro-half--left .intro-half-body, .intro-stage--full .intro-half--right .intro-half-body { position: static; max-width: 100%; align-items: center; text-align: center; }
        .intro-stage--full .intro-badge { top: .75rem; right: .75rem; }
        .intro-stage--full .intro-badge img { max-width: 7rem; max-height: 5rem; }

        .intro-cookies { position: absolute; left: 0; bottom: 0; z-index: 3; min-height: 2.75rem; padding: 0 1rem; border: 0; background: #fff; color: #1D1D1A; font: inherit; font-size: .875rem; font-weight: 600; text-decoration: underline; cursor: pointer; }
        .intro-cookies:hover { background: #1D1D1A; color: #fff; }
        .intro-cookies:focus-visible { outline: 3px solid #1D1D1A; outline-offset: -6px; box-shadow: inset 0 0 0 3px #fff; }
        .intro-banners { padding: 1.5rem 1rem; background: #fff; }
        .intro-logos { padding: 1.25rem 1.5rem; background: #fff; }
        .intro-logos ul { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 1.25rem 2.5rem; margin: 0; padding: 0; list-style: none; }
        .intro-logos img { display: block; width: auto; height: auto; max-width: 11rem; max-height: 4rem; }
        .intro-preview { padding: .5rem 1rem; background: #EA8F00; color: #1D1D1A; font-size: .875rem; font-weight: 700; text-align: center; }

        /* Wąski albo niski ekran: nagłówek na górze, połowy jedna pod drugą, znak pod nimi. */
        @media (max-width: 48rem), (max-height: 34rem) {
            .intro-stage { flex-direction: column; min-height: 0; }
            .intro-head { position: static; transform: none; width: auto; max-width: none; padding: 1.5rem 1.25rem; }
            .intro-logo { max-height: 6rem; }
            .intro-halves { grid-template-columns: 1fr; }
            .intro-half { display: flex; align-items: center; justify-content: center; min-height: 15rem; padding: 2rem 1.25rem; }
            .intro-half-body, .intro-half--left .intro-half-body, .intro-half--right .intro-half-body { position: static; max-width: 100%; align-items: center; text-align: center; }
            .intro-badge { position: static; display: flex; justify-content: center; padding: 1rem; }
            .intro-cookies { position: static; width: 100%; }
            .intro-stage--full .intro-nav { padding: 1.5rem 1rem; }
            .intro-stage--full .intro-badge img { max-width: 9rem; max-height: 9rem; }
        }
        @media (min-width: 48.0625rem) and (max-height: 34rem) { .intro-halves { grid-template-columns: 1fr 1fr; } }
        @media (prefers-reduced-motion: reduce) { .intro-go i { transition: none; } .intro-half:hover .intro-go i { transform: none; } }
        @media (forced-colors: active) { .intro-half:focus-visible { outline: 4px solid Highlight; } .intro-go, .intro-label { border: 1px solid CanvasText; } .intro-accent { background: CanvasText; } }
        @media print { .intro-skip, .intro-preview { display: none; } }
    </style>
    @include('partials.analytics')
</head>
<body class="intro-body">
    <a href="#intro-wybor" class="intro-skip">Przejdź do wyboru</a>
    @if ($preview ?? false)
        <p class="intro-preview" role="status">Podgląd wersji roboczej: ta strona nie jest jeszcze opublikowana.</p>
    @endif
    <main class="intro-main">
        @include('page.partials.typed.intro')
    </main>
    @include('partials.cookie-banner')
</body>
</html>
