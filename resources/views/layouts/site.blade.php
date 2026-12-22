<!DOCTYPE html>
@php
    // Żałoba (szarość) dotyczy odwiedzających. Zalogowany administrator widzi witrynę w kolorach, żeby mógł ją edytować
    // i sprawdzać; podgląd menu z panelu też jest kolorowy.
    $mourningOn = $siteSettings->mourningActive()
        && ! $__env->hasSection('menu_preview')
        && ! (auth()->check() && auth()->user()->isAdmin());
@endphp
<html lang="pl"@if ($mourningOn) class="mourning-mode"@endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $siteSettings->site_name)</title>
    @if ($mourningOn)
        {{-- Żałoba narodowa: cała witryna w odcieniach szarości (Ustawienia → Serwis). --}}
        <style>html.mourning-mode { filter: grayscale(1); }</style>
    @endif

    <meta name="description" content="{{ trim($__env->yieldContent('meta_description', $siteSettings->meta_description)) }}">
    <meta name="robots" content="{{ $siteSettings->allow_indexing ? 'index, follow' : 'noindex, nofollow' }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @if ($siteSettings->isModuleEnabled('news'))
        <link rel="alternate" type="application/rss+xml" title="{{ $siteSettings->site_name }} — Aktualności" href="{{ route('feed') }}">
    @endif

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteSettings->site_name }}">
    <meta property="og:title" content="{{ trim($__env->yieldContent('title', $siteSettings->site_name)) }}">
    <meta property="og:description" content="{{ trim($__env->yieldContent('meta_description', $siteSettings->meta_description)) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($ogImage = $__env->yieldContent('og_image', $siteSettings->ogImageUrl()))
        <meta property="og:image" content="{{ $ogImage }}">
    @endif

    {{-- Czcionki Google Fonts: ładowane nieblokująco (preload + onload swap). --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style"
          href="https://fonts.googleapis.com/css2?family=Ubuntu:wght@400;700&family=Montserrat:wght@400;600;700&family=Pacifico&family=Lato:wght@700&display=swap"
          onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet"
              href="https://fonts.googleapis.com/css2?family=Ubuntu:wght@400;700&family=Montserrat:wght@400;600;700&family=Pacifico&family=Lato:wght@700&display=swap">
    </noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @php $brandPalette = $siteSettings->brandPalette($brandColor ?? null); @endphp
    <style>
        /* Podpozycje w każdym menu bocznym (strony działu, drzewo działu, sekcje działania) wcięte o 1,5 rem na poziom —
           w zwykłym CSS, żeby nie zależało od zbudowanych klas. */
        .side-sub { margin-left: 1.5rem; padding-left: 0; }
        :root {
            --color-brand: {{ $brandPalette['color'] }};
            --color-brand-dark: {{ $brandPalette['dark'] }};
            --color-brand-light: {{ $brandPalette['light'] }};
            --color-brand-2: {{ $siteSettings->brandColorN(2) }};
            --color-brand-3: {{ $siteSettings->brandColorN(3) }};
            --color-brand-4: {{ $siteSettings->brandColorN(4) }};
            --color-menu-highlight: {{ $siteSettings->menuHighlightColor() }};
        }
        /* Wyróżnienie pozycji menu (górne i boczne): aktywna i najechana pozycja w kolorze z panelu (Ustawienia → Kolory). */
        .menu-hl { color: var(--color-menu-highlight) !important; }
        .menu-hl-hover:hover { color: var(--color-menu-highlight) !important; }
        li[data-nav-accent] .menu-hl { color: var(--nav-accent-ink, var(--color-menu-highlight)) !important; }
        li[data-nav-accent] > a:hover .menu-hl, li[data-nav-accent] > a[aria-current="page"] .menu-hl, li[data-nav-accent] > button:hover .menu-hl, li[data-nav-accent] > div.border-b-2:hover .menu-hl { color: var(--nav-accent-text) !important; }
    </style>
    @if (($siteSettings->site_template ?? 'default') === 'feer')
        @include('partials.theme-feer')
    @endif

    {{-- Dane strukturalne: organizacja (globalnie) + slot na typ strony (Article/Event).
         Klucz piszemy '@@context': goły @context w {!! !!} to dyrektywa Blade (Laravel 13.20), a @@ daje literalne @. --}}
    <script type="application/ld+json">
        {!! json_encode(array_filter([
            '@@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $siteSettings->site_name,
            'url' => url('/'),
            'logo' => $siteSettings->logoUrl(),
            'email' => $siteSettings->contact_email,
            'sameAs' => array_column($siteSettings->allSocialProfiles(), 'url') ?: null,
        ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    {{-- Mastodon: rel="me" weryfikuje adres strony w profilu, fediverse:creator podpisuje autora w podglądach linków. --}}
    @foreach ($siteSettings->mastodonProfileUrls() as $mastodonUrl)
        <link rel="me" href="{{ $mastodonUrl }}">
    @endforeach
    @if ($fediverseCreator = $siteSettings->fediverseCreator())
        <meta name="fediverse:creator" content="{{ $fediverseCreator }}">
    @endif
    @stack('structured_data')
    @include('partials.analytics')
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <meta name="theme-color" content="{{ $brandPalette['color'] }}">
    <meta name="vapid-public-key" content="{{ config('webpush.vapid.public_key') }}">
    @include('partials.site-icons')
    <style media="print">
        /* Wydruk: sama treść. Bez nagłówka, menu, stopki, paneli bocznych i przycisków; czarny tekst na białym tle; adresy linków w nawiasach. */
        @page { margin: 1.5cm; }
        header, footer, nav, aside, .no-print, .site-header, #page-tree, [x-data*="inlineContentEditor"] > .inline-edit-bar, .proj-nav, .proj-aside, .proj-menu-box, .proj-cta, .skip-link, button, video, iframe { display: none !important; }
        body { background: #fff !important; color: #000 !important; font-size: 12pt; }
        main, .proj-measure { max-width: none !important; }
        main a[href^="http"]:not(.no-url)::after { content: " (" attr(href) ")"; font-size: .85em; font-weight: 400; word-break: break-all; }
        main a { color: #000 !important; text-decoration: underline; }
        h1, h2, h3 { break-after: avoid; } li, blockquote, tr, details { break-inside: avoid; }
        details > *:not(summary) { display: block !important; }
        .proj-note, .proj-frame, .proj-sec, .proj-callout, .cx-frame, .dl-card, .proj-price-card, .proj-metrics li { border: 1px solid #000 !important; background: #fff !important; color: #000 !important; }
    </style>
    <script>
        /* Przed drukiem rozwijamy wszystkie sekcje <details> (akordeony), po druku przywracamy poprzedni stan. */
        (function () {
            var opened = [];
            window.addEventListener('beforeprint', function () { opened = []; document.querySelectorAll('details:not([open])').forEach(function (d) { d.open = true; opened.push(d); }); });
            window.addEventListener('afterprint', function () { opened.forEach(function (d) { d.open = false; }); opened = []; });
        })();
    </script>
</head>
<body @class(['flex min-h-screen flex-col bg-white text-ink antialiased', 'template-vm' => ($siteSettings->site_template ?? 'default') === 'vm', 'template-test2' => ($siteSettings->site_template ?? 'default') === 'test2', 'template-test3' => ($siteSettings->site_template ?? 'default') === 'test3', 'template-elearning' => ($siteSettings->site_template ?? 'default') === 'elearning', 'template-bu2' => ($siteSettings->site_template ?? 'default') === 'bu2'])>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[100] focus:rounded focus:bg-brand focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-white">
        Przejdź do treści
    </a>

    {{-- Instalacja podglądowa (APP_PREVIEW_BAR / APP_WATERMARK w .env): pasek „Wersja podglądowa” i znak wodny. --}}
    @if (filled(config('app.preview_bar')) || filled(config('app.watermark')))
        @include('partials.dev-environment')
    @endif

    {{-- Zalogowana redakcja: pasek panelu (jak w panelu w stylu Metro) na samej górze strony. --}}
    @include('partials.site-admin-bar')

    @if (! empty($preview))
        @include('partials.preview-bar')
    @endif

    @php
        $siteTemplate = $siteSettings->site_template ?? 'default';
        // Podgląd menu w panelu (Menu nawigacji → „Podgląd menu na stronie”): tylko nagłówek albo tylko stopka.
        $menuPreview = trim($__env->yieldContent('menu_preview'));
    @endphp
    @if ($menuPreview === 'footer')
        {{-- Podgląd stopki: bez nagłówka. --}}
    @elseif ($__env->hasSection('minimal_header'))
        {{-- Uproszczony nagłówek (np. BIP): samo logo organizacji, bez górnego menu i paska. --}}
        @include('partials.header-minimal')
    @elseif ($siteTemplate === 'municipality')
        @include('templates.municipality.partials.topbar')
        @include('templates.municipality.partials.header')
    @elseif (in_array($siteTemplate, ['ngo', 'federacja', 'ngo_3']))
        <div x-data="{ open: (function () { try { return localStorage.getItem('a11y-panel-open') === '1' } catch (e) { return false } })() }"
             x-effect="(() => { try { localStorage.setItem('a11y-panel-open', open ? '1' : '0') } catch (e) {} })()">
            @include('templates.ngo.partials.header')
            @include('templates.ngo.partials.topbar')
        </div>
    @elseif ($siteTemplate === 'federation')
        <div x-data="{ a11yOpen: (function () { try { return localStorage.getItem('federation-a11y-open') === '1' } catch (e) { return false } })() }"
             x-effect="(() => { try { localStorage.setItem('federation-a11y-open', a11yOpen ? '1' : '0') } catch (e) {} })()">
            @include('templates.federation.partials.topbar')
            @include('templates.federation.partials.header')
        </div>
    @elseif ($siteTemplate === 'test2')
        @include('templates.test2.partials.header')
    @elseif ($siteTemplate === 'test3')
        @include('templates.test3.partials.header')
    @elseif ($siteTemplate === 'elearning')
        @include('templates.elearning.partials.header')
    @elseif ($siteTemplate === 'podcasts')
        @include('templates.podcasts.partials.header')
    @elseif ($siteTemplate === 'materialy')
        @include('templates.materialy.partials.header')
    @elseif ($siteTemplate === 'bu2')
        @include('templates.bu2.partials.header')
    @elseif ($siteTemplate === 'pietrus')
        @include('templates.pietrus.partials.header')
    @elseif ($siteTemplate === 'bezpieczenstwo')
        @include('templates.bezpieczenstwo.partials.header')
    @elseif ($siteTemplate === 'ready4it')
        @include('templates.ready4it.partials.header')
    @elseif ($siteTemplate === 'wrzos')
        @include('templates.wrzos.partials.topbar')
        @include('templates.wrzos.partials.header')
    @elseif ($siteTemplate === 'vm')
        {{-- Jeden landmark „banner": czarny pasek (KRS, dostępność, kontakt, szukajka) + belka z logo i menu. --}}
        <header class="relative z-30" x-data="siteMobileNav()" @keydown.escape="closeMenu()">
            @include('templates.vm.partials.topbar')
            @include('templates.vm.partials.header')
        </header>
    @else
        {{-- Jeden landmark „banner": pasek górny (ułatwienia, szukajka, BIP, social) + belka z logo i menu. --}}
        <header class="site-header relative z-30">
            {{-- „Instytucjonalny" ma dostępność, szukajkę i BIP w rzędzie menu — bez osobnego paska górnego. --}}
            @if ($siteSettings->headerLayoutValue() !== 'institutional')
                @include($siteSettings->headerLayoutValue() === 'office_bar' ? 'partials.topbar-info' : 'partials.topbar')
            @endif
            @include('partials.header')
        </header>
    @endif

    @if ($menuPreview)
        {{-- Wolne miejsce pod nagłówkiem, żeby rozwijane panele menu mieściły się w ramce podglądu. --}}
        @if ($menuPreview === 'footer')
            @include('partials.footer')
        @else
            <main id="main-content" style="min-height:26rem"></main>
        @endif
    @else
    <main id="main-content" class="flex-1">
        {{-- Strefa banerów „Nagłówek (pod nawigacją)” (moduł Banery) — pusta strefa nic nie renderuje. --}}
        <x-banner-zone name="header" class="mx-auto max-w-6xl px-4 py-4" />

        @hasSection('breadcrumbs')
            @yield('breadcrumbs')
            {{-- Strefa „Pod okruszkami” (moduł Banery) — tylko na stronach z okruszkami. --}}
            <x-banner-zone name="breadcrumbs" class="mx-auto max-w-6xl px-4 py-4" />
        @endif

        @include('partials.feer-bands-sitewide', ['where' => 'site_top'])

        @include('partials.site-notice')

        @yield('content')


        @include('partials.feer-bands-sitewide', ['where' => 'site_bottom'])
    </main>

    {{-- Metryczka („Pokaż metkę”) zawsze przy stopce: w szablonie FEER w ciemnej stopce, w pozostałych tuż nad nią. --}}
    @php
        $metkaFor = $metkaPage ?? ($page ?? (isset($project) && $project instanceof \App\Models\Project && request()->routeIs('projects.show') ? $project : null));
        $footerMetka = (($metkaFor instanceof \App\Models\Page || $metkaFor instanceof \App\Models\Project) && $metkaFor->exists && $metkaFor->showsMetka()) ? $metkaFor : null;
    @endphp
    @if ($footerMetka && ($siteSettings->site_template ?? 'default') !== 'feer')
        <div class="page-metka-bar border-t border-gray-200 bg-gray-50">@include('partials.page-metka', ['page' => $footerMetka])</div>
    @endif

    @include('partials.footer')

    @include('partials.lightbox')
    @include('partials.cookie-banner')

    {{-- Baner zgody na powiadomienia push (ukryty domyślnie, pokazywany przez JS). --}}
    <div id="push-prompt"
         class="fixed bottom-4 left-4 right-4 z-50 mx-auto flex max-w-sm items-start gap-3 rounded-xl bg-white p-4 shadow-lg ring-1 ring-gray-200 hidden"
         role="region"
         aria-live="polite"
         aria-label="Powiadomienia push">
        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-brand-light text-brand" aria-hidden="true">
            <i class="fa-solid fa-bell"></i>
        </span>
        <div class="min-w-0 flex-1">
            <p class="mb-3 text-sm font-medium text-gray-800">
                Chcesz dostawać powiadomienia o szkoleniach i aktualnościach {{ $siteSettings->siteNameGenitive() }}?
            </p>
            <div class="flex gap-2">
                <button id="push-subscribe-btn"
                        class="rounded-lg bg-brand px-4 py-1.5 text-sm font-bold text-white hover:bg-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                    Włącz
                </button>
                <button onclick="document.getElementById('push-prompt').remove();localStorage.setItem('push-dismissed','1')"
                        class="rounded-lg px-4 py-1.5 text-sm text-gray-500 hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                    Nie teraz
                </button>
            </div>
        </div>
    </div>
    <script>
        if ('serviceWorker' in navigator && 'PushManager' in window
            && !localStorage.getItem('push-subscribed')
            && !localStorage.getItem('push-dismissed')) {
            document.getElementById('push-prompt')?.classList.remove('hidden');
        }
    </script>
    @endif
    <script>
        (function () {
            function checkAdminReload() {
                try {
                    var d = JSON.parse(localStorage.getItem('feer_reload') || 'null');
                    if (d && d.url === window.location.href && (Date.now() - d.at) < 600000) {
                        localStorage.removeItem('feer_reload');
                        window.location.reload();
                    }
                } catch (e) {}
            }
            document.addEventListener('visibilitychange', function () { if (!document.hidden) checkAdminReload(); });
            window.addEventListener('focus', checkAdminReload);
        })();
    </script>
    @include('partials.chatwoot')
</body>
</html>
