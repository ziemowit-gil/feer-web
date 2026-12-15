{{--
    Strona typu „Kampania” (App\PageTypes\Types\Campaign, PageController::show): samodzielna strona docelowa z jednym
    celem. Bez menu i stopki witryny: u góry samo logo (link do strony głównej), na dole nazwa organizacji, polityka
    prywatności i ustawienia cookies. Style są tutaj (bez builda): płasko, kolory marki, Montserrat.

    Dostępność: jeden <h1> (tytuł strony), sekcje z nagłówkami, skip-link do treści, przycisk z widocznym fokusem,
    tekst na jednolitym tle w kolorze marki (kontrast ≥ 6:1), zdjęcie z tekstem alternatywnym albo ozdobne,
    prefers-reduced-motion wyłącza płynne przewijanie.
--}}
@php
    $mourningOn = $siteSettings->mourningActive() && ! (auth()->check() && auth()->user()->isAdmin());
    $description = trim((string) ($page->meta_description ?: (($page->typeData()['lead'] ?? null) ?: $siteSettings->meta_description)));
    $siteLogo = $siteSettings->logoUrl();
@endphp
<!DOCTYPE html>
<html lang="pl"@if ($mourningOn) class="mourning-mode"@endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page->meta_title ?: $page->title }} — {{ $siteSettings->site_name }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ $siteSettings->allow_indexing ? 'index, follow' : 'noindex, nofollow' }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteSettings->site_name }}">
    <meta property="og:title" content="{{ $page->title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($ogImage = (($page->typeData()['camp_image'] ?? null) ?: $siteSettings->ogImageUrl()))<meta property="og:image" content="{{ \Illuminate\Support\Str::startsWith($ogImage, '/') ? url($ogImage) : $ogImage }}">@endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&display=swap">
    {{-- Ikony, formularz i baner cookies korzystają z gotowego pakietu witryny. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @php $brandPalette = $siteSettings->brandPalette(null); @endphp
    <style>
        :root { --color-brand: {{ $brandPalette['color'] }}; --color-brand-dark: {{ $brandPalette['dark'] }}; --color-brand-light: {{ $brandPalette['light'] }}; }
        @if ($mourningOn) html.mourning-mode { filter: grayscale(1); } @endif
        html { scroll-behavior: smooth; }
        .cp-body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: #fff; color: #1D1D1A;
            font-family: Montserrat, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; line-height: 1.5; }
        .cp-skip { position: absolute; left: 1rem; top: -10rem; z-index: 50; padding: .75rem 1.25rem; background: #1D1D1A; color: #fff; font-weight: 700; text-decoration: none; }
        .cp-skip:focus { top: 1rem; outline: 3px solid #fff; outline-offset: 2px; }
        .cp-wrap { box-sizing: border-box; width: 100%; max-width: 72rem; margin: 0 auto; padding: 0 1.5rem; }
        .cp-narrow { max-width: 46rem; }
        .cp-top { padding: 1rem 0; background: #fff; }
        .cp-top a { display: inline-flex; align-items: center; min-height: 2.75rem; color: #1D1D1A; font-weight: 800; font-size: 1.125rem; text-decoration: none; }
        .cp-top a:focus-visible, .cp-foot a:focus-visible, .cp-foot button:focus-visible { outline: 3px solid #1D1D1A; outline-offset: 3px; }
        .cp-top img { display: block; width: auto; height: auto; max-height: 3.5rem; max-width: 14rem; }
        .cp-main { flex: 1; }
        .cp-main:focus { outline: none; }

        .cp-hero { padding: 4rem 0; background: var(--bg); color: var(--ink); }
        .cp-hero-grid { display: grid; gap: 2.5rem; align-items: center; }
        .cp-hero-grid--image { grid-template-columns: minmax(0, 1.1fr) minmax(0, .9fr); }
        .cp-kicker { margin: 0 0 1rem; font-size: .9375rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .cp-title { margin: 0; font-size: clamp(2rem, 4.5vw, 3.5rem); line-height: 1.1; font-weight: 800; letter-spacing: -.01em; overflow-wrap: anywhere; }
        .cp-lead { margin: 1.25rem 0 0; max-width: 38rem; font-size: 1.25rem; line-height: 1.5; }
        .cp-hero-img { display: block; width: 100%; height: auto; max-height: 26rem; object-fit: cover; }
        /* Przycisk: jasny na niebieskim i ciemnym tle, ciemny na pomarańczowym; w każdym stanie kontrast ≥ 6:1. */
        .cp-btn { display: inline-flex; align-items: center; gap: .75rem; min-height: 3.25rem; margin-top: 2rem; padding: 0 1.75rem; background: #fff; color: #1D1D1A; font-size: 1.0625rem; font-weight: 700; text-decoration: none; }
        .cp-btn:hover { background: #EA8F00; color: #1D1D1A; }
        .cp-btn:focus-visible { outline: 3px solid var(--ink); outline-offset: 3px; }
        .cp--orange .cp-hero .cp-btn { background: #1D1D1A; color: #fff; }
        .cp--orange .cp-hero .cp-btn:hover { background: #fff; color: #1D1D1A; }
        .cp-final .cp-btn { margin-top: 0; background: #1D1D1A; color: #fff; }
        .cp-final .cp-btn:hover { background: #EA8F00; color: #1D1D1A; }
        .cp-final .cp-btn:focus-visible { outline-color: #1D1D1A; }

        .cp-section { padding: 3.5rem 0; }
        .cp-section--tint { background: #f3f4f6; }
        .cp-section:focus { outline: none; }
        .cp-h2 { margin: 0 0 1.75rem; font-size: clamp(1.5rem, 3vw, 2rem); line-height: 1.2; font-weight: 800; }
        .cp-h3 { margin: 0; font-size: 1.1875rem; line-height: 1.3; font-weight: 700; }
        .cp-p { margin: .5rem 0 0; font-size: 1.0625rem; line-height: 1.6; }
        .cp-benefits { display: grid; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); gap: 2rem; margin: 0; padding: 0; list-style: none; }
        .cp-benefit-icon { display: block; margin-bottom: .875rem; font-size: 1.75rem; color: #1752BF; }
        .cp-opinions { display: grid; grid-template-columns: repeat(auto-fit, minmax(18rem, 1fr)); gap: 1.5rem; margin: 0; padding: 0; list-style: none; }
        .cp-opinion { margin: 0; padding: 1.75rem; background: #f3f4f6; }
        .cp-opinion blockquote { margin: 0; }
        .cp-opinion blockquote p { margin: 0; font-size: 1.0625rem; line-height: 1.65; }
        .cp-opinion figcaption { margin-top: 1rem; font-weight: 700; }
        .cp-form { padding: 2rem; background: #fff; }
        .cp-note { margin: 1.25rem 0 0; font-size: .9375rem; color: #1D1D1A; }
        .cp-foot { padding: 1.25rem 0; background: #1D1D1A; color: #fff; font-size: .9375rem; }
        .cp-foot .cp-wrap { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1.5rem; }
        .cp-foot p { margin: 0 auto 0 0; }
        .cp-foot a, .cp-foot button { display: inline-flex; align-items: center; min-height: 2.75rem; padding: 0; border: 0; background: none; color: #fff; font: inherit; text-decoration: underline; text-underline-offset: 3px; cursor: pointer; }
        .cp-foot a:focus-visible, .cp-foot button:focus-visible { outline-color: #fff; }
        .cp-preview { margin: 0; padding: .5rem 1rem; background: #EA8F00; color: #1D1D1A; font-size: .875rem; font-weight: 700; text-align: center; }

        @media (max-width: 48rem) {
            .cp-hero { padding: 2.5rem 0; }
            .cp-hero-grid--image { grid-template-columns: 1fr; }
            .cp-section { padding: 2.5rem 0; }
            .cp-form { padding: 1.25rem; }
        }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
        @media (forced-colors: active) { .cp-btn { border: 2px solid ButtonText; } }
        @media print { .cp-skip, .cp-preview, .cp-foot button { display: none; } }
    </style>
    @include('partials.analytics')
</head>
<body class="cp-body">
    <a href="#cp-tresc" class="cp-skip">Przejdź do treści</a>
    @if ($preview ?? false)
        <p class="cp-preview" role="status">Podgląd wersji roboczej: ta strona nie jest jeszcze opublikowana.</p>
    @endif
    <header class="cp-top">
        <div class="cp-wrap">
            <a href="{{ url('/') }}" @if ($siteLogo) aria-label="{{ $siteSettings->site_name }}: strona główna" @endif>
                @if ($siteLogo)<img src="{{ $siteLogo }}" alt="{{ $siteSettings->site_name }}">@else{{ $siteSettings->site_name }}@endif
            </a>
        </div>
    </header>
    <main id="cp-tresc" class="cp-main" tabindex="-1">
        @include('page.partials.typed.campaign')
    </main>
    <footer class="cp-foot">
        <div class="cp-wrap">
            <p>{{ $siteSettings->site_name }}</p>
            <a href="{{ url('/polityka-prywatnosci') }}">Polityka prywatności</a>
            @if ($siteSettings->cookie_banner_enabled ?? true)
                <button type="button" data-cookie-settings>Ustawienia cookies</button>
            @endif
        </div>
    </footer>
    @include('partials.cookie-banner')
</body>
</html>
