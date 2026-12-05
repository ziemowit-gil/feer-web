{{--
    Styl szablonu „bezpieczenstwo”. Tożsamość z bezpieczenstwo.org (Instytut Bezpieczeństwa Cyfrowego): Work Sans,
    grafit #222 / prawie czarny #090c10, niebieskie przyciski #2b6cb0, czerwone ikony #b82105, małe szare etykiety
    nad tytułami sekcji. Układ z wzorów Panoptykon, Polska Bezgotówkowa i Avalon: duże zdjęcie z białą kartą, skróty
    z ikonami, manifest dużym krojem, ciemny baner, zakładki odbiorców w pasku górnym. Własne klasy `bz-*` w warstwie
    components — szablon nie wymaga przebudowy Tailwinda.

    Kontrast (WCAG 1.4.3): niebieski #2b6cb0 z bielą 5,3:1; czerwony #b82105 na bieli 6,3:1; grafit z bielą 15,9:1;
    szary tekst #555 na bieli 7,5:1, na #f2f2f2 6,7:1. Gradient pod hero tylko dekoracyjny.
--}}
@once
<link rel="preload" as="style"
      href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;500;600;700;800&display=swap"
      onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;500;600;700;800&display=swap"></noscript>
<style>
@layer components {
    :root {
        --bz-navy: #222222;
        --bz-navy-2: #3a3a3a;
        --bz-night: #090c10;
        --bz-accent: #2b6cb0;
        --bz-accent-dark: #1f5288;
        --bz-red: #b82105;
        --bz-teal: #6fa8e6;
        --bz-blue: #2b6cb0;
        --bz-ink: #222222;
        --bz-text: #3b3b3b;
        --bz-muted: #555555;
        --bz-mist: #f2f2f2;
        --bz-line: #e2e2e2;
        --bz-wrap: 1240px;
    }
    body { font-family: 'Work Sans', ui-sans-serif, system-ui, sans-serif; color: var(--bz-text); }
    .bz-serif, #main-content h1, #main-content h2, #main-content h3 { font-family: 'Work Sans', ui-sans-serif, sans-serif; letter-spacing: -0.005em; }
    .bz-wrap { max-width: var(--bz-wrap); margin-inline: auto; padding-inline: 1rem; }
    @media (min-width: 768px) { .bz-wrap { padding-inline: 1.5rem; } }

    .bz-scope a:focus-visible, .bz-scope button:focus-visible, .bz-scope input:focus-visible {
        outline: 3px solid var(--bz-blue); outline-offset: 3px;
    }

    /* ── Pasek górny: zakładki odbiorców, KRS, narzędzia ───────── */
    .bz-topbar { background: var(--bz-navy); color: #fff; font-size: .8125rem; }
    .bz-topbar .bz-wrap { display: flex; align-items: stretch; gap: 1rem; min-height: 2.75rem; flex-wrap: wrap; }
    .bz-topbar a, .bz-topbar button { color: #fff; text-decoration: none; }
    .bz-tabs { display: flex; flex-wrap: wrap; }
    .bz-tabs a { display: inline-flex; align-items: center; padding: 0 1.1rem; min-height: 2.75rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; font-size: .75rem; }
    .bz-tabs a:hover { background: var(--bz-navy-2); }
    .bz-tabs a[aria-current="page"] { background: #fff; color: var(--bz-navy); }
    .bz-krs { display: inline-flex; align-items: center; font-weight: 800; letter-spacing: .03em; }
    .bz-tools { margin-left: auto; display: flex; align-items: center; gap: .35rem; flex-wrap: wrap; padding-block: .3rem; }
    .bz-icon-btn {
        display: inline-flex; align-items: center; justify-content: center; min-width: 2rem; height: 2rem; padding: 0 .4rem;
        background: transparent; border: 0; border-radius: .25rem; cursor: pointer; font-size: .8rem; font-weight: 700;
    }
    .bz-icon-btn:hover { background: var(--bz-navy-2); }
    .bz-icon-btn[aria-pressed="true"] { background: #fff; color: var(--bz-navy) !important; }
    .bz-sep { width: 1px; height: 1.25rem; background: rgba(255,255,255,.25); margin-inline: .35rem; }

    /* ── Przyciski ─────────────────────────────────────────────── */
    .bz-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: .55rem; min-height: 3rem; padding: .7rem 1.75rem;
        border-radius: .3rem; font-weight: 800; font-size: 1rem; text-decoration: none; border: 2px solid transparent;
        transition: background-color .15s, color .15s, border-color .15s;
    }
    .bz-btn-primary { background: var(--bz-accent); color: #fff; }
    .bz-btn-primary:hover { background: var(--bz-accent-dark); color: #fff; }
    .bz-btn-pill { border-radius: 999px; background: #fff; color: var(--bz-navy); border-color: #fff; }
    .bz-btn-pill:hover { background: transparent; color: #fff; }
    .bz-btn-outline { border-color: var(--bz-navy); color: var(--bz-navy); background: transparent; }
    .bz-btn-outline:hover { background: var(--bz-navy); color: #fff; }
    .bz-btn-sm { min-height: 2.25rem; padding: .35rem 1rem; font-size: .85rem; }
    @media (prefers-reduced-motion: reduce) { .bz-btn { transition: none; } }

    /* ── Nagłówek: logo i menu z separatorami ───────────────────── */
    .bz-header { position: sticky; top: 0; z-index: 40; background: #fff; border-bottom: 1px solid var(--bz-line); }
    .bz-header-row { display: flex; align-items: center; gap: 1.5rem; min-height: 5.25rem; }
    .bz-logo { display: flex; align-items: center; gap: .75rem; text-decoration: none; flex: none; color: var(--bz-navy); }
    .bz-logo img { height: 3.25rem; width: auto; max-width: 230px; object-fit: contain; }
    .bz-logo-mark { width: 2.75rem; height: 2.75rem; display: grid; place-items: center; background: var(--bz-navy); color: #fff; font: 700 1.3rem 'Work Sans', sans-serif; border-radius: .3rem; }
    .bz-logo-name { display: block; font: 700 1.05rem/1.15 'Work Sans', sans-serif; }
    .bz-logo-tag { display: block; max-width: 16rem; font-size: .75rem; line-height: 1.3; color: var(--bz-muted); font-weight: 600; }
    .bz-nav { margin-left: auto; }
    .bz-nav > ul { color: var(--bz-navy); }
    .bz-nav > ul > li > a, .bz-nav > ul > li > button { font-weight: 800; text-transform: uppercase; font-size: .8rem; letter-spacing: .03em; }
    .bz-nav > ul > li + li { position: relative; }
    .bz-nav > ul > li + li::before { content: ""; position: absolute; left: 0; top: 50%; width: 1px; height: 1rem; transform: translateY(-50%); background: var(--bz-line); }
    .bz-round-btn {
        width: 2.75rem; height: 2.75rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 999px;
        background: #fff; color: var(--bz-navy); border: 1px solid var(--bz-line); cursor: pointer;
    }
    .bz-round-btn:hover { border-color: var(--bz-navy); }
    .bz-search-panel { position: absolute; right: 0; top: calc(100% + .5rem); width: 21rem; max-width: calc(100vw - 2rem); background: #fff; padding: .75rem; box-shadow: 0 18px 36px -18px rgba(15,35,71,.45); border: 1px solid var(--bz-line); border-radius: .4rem; }
    .bz-search-panel form { display: flex; border: 2px solid var(--bz-line); border-radius: .3rem; overflow: hidden; }
    .bz-search-panel form:focus-within { border-color: var(--bz-navy); }
    .bz-search-panel input { flex: 1; border: 0; padding: .55rem .9rem; font-size: 1rem; background: transparent; }
    .bz-search-panel input:focus { outline: none; box-shadow: none; }
    .bz-search-panel button { width: 2.9rem; border: 0; background: var(--bz-navy); color: #fff; cursor: pointer; }
    .bz-mobile { border-top: 1px solid var(--bz-line); background: #fff; padding: .5rem 1rem 1.25rem; }

    /* ── Hero: zdjęcie z białą kartą ────────────────────────────── */
    .bz-hero { padding-top: 2rem; }
    .bz-hero-frame { position: relative; overflow: hidden; background: var(--bz-navy); min-height: 22rem; display: flex; align-items: center; }
    .bz-hero-frame > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .bz-hero-card { position: relative; margin: 2rem 1rem; background: #fff; padding: 1.75rem; max-width: 34rem; }
    @media (min-width: 768px) { .bz-hero-frame { min-height: 34rem; } .bz-hero-card { margin: 3rem 0 3rem 8%; padding: 2.5rem; } }
    .bz-hero-line { height: 6px; background: linear-gradient(90deg, var(--bz-red) 0%, var(--bz-blue) 55%, var(--bz-teal) 100%); }
    .bz-eyebrow { display: block; font-size: .8rem; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; color: var(--bz-muted); margin-bottom: .6rem; }
    .bz-intro { margin-top: 1rem; max-width: 46rem; color: var(--bz-muted); font-size: 1.05rem; line-height: 1.65; }
    .bz-hero-card h1, .bz-hero-card h2 { font-family: 'Work Sans', ui-sans-serif, sans-serif; font-size: clamp(1.6rem, 3vw, 2.4rem); line-height: 1.2; color: var(--bz-ink); font-weight: 700; letter-spacing: -.01em; }
    .bz-hero-card p { margin-top: 1rem; color: var(--bz-muted); font-size: 1.05rem; line-height: 1.6; }
    .bz-hero-card .bz-btn { margin-top: 1.75rem; min-width: 10rem; }

    /* ── Skróty z ikonami ──────────────────────────────────────── */
    .bz-shortcuts { display: grid; gap: 1.5rem; padding-block: 2.25rem; border-bottom: 1px solid var(--bz-line); }
    @media (min-width: 768px) { .bz-shortcuts { grid-template-columns: repeat(3, minmax(0, 1fr)); padding-inline: 6%; } }
    .bz-shortcut { display: flex; gap: 1.1rem; align-items: flex-start; text-decoration: none; color: var(--bz-text); }
    .bz-shortcut i { font-size: 2.4rem; color: var(--bz-red); width: 3rem; text-align: center; flex: none; }
    .bz-shortcut strong { display: block; font-size: 1.2rem; color: var(--bz-ink); font-weight: 700; }
    .bz-shortcut span { display: block; color: var(--bz-muted); line-height: 1.45; margin-top: .15rem; }
    .bz-shortcut:hover strong { text-decoration: underline; text-underline-offset: 3px; }

    /* ── Manifest ─────────────────────────────────────────────── */
    .bz-manifesto { position: relative; padding-block: clamp(3rem, 7vw, 5.5rem); border-bottom: 1px solid var(--bz-line); overflow: hidden; }
    .bz-manifesto-mark { position: absolute; left: 50%; top: 50%; width: min(22rem, 70vw); transform: translate(-50%, -50%); opacity: .06; pointer-events: none; }
    .bz-manifesto-text { position: relative; max-width: 58rem; margin-inline: auto; }
    .bz-manifesto-text p { font-family: 'Work Sans', ui-sans-serif, sans-serif; font-size: clamp(1.4rem, 2.5vw, 2.05rem); line-height: 1.5; color: var(--bz-muted); font-weight: 400; }
    .bz-manifesto-text p + p { margin-top: 1.5rem; }
    .bz-manifesto-text a, .bz-manifesto-text strong { color: var(--bz-ink); font-weight: 600; }
    .bz-manifesto-text a { text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: 5px; }
    .bz-manifesto-text a:hover { color: var(--bz-accent); }

    /* ── Ciemny baner ─────────────────────────────────────────── */
    .bz-band { position: relative; overflow: hidden; background: radial-gradient(ellipse at 50% 120%, #1d3c66 0%, #0f1724 55%, var(--bz-night) 100%); color: #fff; margin-top: clamp(3rem, 6vw, 4.5rem); }
    .bz-band > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: .35; }
    .bz-band-body { position: relative; padding: clamp(2.5rem, 6vw, 5rem) clamp(1.5rem, 8%, 6rem); max-width: 52rem; }
    .bz-band h2 { font-family: 'Work Sans', ui-sans-serif, sans-serif; font-size: clamp(1.9rem, 4vw, 3rem); line-height: 1.15; font-weight: 700; color: #fff; }
    .bz-band p { margin-top: 1.1rem; font-size: 1.15rem; line-height: 1.6; color: #fff; }
    .bz-band .bz-btn { margin-top: 2rem; }

    /* ── Blok misji (zdjęcie osoby + karta) ───────────────────── */
    .bz-statement { padding-block: clamp(3rem, 6vw, 4.5rem) 0; }
    .bz-statement h2 { font-family: 'Work Sans', ui-sans-serif, sans-serif !important; font-size: clamp(1.75rem, 3.4vw, 2.6rem); line-height: 1.2; font-weight: 800; color: var(--bz-ink); max-width: 50rem; letter-spacing: -.01em; }
    .bz-feature { display: grid; gap: 0; margin-top: 2.5rem; background: var(--bz-mist); }
    @media (min-width: 900px) { .bz-feature { grid-template-columns: 1fr 1fr; align-items: stretch; } .bz-feature.is-rev .bz-feature-media { order: 2; } }
    @media (min-width: 900px) { .bz-feature.is-text { grid-template-columns: 1fr; } }
    .bz-feature-media { min-height: 16rem; position: relative; }
    .bz-feature-media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .bz-feature-card { background: var(--bz-navy); color: #fff; padding: clamp(1.75rem, 4vw, 3rem); display: flex; flex-direction: column; justify-content: center; }
    .bz-feature-card h3 { font-family: 'Work Sans', ui-sans-serif, sans-serif; font-size: clamp(1.35rem, 2.4vw, 1.75rem); line-height: 1.3; color: #fff; font-weight: 600; }
    .bz-feature-card p { margin-top: .9rem; line-height: 1.65; color: #fff; }
    .bz-feature-card a.bz-more { margin-top: 1.5rem; color: #fff; font-weight: 800; text-decoration: underline; text-underline-offset: 4px; align-self: flex-start; }
    .bz-feature-card a.bz-more:hover { text-decoration-thickness: 2px; }

    /* ── Sekcje i aktualności ─────────────────────────────────── */
    .bz-section { padding-block: clamp(3rem, 6vw, 4.5rem); }
    .bz-section-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 2rem; }
    .bz-title { font-family: 'Work Sans', ui-sans-serif, sans-serif; font-size: clamp(1.7rem, 3.2vw, 2.5rem); line-height: 1.2; font-weight: 700; color: var(--bz-ink); }
    .bz-link { color: var(--bz-accent); font-weight: 800; text-decoration: none; display: inline-flex; align-items: center; gap: .45rem; }
    .bz-link:hover { text-decoration: underline; text-underline-offset: 3px; }
    .bz-cards { display: grid; gap: 1.75rem; }
    @media (min-width: 768px) { .bz-cards { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .bz-card { position: relative; display: flex; flex-direction: column; background: #fff; }
    .bz-card-img { aspect-ratio: 16 / 10; overflow: hidden; background: var(--bz-mist); }
    .bz-card-img img { width: 100%; height: 100%; object-fit: cover; }
    .bz-card-ph { width: 100%; height: 100%; display: grid; place-items: center; color: var(--bz-navy); font-size: 2rem; }
    .bz-card-body { padding-top: 1.1rem; }
    .bz-card-body time, .bz-card-body .bz-eyebrow { color: var(--bz-muted); font-size: .8rem; font-weight: 700; }
    .bz-card h3 { font-family: 'Work Sans', ui-sans-serif, sans-serif; font-size: 1.25rem; line-height: 1.35; margin-top: .35rem; font-weight: 600; }
    .bz-card h3 a { color: var(--bz-ink); text-decoration: none; }
    .bz-card h3 a::after { content: ""; position: absolute; inset: 0; }
    .bz-card:hover h3 a { text-decoration: underline; text-underline-offset: 3px; color: var(--bz-accent); }
    .bz-card p { margin-top: .5rem; color: var(--bz-muted); line-height: 1.55; }

    /* ── Jak pomagamy: ciemny blok z odbiorcami i usługami ──── */
    .bz-help { background: var(--bz-night); color: #f7f7f7; padding-block: clamp(3rem, 7vw, 5.5rem); margin-top: clamp(3rem, 6vw, 4.5rem); }
    .bz-help .bz-eyebrow, .bz-help .bz-intro { color: #d6d6d6; }
    .bz-help .bz-title { color: #fff; }
    .bz-help-grid { display: grid; gap: 3rem; }
    @media (min-width: 1000px) { .bz-help-grid { grid-template-columns: 5fr 7fr; align-items: start; } }
    .bz-checks { display: grid; gap: .65rem 1.5rem; margin-top: 1.5rem; }
    @media (min-width: 640px) { .bz-checks { grid-template-columns: 1fr 1fr; } }
    .bz-checks li { display: flex; gap: .6rem; align-items: baseline; }
    .bz-checks i { color: #8ec5ff; }
    .bz-checks a { color: #fff; }
    .bz-help .bz-btn { margin-top: 2rem; }
    .bz-services { display: grid; gap: 2rem 2.5rem; }
    @media (min-width: 640px) { .bz-services { grid-template-columns: 1fr 1fr; } }
    .bz-service { position: relative; }
    .bz-service-icon { width: 3rem; height: 3rem; display: grid; place-items: center; background: #fff; color: var(--bz-red); border-radius: .3rem; font-size: 1.2rem; margin-bottom: 1rem; }
    .bz-service h3 { font-size: 1.2rem; font-weight: 700; color: #fff; }
    .bz-service h3 a { color: #fff; text-decoration: none; }
    .bz-service h3 a::after { content: ""; position: absolute; inset: 0; }
    .bz-service:hover h3 a { text-decoration: underline; text-underline-offset: 3px; }
    .bz-service p { margin-top: .45rem; line-height: 1.6; color: #d6d6d6; }

    .bz-btn-ghost { border-color: #c9c9c9; color: #515151; background: transparent; text-transform: uppercase; letter-spacing: .06em; font-size: .85rem; font-weight: 700; }
    .bz-btn-ghost:hover { border-color: var(--bz-ink); color: var(--bz-ink); }
    .bz-center { display: flex; justify-content: center; margin-top: 2.5rem; }

    .bz-partners { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 2rem 3rem; }
    .bz-partners img { max-height: 4rem; max-width: 10rem; object-fit: contain; }

    /* ── Stopka ───────────────────────────────────────────────── */
    .bz-footer { background: var(--bz-night); color: #fff; margin-top: 4rem; }
    .bz-footer a { color: #fff; }
    .bz-footer-line { height: 6px; background: linear-gradient(90deg, var(--bz-red) 0%, var(--bz-blue) 60%, var(--bz-teal) 100%); }
    .bz-footer-grid { display: grid; gap: 2.5rem; padding-block: 3.5rem; }
    @media (min-width: 900px) { .bz-footer-grid { grid-template-columns: 1.4fr 1fr 1fr; } }
    .bz-footer h2 { font-family: 'Work Sans', ui-sans-serif, sans-serif; font-size: .8rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; margin-bottom: 1rem; color: #fff; }
    .bz-footer address { font-style: normal; display: grid; gap: .6rem; }
    .bz-footer ul { display: grid; gap: .55rem; }
    .bz-footer a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .bz-social { display: flex; gap: .5rem; margin-top: 1.5rem; }
    .bz-social a { width: 2.5rem; height: 2.5rem; display: inline-flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,.35); border-radius: 999px; text-decoration: none !important; }
    .bz-social a:hover { background: #fff; color: var(--bz-navy); }
    .bz-footer-bottom { border-top: 1px solid rgba(255,255,255,.18); font-size: .85rem; }
    .bz-footer-bottom .bz-wrap { display: flex; flex-wrap: wrap; gap: .75rem 2rem; align-items: center; padding-block: 1.25rem; }
    .bz-footer-bottom nav ul { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; }
    .bz-footer-bottom button { color: #fff; background: none; border: 0; padding: 0; cursor: pointer; font: inherit; }
    .bz-footer-bottom button:hover { text-decoration: underline; }
    .bz-footer-bottom p { width: 100%; }
}
</style>
@endonce
