{{-- Motyw szablonu „FEER" wg Brand booka FEER 2024: Montserrat w całym serwisie, tekst #1D1D1A,
     płaskie powierzchnie (bez gradientów i cieni), ostre, niewielkie zaokrąglenia oraz paleta brandbooka
     (#1E6DFF, #1D1D1A, #CBD5E7, partnerstwa NGO: #EA8F00) nadpisująca kolory z Ustawień → Kolory.
     Dotyczy wszystkich widoków tego szablonu, także listy i strony projektu. --}}
@php
    // Paleta motywu FEER: domyślnie Brand book 2024, ale można ją zmienić w Ustawienia → Kolory (kolory marki 1–4).
    $feerPal = [
        'brand' => \App\Support\Color::isValid($siteSettings->brand_color) ? strtolower($siteSettings->brand_color) : '#1e6dff',
        'b2' => \App\Support\Color::isValid($siteSettings->brand_color_2) ? strtolower($siteSettings->brand_color_2) : '#ea8f00',
        'b3' => \App\Support\Color::isValid($siteSettings->brand_color_3) ? strtolower($siteSettings->brand_color_3) : '#1d1d1a',
        'b4' => \App\Support\Color::isValid($siteSettings->brand_color_4) ? strtolower($siteSettings->brand_color_4) : '#cbd5e7',
    ];
    $feerLight = $feerPal['brand'] === '#1e6dff' ? '#e8f0ff' : $siteSettings->brandPalette()['light'];
@endphp
<style>
    :root {
        /* Paleta motywu FEER (domyślnie Brand book 2024; zmieniana w Ustawienia → Kolory). */
        --color-brand: {{ $feerPal['brand'] }};
        --color-brand-dark: {{ \App\Support\ThemePalette::textColor($feerPal['brand'], $feerLight) }}; /* tekst i linki w kolorze marki: ≥ 4,5:1 na bieli i jasnym tle */
        --color-brand-light: {{ $feerLight }};
        --color-brand-2: {{ $feerPal['b2'] }};   /* działania w partnerstwie z NGO */
        --color-brand-3: {{ $feerPal['b3'] }};
        --color-brand-4: {{ $feerPal['b4'] }};
        --font-sans: 'Montserrat', ui-sans-serif, system-ui, sans-serif;
        --color-ink: {{ $feerPal['b3'] }};
    }
    body { font-family: var(--font-sans); color: var(--color-ink); }
    h1, h2, h3, h4, h5, h6 { font-weight: 700; }
    /* Płasko: bez gradientów (przesłony zdjęć zostają jako jednolite przyciemnienie) i bez cieni. */
    [class*="bg-gradient-to"] { background-image: none !important; background-color: rgb(0 0 0 / .62); }
    /* Tailwind 4: gradienty to klasy bg-linear-to-* — też wyłączone (przesłony zdjęć zostają jednolitym przyciemnieniem). */
    [class*="bg-linear-to"] { background-image: none !important; }
    [class*="bg-linear-to"][class*="from-black"] { background-color: rgb(0 0 0 / .62); }
    .shadow, .shadow-sm, .shadow-md, .shadow-lg, .shadow-xl, .shadow-2xl { box-shadow: none !important; }
    /* Mniej kółek i dużych zaokrągleń: karty i przyciski-linki. */
    .rounded-xl, .rounded-2xl, .rounded-3xl { border-radius: .5rem !important; }
    a.rounded-full { border-radius: .375rem !important; }

    /* Mikro-interakcje: miękkie uniesienie karty o 3 px, płynna zmiana tła i bardzo lekki cień przy najechaniu lub fokusie
       wewnątrz karty — informacja zwrotna, że element jest klikalny, bez uciążliwych animacji. */
    .feer-card { transition: transform .2s ease, background-color .2s ease, box-shadow .2s ease; will-change: transform; }
    .feer-card:hover, .feer-card:focus-within { transform: translateY(-3px); box-shadow: 0 10px 22px -14px rgb(0 0 0 / .28); }
    @media (prefers-reduced-motion: reduce) {
        .feer-card { transition: background-color .2s ease; will-change: auto; }
        .feer-card:hover, .feer-card:focus-within { transform: none; box-shadow: none; }
    }

    /* Ciepło zamiast surowości: krótki pasek w kolorze marki pod nagłówkami sekcji i delikatny niebieski odcień tła
       (#E8F0FF — ink na nim ma ≥ 14:1, muted ≥ 6:1) w wybranych sekcjach. */
    #ngo-news-heading::after, #ngo-projects-heading::after, #feer-shortcuts-heading::after, #mix-trainings-heading::after,
    #impact-heading::after, #methods-heading::after, #benefits-heading::after, #stats-heading::after, #photos-heading::after,
    #partners-heading::after, #latest-news-heading::after, #dane-heading::after {
        content: ""; display: block; width: 3rem; height: 4px; margin-top: .65rem; background: var(--color-brand); border-radius: 2px;
    }
    section[aria-labelledby="mix-trainings-heading"] { background-color: var(--color-brand-light); }
    .about-feer #sekcja-stats { background-color: transparent; } /* „W liczbach”: kolorowe kafle na białym tle strony */
    section[aria-labelledby="stats-heading"], section[aria-labelledby="methods-heading"] { background-color: var(--color-brand-light); }

    /* Delikatne efekty tła po bokach (tylko ≥ 1600 px, gdy są wolne marginesy — nie zachodzą na treść): płaskie, bez poświaty i gradientów — dwa cienkie, lekko obrócone kwadraty (niebieski i grafitowy)
       i pomarańczowy znaczek przy lewej krawędzi oraz siatka kropek przy prawej, z bardzo wolnym unoszeniem (tylko bez „ogranicz ruch").
       Czysto dekoracyjne — leżą za treścią (z-index -1), nie przechwytują kliknięć, nie zmieniają kontrastu tekstu;
       wyłączone w trybie wymuszonych kolorów i przy wydruku. */
    @media (min-width: 1600px) {
        body::before {
            content: ""; position: fixed; inset: 0; z-index: -1; pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='520' height='520' viewBox='0 0 520 520' fill='none'%3E%3Crect x='60' y='140' width='150' height='150' stroke='%23{{ ltrim($feerPal['brand'], '#') }}' stroke-opacity='.10' stroke-width='2' transform='rotate%2818 135 215%29'/%3E%3Crect x='110' y='210' width='90' height='90' stroke='%23{{ ltrim($feerPal['b3'], '#') }}' stroke-opacity='.07' stroke-width='2' transform='rotate%28-12 155 255%29'/%3E%3Crect x='230' y='90' width='14' height='14' fill='%23{{ ltrim($feerPal['b2'], '#') }}' fill-opacity='.40' transform='rotate%2818 237 97%29'/%3E%3C/svg%3E"), url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220'%3E%3Cdefs%3E%3Cpattern id='d' width='22' height='22' patternUnits='userSpaceOnUse'%3E%3Ccircle cx='3' cy='3' r='2' fill='%23{{ ltrim($feerPal['brand'], '#') }}' fill-opacity='.16'/%3E%3C/pattern%3E%3C/defs%3E%3Crect width='220' height='220' fill='url%28%23d%29'/%3E%3C/svg%3E");
            background-repeat: no-repeat, no-repeat;
            background-position: -200px 18%, calc(100% + 20px) 70%;
        }
    }
    @media (min-width: 1600px) and (prefers-reduced-motion: no-preference) {
        @keyframes feer-bg-drift {
            from { background-position: -200px 18%, calc(100% + 20px) 70%; }
            to   { background-position: -200px 22%, calc(100% + 20px) 66%; }
        }
        body::before { animation: feer-bg-drift 18s ease-in-out infinite alternate; }
    }
    @media (forced-colors: active), print { body::before { display: none; } }

    /* Poziome rzędy przycisków-kategorii (na telefonie przewijane palcem): bez widocznego paska przewijania. */
    .feer-pills-row { scrollbar-width: none; -ms-overflow-style: none; }
    .feer-pills-row::-webkit-scrollbar { display: none; }

    /* Kolory linków: tylko niebieski i czarny (brandbook). Linki w treści — niebieskie z podkreśleniem, po najechaniu czarne;
       pozycje menu — czarne, po najechaniu/aktywne niebieskie (#1E6DFF na bieli 4,48:1, var(--color-brand-3) 16,9:1). */
    .prose a:not([class*="bg-"]):not(.cta-button) { color: var(--color-brand); text-decoration: underline; text-underline-offset: .2em; }
    .prose a:not([class*="bg-"]):not(.cta-button):hover { color: var(--color-brand-3); }
    /* Małe niebieskie linki akcji („Wszystkie działania →", „Zobacz …") mają podkreślenie — informacja nie opiera się tylko na kolorze
       (niebieski #1E6DFF na jasnoszarym tle ma 4,29:1), a po najechaniu stają się czarne. */
    main a.text-brand-dark:not([class*="bg-"]):not(.no-underline), main a.text-brand:not([class*="bg-"]):not(.no-underline) { text-decoration: underline; text-underline-offset: .2em; text-decoration-thickness: 1px; }
    main a.text-brand-dark:not([class*="bg-"]):hover, main a.text-brand:not([class*="bg-"]):hover { color: var(--color-brand-3); }
    nav .nav-pills > li:not([data-nav-accent]) > a:hover, nav .nav-pills > li:not([data-nav-accent]) > button:hover,
    nav .nav-pills li > ul[role="list"] a:hover { color: var(--color-brand); }

    /* Tytuły stron (H1 „hero”): spokojniejsze, bez wielkiego szarego pasa — rozmiar jak nagłówki sekcji, niebieski akcent pod spodem,
       białe tło i mniejsze odstępy. Jedna reguła dla wszystkich podstron FEER (okruszki płynnie przechodzą w tytuł). */
    h1[class*="text-5xl"][class*="text-ink"] { font-size: 1.875rem; line-height: 1.2; font-weight: 700; letter-spacing: 0; }
    h1[class*="text-5xl"][class*="text-ink"]::after { content: ""; display: block; width: 3.5rem; height: 4px; margin-top: .75rem; background: var(--color-brand); }
    :is(section, header).bg-gray-50:has(h1[class*="text-5xl"][class*="text-ink"]), :is(section, header).bg-white:has(h1[class*="text-5xl"][class*="text-ink"]) { background-color: transparent; border-bottom-width: 0; }
    div:has(> h1[class*="text-5xl"][class*="text-ink"]), div:has(> div > h1[class*="text-5xl"][class*="text-ink"]) { padding-top: 2rem; padding-bottom: 1.5rem; }

    /* Tryb „Czarno-żółty" z paska dostępności: reguły FEER (kolorowe tła pigułek, kafli, przycisków, pasek górny z !important) nie mogą
       zostawiać żółtego tekstu na jasnym lub niebieskim tle. Wszystko dostaje czarne tło, żółty tekst i żółte obramowania. */
    html.contrast-bw body :is(span, a, i, summary, details, time, small, figure, figcaption, dd, dt, blockquote, table, thead, tbody, tr, td, th):not(img) { background-color: #000 !important; background-image: none !important; color: #ff0 !important; border-color: #ff0 !important; box-shadow: none !important; }
    html.contrast-bw body .site-topbar-feer a, html.contrast-bw body .site-topbar-feer > div:first-child > button, html.contrast-bw body .site-topbar-feer > div:first-child > button[aria-expanded="true"],
    html.contrast-bw body .site-topbar-feer > div:first-child > button:hover, html.contrast-bw body .site-topbar-feer .topbar-pill, html.contrast-bw body .site-topbar-feer .site-search-panel button { background: #000 !important; color: #ff0 !important; border-color: #ff0 !important; }
    html.contrast-bw body .site-topbar-feer form[role="search"] { border-color: #ff0; }
    html.contrast-bw body .feer-card, html.contrast-bw body a.feer-card { border: 2px solid #ff0 !important; }
    html.contrast-bw body a[class*="bg-"], html.contrast-bw body button[class*="bg-"] { border: 2px solid #ff0 !important; }
    html.contrast-bw body ::placeholder { color: #ff0 !important; opacity: .85; }
    html.contrast-bw body h1::after, html.contrast-bw body h2::after { background: #ff0 !important; }
    html.contrast-bw body body::before, html.contrast-bw body::before { display: none !important; }

    /* Delikatne animacje (≤ 0,5 s, bez przesuwania układu): płynne pojawienie się treści, wydłużanie niebieskiego akcentu
       pod tytułem, lekkie uniesienie przycisków i płynna zmiana koloru linków menu. Wyłączone przy „ogranicz ruch". */
    @media (prefers-reduced-motion: no-preference) {
        @keyframes feer-fade-in { from { opacity: 0; } to { opacity: 1; } }
        @keyframes feer-bar-grow { from { width: 0; } to { width: 3.5rem; } }
        main { animation: feer-fade-in .4s ease-out both; }
        nav[aria-label="Ścieżka nawigacyjna"] { animation: feer-fade-in .5s ease-out both; }
        h1[class*="text-5xl"][class*="text-ink"]::after { animation: feer-bar-grow .6s .15s ease-out both; }
        .site-header nav a, .site-header nav button { transition: color .2s ease, background-color .2s ease; }
        a.bg-brand, a.bg-ink, button.bg-brand { transition: transform .2s ease, background-color .2s ease; }
        a.bg-brand:hover, a.bg-ink:hover, button.bg-brand:hover { transform: translateY(-1px); }
        a.bg-brand:active, a.bg-ink:active, button.bg-brand:active { transform: none; }
    }

    /* Większe odstępy między pozycjami menu (układ z podkreśleniem) i pigułkami. */
    /* Pozycje menu nie łamią się na dwie linijki (np. „O ORGANIZACJI"); gdy jest ich dużo, cały rząd zawija się czysto. */
    @media (min-width: 1024px) {
        .site-header nav ul.flex { flex-wrap: wrap; row-gap: .125rem; }
        .site-header nav > ul > li > a, .site-header nav > ul > li > button, .site-header nav > ul > li > div > a, .site-header nav > ul > li > div > button,
        .site-header nav > div > ul > li > a, .site-header nav > div > ul > li > button, .site-header nav > div > ul > li > div > a, .site-header nav > div > ul > li > div > button { white-space: nowrap; }
        /* Rozwijane podmenu i mega menu: zwykłe zawijanie tekstu, żeby długie nazwy nie nachodziły na sąsiednie kolumny. */
        .site-header .nav-mega-panel a, .site-header nav li > ul[role="list"] a, .site-header nav li > ul[role="list"] button { white-space: normal; overflow-wrap: anywhere; }
    }
    @media (min-width: 1024px) and (max-width: 1279px) {
        .site-header nav > ul.flex:not(.nav-pills):not(.nav-icons),
        .site-header nav > div > ul.flex:not(.nav-pills):not(.nav-icons) { gap: 1.25rem; }
    }
    @media (min-width: 1280px) {
        .site-header nav > ul.flex:not(.nav-pills):not(.nav-icons),
        .site-header nav > div > ul.flex:not(.nav-pills):not(.nav-icons) { gap: 1.75rem; }
    }
    @media (min-width: 1024px) {
        .site-header nav > ul.nav-pills, .site-header nav > div > ul.nav-pills { gap: .5rem; }
    }

    /* Menu główne i podmenu: większe pozycje (czytelność i cele dotyku ≥ 44 px). */
    nav .nav-pills > li > a, nav .nav-pills > li > button, nav .nav-pills > li > div.border-b-2 { font-size: 1.3125rem; padding: .7rem 1.35rem; }
    nav .nav-pills > li > div.border-b-2 > a, nav .nav-pills > li > div.border-b-2 > button { font-size: 1.3125rem; }
    nav .nav-pills li > ul[role="list"] { min-width: 19rem; padding-top: .5rem; padding-bottom: .5rem; }
    nav .nav-pills li > ul[role="list"] a, nav .nav-pills li > ul[role="list"] button { font-size: 1.25rem; line-height: 1.35; padding: .8rem 1.35rem; min-height: 3rem; display: flex; align-items: center; }
    .nav-mega-panel a { font-size: 1.125rem; line-height: 1.35; }
    /* Menu w układzie z podkreśleniem (classic): pozycje główne o 3 px większe (18 → 21 px). */
    .site-header nav > ul:not(.nav-pills) > li > a, .site-header nav > ul:not(.nav-pills) > li > button,
    .site-header nav > ul:not(.nav-pills) > li > div > a, .site-header nav > ul:not(.nav-pills) > li > div > button,
    .site-header nav > div > ul:not(.nav-pills) > li > a, .site-header nav > div > ul:not(.nav-pills) > li > button,
    .site-header nav > div > ul:not(.nav-pills) > li > div > a, .site-header nav > div > ul:not(.nav-pills) > li > div > button { font-size: clamp(1.0625rem, 1.3vw, 1.3125rem); }

    /* Menu w dwóch rzędach: aktywna i najechana pozycja z podkreśleniem 3 px w kolorze marki (#1E6DFF na bieli 4,48:1 — element graficzny ≥ 3:1). */
    /* Menu kompaktowe (wariant FEER IS): mniejsza czcionka i odstępy, żeby cała lista mieściła się w jednym rzędzie. Wyższa specyficzność niż reguły wyżej. */
    .site-header nav > ul.nav-compact:not(.nav-pills) > li > a, .site-header nav > ul.nav-compact:not(.nav-pills) > li > button,
    .site-header nav > ul.nav-compact:not(.nav-pills) > li > div > a, .site-header nav > ul.nav-compact:not(.nav-pills) > li > div > button,
    .site-header nav > div > ul.nav-compact:not(.nav-pills) > li > a, .site-header nav > div > ul.nav-compact:not(.nav-pills) > li > button,
    .site-header nav > div > ul.nav-compact:not(.nav-pills) > li > div > a, .site-header nav > div > ul.nav-compact:not(.nav-pills) > li > div > button { font-size: .9375rem; }
    .site-header nav > ul.flex.nav-compact:not(.nav-pills):not(.nav-icons), .site-header nav > div > ul.flex.nav-compact:not(.nav-pills):not(.nav-icons) { gap: 1rem; }
    .nav-compact .nav-mega-panel a { font-size: 1rem; }
    .feer-nav > div > ul > li > a, .feer-nav > div > ul > li > button, .feer-nav > div > ul > li > div.border-b-2 { border-bottom-width: 3px; }
    .feer-nav > div > ul > li > a:hover, .feer-nav > div > ul > li > button:hover, .feer-nav > div > ul > li > div.border-b-2:hover,
    .feer-nav > div > ul > li > a[aria-current="page"], .feer-nav > div > ul > li > a.border-brand, .feer-nav > div > ul > li > button.border-brand,
    .feer-nav > div > ul > li > div.border-b-2.border-brand { border-bottom-color: var(--color-brand) !important; }

    /* Menu główne FEER — hybryda (2026-11-26): ze starej wersji większe pozycje, wersaliki i cienka linia nad i pod menu;
       z nowej płaskie podmenu z paskiem marki. Do podkreślenia 3 px dochodzi jasne tło marki przy najechaniu, fokusie
       i na bieżącej pozycji (tekst brand-dark na brand-light ≥ 4,5:1). */
    .site-header .feer-nav { border-top-color: #e5e7eb !important; border-bottom-color: #e5e7eb !important; }
    .site-header nav.feer-nav > div > ul:not(.nav-pills):not(.nav-compact) > li > a, .site-header nav.feer-nav > div > ul:not(.nav-pills):not(.nav-compact) > li > button,
    .site-header nav.feer-nav > div > ul:not(.nav-pills):not(.nav-compact) > li > div > a, .site-header nav.feer-nav > div > ul:not(.nav-pills):not(.nav-compact) > li > div > button { font-size: clamp(1.0625rem, 1.25vw, 1.25rem); }
    .site-header nav.feer-nav > div > ul.flex:not(.nav-compact) { column-gap: .5rem !important; }
    .feer-nav > div > ul > li > a, .feer-nav > div > ul > li > div.border-b-2 { padding-left: .625rem; padding-right: .625rem; border-radius: .375rem .375rem 0 0; transition: background-color .15s ease, color .15s ease; }
    .feer-nav > div > ul > li > a:hover, .feer-nav > div > ul > li > div.border-b-2:hover, .feer-nav > div > ul > li > div.border-b-2:focus-within,
    .feer-nav > div > ul > li > a:focus-visible, .feer-nav > div > ul > li > a[aria-current="page"], .feer-nav > div > ul > li > a.border-brand,
    .feer-nav > div > ul > li > div.border-b-2.border-brand { background: var(--color-brand-light); color: var(--color-brand-dark) !important; }
    .feer-nav > div > ul > li > div.border-b-2 a:hover { text-decoration: none; }
    /* Wysoki kontrast: żółty tekst na czarnym także przy najechaniu i na bieżącej pozycji (menu, podmenu, mega menu). */
    html.contrast-bw body .feer-nav > div > ul > li > :is(a, div.border-b-2),
    html.contrast-bw body .feer-nav > div > ul > li > :is(a, div.border-b-2):is(:hover, :focus-visible, :focus-within, [aria-current="page"], .border-brand),
    html.contrast-bw body .feer-nav li > ul[role="list"] a:is(:hover, :focus-visible),
    html.contrast-bw body .feer-nav .nav-mega-panel :is(a, a:hover, a:focus-visible) { background: #000 !important; color: #ff0 !important; }
    .feer-nav li > ul[role="list"] { box-shadow: 0 0 #0000 !important; border-radius: .5rem; border-color: #e5e7eb; }
    .feer-nav li > ul[role="list"] a:hover, .feer-nav li > ul[role="list"] a:focus-visible { background: var(--color-brand-light) !important; color: var(--color-brand-dark) !important; }
    .feer-nav .nav-mega-panel { box-shadow: 0 0 #0000 !important; border-bottom: 1px solid #e5e7eb; }
    /* Menu i mega menu w stylu FEER (2026-11-26, brand book: płasko, kontrastowo, niebieski #1E6DFF jako akcent):
       otwarte podmenu i mega menu mają u góry pasek 3 px w kolorze marki; nagłówki kategorii — małe kapitaliki
       z niebieską linią; linki czytelniejsze (14 px zamiast 12 px), po najechaniu niebieskie tło marki
       z ciemnoniebieskim tekstem (brand-dark na brand-light ≥ 4,5:1) i strzałką. */
    .feer-nav li > ul[role="list"] { border-width: 0 !important; border-top: 3px solid var(--color-brand) !important; border-radius: 0 0 .5rem .5rem !important;
        background: #fff; outline: 1px solid #e5e7eb; outline-offset: -1px; padding-top: .375rem; padding-bottom: .375rem; }
    .feer-nav li > ul[role="list"] a { font-weight: 600 !important; border-left: 3px solid transparent; }
    .feer-nav li > ul[role="list"] a:hover, .feer-nav li > ul[role="list"] a:focus-visible { border-left-color: var(--color-brand); }
    .feer-nav .nav-mega-panel { border-top: 3px solid var(--color-brand) !important; background: #fff; }
    .feer-nav .nav-mega-panel .mega-cat-h { font-size: .8125rem !important; text-transform: uppercase; letter-spacing: .06em; color: #1d1d1a;
        border-bottom: 2px solid var(--color-brand) !important; border-radius: 0 !important; padding-left: 0 !important; padding-right: 0 !important; }
    .feer-nav .nav-mega-panel .mega-cat-h:hover { color: var(--color-brand-dark); }
    .feer-nav .nav-mega-panel .mega-cat-h + ul a { font-size: .875rem !important; line-height: 1.35; font-weight: 500; display: flex !important; align-items: flex-start; gap: .5rem; }
    .feer-nav .nav-mega-panel .mega-cat-h + ul a::before { content: ""; flex: none; width: .375rem; height: .375rem; margin-top: .45em; border-radius: 9999px; background: #9ca3af; }
    .feer-nav .nav-mega-panel .mega-cat-h + ul a:hover { background: var(--color-brand-light) !important; color: var(--color-brand-dark) !important; }
    .feer-nav .nav-mega-panel .mega-cat-h + ul a:hover::before { background: var(--color-brand); }
    .feer-nav .nav-mega-panel .mega-btns { border-top: 0; }
    .feer-nav .nav-mega-panel .mega-btns a { border-radius: .5rem !important; }
    html.contrast-bw body .feer-nav .nav-mega-panel .mega-cat-h + ul a::before { background: #ff0; }

    /* Przycisk obok ikon social: ta sama wysokość co kafelki ikon. */
    .feer-social + a { min-height: 2.5rem !important; }

    /* Ikony social w nagłówku: podpis pod ikoną po najechaniu i przy fokusie z klawiatury (biały tekst na #1D1D1A, 16,9:1). */
    .feer-social-tip { position: absolute; top: calc(100% + .375rem); left: 50%; transform: translateX(-50%); z-index: 40; white-space: nowrap;
        border-radius: .375rem; background: #1d1d1a; color: #fff; padding: .25rem .5rem; font-size: .75rem; font-weight: 700; line-height: 1.2; pointer-events: none; opacity: 0; visibility: hidden; }
    .feer-social a:hover .feer-social-tip, .feer-social a:focus-visible .feer-social-tip { opacity: 1; visibility: visible; }
    /* 2026-12-17: ikony social jako jedna zwarta grupa (do pięciu ikon): szara pigułka #F3F4F6, w niej okrągłe przyciski
       bez tła (#1D1D1A na #F3F4F6 ≈ 15,4:1); najechanie i fokus wypełniają koło kolorem marki z białą ikoną. */
    .feer-social { gap: .125rem !important; padding: .25rem; border-radius: 9999px; background: #f3f4f6; }
    .feer-social a { width: 2.375rem !important; height: 2.375rem !important; border-radius: 9999px !important; background: transparent !important; font-size: 1.0625rem !important; color: #1d1d1a !important; }
    .feer-social a:hover, .feer-social a:focus-visible { background: var(--color-brand-dark) !important; color: #fff !important; }
    .feer-social + a { margin-left: .5rem; border-radius: .5rem !important; }
    /* Stopka: ta sama pigułka na ciemnym pasie (#34342F), ikony białe (≈ 13:1); po najechaniu białe koło z ciemną ikoną. */
    .feer-foot-social { gap: .125rem !important; padding: .25rem; border-radius: 1.375rem; background: #34342f; }
    .feer-foot-social a { border: 0 !important; border-radius: 9999px !important; }
    html.contrast-bw body .feer-social a, html.contrast-bw body .feer-foot-social a { background: #000 !important; color: #ff0 !important; }
    html.contrast-bw body .feer-social, html.contrast-bw body .feer-foot-social { background: #000; }

    /* Pasek górny (dostępność, konto, wyszukiwarka, BIP, social): jeden smukły, ciemny rząd — biały tekst na #1D1D1A (16,9:1). */
    .site-topbar-feer > div:first-child { padding-top: .125rem; padding-bottom: .125rem; }
    .site-topbar-feer > div:first-child a,
    .site-topbar-feer > div:first-child > button,
    .site-topbar-feer .topbar-pill { color: #fff !important; }
    /* Odświeżenie 2026-11-26: płaskie przyciski bez białej ramki — ciemnoszare wypełnienie (#33332F, biały tekst ≈ 12,8:1). */
    .site-topbar-feer > div:first-child > button,
    .site-topbar-feer .topbar-pill { border-color: transparent !important; background: #33332f !important; border-radius: .5rem !important; }
    .site-topbar-feer > div:first-child > button:hover,
    .site-topbar-feer > div:first-child > button[aria-expanded="true"],
    .site-topbar-feer .topbar-pill:hover,
    .site-topbar-feer .topbar-pill[aria-expanded="true"] { background: #fff !important; color: var(--color-brand-3) !important; }
    /* Rozwinięta wyszukiwarka pod ciemnym paskiem: białe pole i biały przycisk z ciemnym tekstem (16,9:1), obrys fokusu biały. */
    .site-topbar-feer .site-search-panel input { border-color: #fff; }
    .site-topbar-feer .site-search-panel button[type="submit"] { background: #fff; color: #1d1d1a; }
    .site-topbar-feer .site-search-panel button[type="submit"]:hover { background: var(--color-brand-light); }
    .site-topbar-feer .site-search-panel :is(input, button):focus-visible { --tw-ring-color: #fff; --tw-ring-offset-color: #1d1d1a; }
    .site-topbar-feer > div:first-child a:hover { text-decoration: underline; }
    .site-topbar-feer form[role="search"] { border-color: #fff; }
    /* Układ paska (2026-11-26): po lewej Dostępność, a „Wesprzyj”, numer konta i wyszukiwarka razem po prawej. */
    @media (min-width: 768px) {
        .site-topbar-feer .feer-top-support { margin-left: auto; }
        .site-topbar-feer .feer-top-support ~ .topbar-right { margin-left: 0; }
    }

    /* O organizacji FEER: bez ramek i cieni — karty (statystyki, wartości, zespół, dokumenty) mają jasnoszare tło,
       ikony i znaczniki są kwadratami o małym zaokrągleniu, bez „unoszenia" po najechaniu. */
    .about-feer [class*="ring-"] { --tw-ring-shadow: 0 0 #0000 !important; box-shadow: none !important; }
    .about-feer [class*="border-gray"] { border-color: transparent !important; }
    .about-feer [class*="rounded"][class*="bg-white"] { background-color: #f3f4f6; }
    .about-feer [class*="hover:-translate-y"]:hover { transform: none !important; }
    .about-feer .rounded-full { border-radius: .5rem; }

    /* Wsparcie i darowizna FEER (.feer-flat): bez ramek i cieni; bloki treści jasnoszare, pola formularzy zachowują ramki,
       pigułki i plakietki to małe zaokrąglenia, bez „unoszenia"; nagłówki w Montserrat (nie font „vm-display"). */
    .feer-flat :is(section, div, article, form, li, aside, details, ul, header)[class*="ring-"] { box-shadow: none !important; }
    .feer-flat :is(section, div, article, form, li, aside, details, ul, header)[class*="border-gray"] { border-color: transparent !important; }
    .feer-flat :is(section, div, article, form, aside)[class*="rounded"][class*="bg-white"] { background-color: #f3f4f6; }
    .feer-flat [class*="shadow"] { box-shadow: none !important; }
    .feer-flat [class*="hover:-translate-y"]:hover { transform: none !important; }
    .feer-flat .rounded-full:not(.h-4):not([role="progressbar"] *) { border-radius: .5rem; }
    .feer-flat .rounded-2xl, .feer-flat .rounded-xl { border-radius: .5rem !important; }
    .feer-flat .vm-display, .feer-flat .vm-section-title { font-family: inherit; font-weight: 800; }
    .feer-flat .-mt-8 { margin-top: 0; }

    /* Kontakt FEER: bez ramek — bloki sekcji (rachunki, spotkania, przesyłki) tracą obramowanie, zyskują jasnoszare tło. */
    .contact-feer [class*="border-gray"], .contact-feer [class*="border-2"] { border-color: transparent !important; }
    .contact-feer [class*="rounded"][class*="border"]:not(input):not(textarea):not(select):not(button) { background-color: #f9fafb; }
    .contact-feer input, .contact-feer textarea, .contact-feer select { border-color: #6b7280 !important; background-color: #fff; }

    /* Strona główna: jedna szerokość treści (lewa krawędź wspólna dla wszystkich sekcji), jednolite odstępy
       pionowe i naprzemienne tła — bez dwóch szarych sekcji obok siebie i bez kresek między modułami. */
    .max-w-\[1400px\] { max-width: 72rem; }
    section.py-14 { padding-top: 3rem; padding-bottom: 3rem; }
    section[aria-labelledby="ngo-projects-heading"] { background-color: #fff; }

    /* Delikatne ładnie-na-żądanie: obrazki ładowane z opóźnieniem pojawiają się płynnie (po załadowaniu), a karty poniżej
       pierwszego ekranu lekko wsuwają się przy przewijaniu. Klasy dodaje skrypt poniżej tylko tam, gdzie to potrzebne —
       bez JS albo przy „ogranicz ruch" wszystko jest widoczne od razu. */
    @media (prefers-reduced-motion: no-preference) {
        img.feer-img-pending { opacity: 0; }
        img.feer-img-ready { opacity: 1; transition: opacity .45s ease; }
        .feer-reveal { opacity: 0; transform: translateY(10px); }
        .feer-reveal.is-in { opacity: 1; transform: none; transition: opacity .5s ease, transform .5s ease; }
    }

    /* „Ramka partnera” w wyglądzie FEER: zamiast pełnego pomarańczu z dużym znakiem w tle — płaska, jasna ramka (#FFF4E0)
       z paskiem #EA8F00 po lewej (kolor partnerstw NGO z brandbooka) i małym kaflem z ikoną informacji.
       Kontrast: tekst #1D1D1A 15,5:1, etykieta #7A4100 7,5:1, linki #1752BF 6,4:1, ikona na #EA8F00 6,8:1.
       Ta sama klasa w treści, blokach i wstawkach — zmiana wyglądu bez zmiany HTML i bez builda CSS. */
    html .partner-event-box, html .prose .partner-event-box {
        position: relative; margin: 1.5rem 0; padding: 1.25rem 1.5rem 1.25rem 5rem;
        background: #fff4e0; color: #1d1d1a; border-left: 6px solid #ea8f00; border-radius: .5rem;
    }
    html .partner-event-box::before {
        content: ""; position: absolute; top: 1.25rem; left: 1.25rem; width: 2.5rem; height: 2.5rem; border-radius: .5rem;
        background: #ea8f00 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 512 512'%3E%3Cpath fill='%231d1d1a' d='M256 512A256 256 0 1 0 256 0a256 256 0 1 0 0 512zM216 336h24V272H216c-13.3 0-24-10.7-24-24s10.7-24 24-24h48c13.3 0 24 10.7 24 24v88h8c13.3 0 24 10.7 24 24s-10.7 24-24 24H216c-13.3 0-24-10.7-24-24s10.7-24 24-24zm40-208a32 32 0 1 1 0 64 32 32 0 1 1 0-64z'/%3E%3C/svg%3E") no-repeat center / 1.375rem;
    }
    html .partner-event-box a, html .prose .partner-event-box a { color: #1752bf; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
    html .partner-event-box a:hover, html .prose .partner-event-box a:hover { color: #1d1d1a; }
    html .partner-event-box > .partner-event-tag, html .prose .partner-event-box > .partner-event-tag {
        margin: 0 0 .375rem; color: #7a4100; font-size: .75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
    }
    @media (max-width: 40rem) {
        html .partner-event-box, html .prose .partner-event-box { padding: 4.25rem 1.25rem 1.25rem; }
        html .partner-event-box::before { top: 1.25rem; left: 1.25rem; }
    }
    @media (forced-colors: active) {
        html .partner-event-box, html .prose .partner-event-box { border: 2px solid CanvasText; border-left-width: 6px; }
        html .partner-event-box::before { forced-color-adjust: none; background-color: CanvasText; }
    }
</style>
<script>
    (function () {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
        document.addEventListener('DOMContentLoaded', function () {
            // 1) Obrazki z loading="lazy", które jeszcze się nie załadowały: ukryte do zdarzenia load/error.
            document.querySelectorAll('img[loading="lazy"]').forEach(function (img) {
                if (img.complete) { return; }
                img.classList.add('feer-img-pending');
                var done = function () { img.classList.remove('feer-img-pending'); img.classList.add('feer-img-ready'); };
                img.addEventListener('load', done, { once: true });
                img.addEventListener('error', done, { once: true });
            });
            // 2) Karty poniżej pierwszego ekranu: delikatne wsunięcie, a po animacji zdejmujemy klasy (wraca efekt unoszenia :hover).
            if (!('IntersectionObserver' in window)) { return; }
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (e) {
                    if (!e.isIntersecting) { return; }
                    var el = e.target;
                    io.unobserve(el);
                    el.classList.add('is-in');
                    setTimeout(function () { el.classList.remove('feer-reveal', 'is-in'); }, 700);
                });
            }, { rootMargin: '0px 0px -8% 0px' });
            document.querySelectorAll('main .feer-card').forEach(function (el) {
                if (el.getBoundingClientRect().top > window.innerHeight) {
                    el.classList.add('feer-reveal');
                    io.observe(el);
                }
            });
        });
    })();
</script>
