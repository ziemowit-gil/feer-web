{{--
    Styl szablonu „pietrus” (inspiracja: strona fundacji wspierającej dzieci z niepełnosprawnością — pomarańcz, grafit,
    szeryfowe nagłówki), w nowocześniejszej odsłonie: ciepłe kremowe tło, zaokrąglone zdjęcia, organiczne kształty.
    Własne klasy `pt-*` w zwykłym CSS (warstwa components) — szablon nie wymaga przebudowy Tailwinda.

    Kontrast (WCAG 1.4.3): tekst i przyciski z tekstem używają --pt-accent (#b83a07, z bielą 5,8:1); jaśniejszy
    pomarańcz --pt-orange (#eb5310) tylko w elementach dekoracyjnych. Szary tekst #57534e na kremie ≥ 7:1.
--}}
@once
<link rel="preload" as="style"
      href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Roboto+Slab:wght@500;600;700&display=swap"
      onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Roboto+Slab:wght@500;600;700&display=swap"></noscript>
<style>
/* W warstwie „components” (jak Tailwind v4): klasy narzędziowe (hidden, lg:hidden…) wygrywają z klasami pt-*. */
@layer components {
    :root {
        --pt-orange: #eb5310;
        --pt-accent: #b83a07;
        --pt-accent-dark: #8f2c04;
        --pt-ink: #1f1b18;
        --pt-ink-2: #2b2622;
        --pt-text: #3f3a36;
        --pt-muted: #57534e;
        --pt-cream: #fff6ef;
        --pt-sand: #fdeadc;
        --pt-line: #eadfd6;
        --pt-radius: 1.75rem;
        --pt-wrap: 1240px;
    }
    body { font-family: 'Nunito Sans', ui-sans-serif, system-ui, sans-serif; color: var(--pt-text); }
    .pt-display, #main-content h1, #main-content h2, #main-content h3 { font-family: 'Roboto Slab', Georgia, serif; letter-spacing: -0.01em; }
    .pt-wrap { max-width: var(--pt-wrap); margin-inline: auto; padding-inline: 1rem; }
    @media (min-width: 768px) { .pt-wrap { padding-inline: 1.5rem; } }

    /* Fokus widoczny wszędzie (WCAG 2.4.7). */
    .pt-scope a:focus-visible, .pt-scope button:focus-visible, .pt-scope input:focus-visible {
        outline: 3px solid var(--pt-orange); outline-offset: 3px; border-radius: .5rem;
    }

    /* ── Pasek górny ───────────────────────────────────────────── */
    .pt-topbar { background: var(--pt-ink); color: #f5efe9; font-size: .8125rem; border-bottom: 3px solid var(--pt-orange); }
    .pt-topbar .pt-wrap { display: flex; align-items: center; gap: 1rem; min-height: 2.75rem; flex-wrap: wrap; padding-block: .25rem; }
    .pt-topbar a, .pt-topbar button { color: #f5efe9; text-decoration: none; }
    .pt-topbar a:hover, .pt-topbar button:hover { color: #ffc9a8; }
    .pt-topbar-contact { display: flex; gap: 1.25rem; flex-wrap: wrap; }
    .pt-topbar-contact a { display: inline-flex; align-items: center; gap: .5rem; }
    .pt-topbar-contact i { color: #ff9a62; }
    .pt-topbar-tools { margin-left: auto; display: flex; align-items: center; gap: .35rem; }
    .pt-icon-btn {
        display: inline-flex; align-items: center; justify-content: center; min-width: 2rem; height: 2rem; padding: 0 .4rem;
        border-radius: 999px; background: transparent; border: 1px solid rgba(255,255,255,.22); cursor: pointer; font-size: .75rem;
    }
    .pt-icon-btn:hover { border-color: #ffc9a8; }
    .pt-icon-btn[aria-pressed="true"] { background: #fff; color: var(--pt-ink); }
    .pt-bip { display: inline-flex; align-items: center; min-height: 2rem; padding: 0 .8rem; border-radius: 999px; border: 1px solid rgba(255,255,255,.35); font-weight: 800; letter-spacing: .06em; }
    .pt-bip:hover { background: #fff; color: var(--pt-ink) !important; }
    .pt-sep { width: 1px; height: 1.25rem; background: rgba(255,255,255,.2); margin-inline: .35rem; }

    /* ── Przyciski ─────────────────────────────────────────────── */
    .pt-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.875rem; padding: .7rem 1.5rem;
        border-radius: 999px; font-weight: 800; font-size: .95rem; text-decoration: none; border: 2px solid transparent;
        transition: background-color .2s, color .2s, border-color .2s, transform .2s;
    }
    .pt-btn:hover { transform: translateY(-1px); }
    .pt-btn-primary { background: var(--pt-accent); color: #fff; }
    .pt-btn-primary:hover { background: var(--pt-accent-dark); color: #fff; }
    .pt-btn-ghost { border-color: var(--pt-ink); color: var(--pt-ink); background: transparent; }
    .pt-btn-ghost:hover { background: var(--pt-ink); color: #fff; }
    .pt-btn-light { background: #fff; color: var(--pt-ink); }
    .pt-btn-light:hover { background: var(--pt-sand); color: var(--pt-ink); }
    .pt-btn-sm { min-height: 2rem; padding: .3rem .95rem; font-size: .8rem; }
    @media (prefers-reduced-motion: reduce) { .pt-btn, .pt-card img { transition: none !important; transform: none !important; } }

    /* ── Nagłówek ──────────────────────────────────────────────── */
    .pt-header { position: sticky; top: 0; z-index: 40; background: rgba(255,255,255,.96); backdrop-filter: saturate(1.4) blur(8px); border-bottom: 1px solid var(--pt-line); }
    .pt-header-row { display: flex; align-items: center; gap: 1.5rem; min-height: 5rem; }
    .pt-logo { display: flex; align-items: center; gap: .75rem; text-decoration: none; flex: none; }
    .pt-logo img { height: 3.25rem; width: auto; max-width: 220px; object-fit: contain; }
    .pt-logo-mark {
        width: 3rem; height: 3rem; display: grid; place-items: center; border-radius: 1rem 1rem 1rem .35rem;
        background: var(--pt-accent); color: #fff; font: 700 1.35rem 'Roboto Slab', serif;
    }
    .pt-logo-name { display: block; font: 700 1.1rem/1.15 'Roboto Slab', serif; color: var(--pt-ink); }
    .pt-logo-tag { display: block; max-width: 17rem; font-size: .72rem; line-height: 1.3; color: var(--pt-muted); font-weight: 600; }
    .pt-nav { margin-left: auto; }
    .pt-nav > ul { color: var(--pt-ink); }
    .pt-nav > ul > li > a, .pt-nav > ul > li > button { border-radius: 999px; }
    .pt-round-btn {
        width: 2.75rem; height: 2.75rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 999px;
        background: var(--pt-cream); color: var(--pt-ink); border: 0; cursor: pointer;
    }
    .pt-round-btn:hover { background: var(--pt-sand); color: var(--pt-accent); }
    .pt-search-panel { position: absolute; right: 0; top: calc(100% + .5rem); width: 20rem; max-width: calc(100vw - 2rem); background: #fff; border-radius: 1.25rem; padding: .75rem; box-shadow: 0 20px 40px -18px rgba(31,27,24,.35); border: 1px solid var(--pt-line); }
    .pt-search-panel form { display: flex; border: 2px solid var(--pt-line); border-radius: 999px; overflow: hidden; }
    .pt-search-panel form:focus-within { border-color: var(--pt-accent); }
    .pt-search-panel input { flex: 1; border: 0; padding: .55rem 1rem; font-size: .95rem; background: transparent; }
    .pt-search-panel input:focus { outline: none; box-shadow: none; }
    .pt-search-panel button { width: 2.75rem; border: 0; background: var(--pt-accent); color: #fff; cursor: pointer; }
    .pt-mobile { border-top: 1px solid var(--pt-line); background: #fff; padding: .5rem 1rem 1.25rem; }

    /* ── Tytuł sekcji z akcentem (motyw: krótka kreska pod tytułem) ── */
    .pt-eyebrow { display: inline-flex; align-items: center; gap: .6rem; font-size: .8rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: var(--pt-accent); }
    .pt-eyebrow::before { content: ""; width: 1.75rem; height: 3px; border-radius: 3px; background: var(--pt-orange); }
    .pt-title { font: 700 clamp(1.75rem, 3.2vw, 2.6rem)/1.15 'Roboto Slab', Georgia, serif; color: var(--pt-ink); margin: .6rem 0 0; }
    .pt-lead { font-size: 1.075rem; line-height: 1.75; color: var(--pt-muted); }
    .pt-section { padding-block: clamp(3.5rem, 7vw, 6rem); }
    .pt-section-head { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 1rem; margin-bottom: 2.5rem; }
    .pt-link { font-weight: 800; color: var(--pt-accent); text-decoration: none; display: inline-flex; align-items: center; gap: .45rem; }
    .pt-link:hover { color: var(--pt-accent-dark); text-decoration: underline; text-underline-offset: 4px; }

    /* ── Hero ───────────────────────────────────────────────────── */
    .pt-hero { position: relative; overflow: hidden; background: var(--pt-cream); }
    .pt-hero-grid { display: grid; gap: 2.5rem; align-items: center; padding-block: clamp(2.5rem, 6vw, 5rem); }
    @media (min-width: 1024px) { .pt-hero-grid { grid-template-columns: 1.05fr 1fr; gap: 4rem; } }
    .pt-hero h1 { font: 700 clamp(2.2rem, 4.8vw, 3.75rem)/1.08 'Roboto Slab', Georgia, serif; color: var(--pt-ink); margin: 1rem 0 1.25rem; }
    .pt-hero h1 em { font-style: normal; color: var(--pt-accent); }
    .pt-hero-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 2rem; }
    .pt-hero-media { position: relative; justify-self: center; width: min(100%, 560px); }
    .pt-hero-photo { position: relative; z-index: 1; aspect-ratio: 1 / 1; border-radius: 46% 54% 42% 58% / 52% 44% 56% 48%; overflow: hidden; background: var(--pt-sand); box-shadow: 0 30px 60px -30px rgba(143,44,4,.45); }
    .pt-hero-photo img { width: 100%; height: 100%; object-fit: cover; }
    .pt-hero-blob { position: absolute; z-index: 0; border-radius: 50%; }
    .pt-hero-blob.b1 { width: 38%; aspect-ratio: 1; background: var(--pt-orange); right: -4%; top: -4%; }
    .pt-hero-blob.b2 { width: 22%; aspect-ratio: 1; background: var(--pt-ink); left: -3%; bottom: 6%; }
    .pt-hero-dots { position: absolute; z-index: 0; left: -10%; top: 10%; width: 40%; color: var(--pt-orange); opacity: .45; }
    .pt-hero-badge {
        position: absolute; z-index: 2; left: 4%; bottom: 4%; background: #fff; border-radius: 1.25rem; padding: .85rem 1.1rem;
        display: flex; align-items: center; gap: .75rem; box-shadow: 0 18px 40px -20px rgba(31,27,24,.4); max-width: 75%;
    }
    .pt-hero-badge span.i { width: 2.5rem; height: 2.5rem; border-radius: 999px; display: grid; place-items: center; background: var(--pt-sand); color: var(--pt-accent); flex: none; }
    .pt-hero-badge strong { display: block; color: var(--pt-ink); font-size: .95rem; line-height: 1.2; }
    .pt-hero-badge small { color: var(--pt-muted); font-size: .78rem; }
    .pt-hero-nav { display: flex; align-items: center; gap: .5rem; margin-top: 2rem; }
    .pt-dot { width: 2.75rem; height: 2.75rem; display: inline-flex; align-items: center; justify-content: center; border: 0; background: transparent; cursor: pointer; }
    .pt-dot span { width: .7rem; height: .7rem; border-radius: 999px; background: #d6c7bb; transition: width .2s; }
    .pt-dot[aria-current="true"] span { width: 2rem; background: var(--pt-accent); }

    /* ── Jak pomagamy (naprzemienne zdjęcie i tekst) ───────────── */
    .pt-pillar { display: grid; gap: 2rem; align-items: center; }
    .pt-pillar + .pt-pillar { margin-top: clamp(3rem, 6vw, 5rem); }
    @media (min-width: 900px) {
        .pt-pillar { grid-template-columns: 1fr 1fr; gap: 4rem; }
        .pt-pillar:nth-child(even) .pt-pillar-media { order: 2; }
    }
    .pt-pillar-media { position: relative; }
    .pt-pillar-media::before { content: ""; position: absolute; inset: 1.25rem -1.25rem -1.25rem 1.25rem; border-radius: var(--pt-radius); background: var(--pt-sand); }
    .pt-pillar:nth-child(even) .pt-pillar-media::before { inset: 1.25rem 1.25rem -1.25rem -1.25rem; }
    .pt-pillar-media img, .pt-pillar-media .ph { position: relative; width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: var(--pt-radius); display: block; }
    .pt-pillar-media .ph { background: linear-gradient(135deg, var(--pt-sand), #f8d4bd); display: grid; place-items: center; color: var(--pt-accent); font-size: 2.5rem; }
    .pt-pillar-num { font: 700 .85rem 'Roboto Slab', serif; color: var(--pt-accent); background: var(--pt-sand); border-radius: 999px; padding: .3rem .8rem; display: inline-block; }

    /* ── Karty aktualności ─────────────────────────────────────── */
    .pt-cards { display: grid; gap: 1.75rem; }
    @media (min-width: 640px) { .pt-cards { grid-template-columns: repeat(2, 1fr); } }
    @media (min-width: 1024px) { .pt-cards { grid-template-columns: repeat(3, 1fr); } }
    .pt-card { position: relative; display: flex; flex-direction: column; background: #fff; border-radius: var(--pt-radius); overflow: hidden; box-shadow: 0 1px 0 var(--pt-line), 0 18px 40px -30px rgba(31,27,24,.35); }
    .pt-card-img { aspect-ratio: 16 / 10; overflow: hidden; background: var(--pt-sand); }
    .pt-card-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .4s; }
    .pt-card:hover .pt-card-img img { transform: scale(1.04); }
    .pt-card-body { padding: 1.4rem 1.5rem 1.6rem; display: flex; flex-direction: column; gap: .6rem; flex: 1; }
    .pt-card time { font-size: .8rem; font-weight: 700; color: var(--pt-muted); }
    .pt-card h3, .pt-card .pt-card-title { font: 700 1.2rem/1.3 'Roboto Slab', Georgia, serif; color: var(--pt-ink); margin: 0; }
    .pt-card h3 a, .pt-card .pt-card-title a { color: inherit; text-decoration: none; }
    .pt-card h3 a::after, .pt-card .pt-card-title a::after { content: ""; position: absolute; inset: 0; }
    .pt-card:hover h3 a, .pt-card:hover .pt-card-title a { color: var(--pt-accent); }
    .pt-card:focus-within { outline: 3px solid var(--pt-orange); outline-offset: 3px; }
    .pt-card h3 a:focus-visible, .pt-card .pt-card-title a:focus-visible { outline: none; }
    .pt-card p { margin: 0; color: var(--pt-muted); line-height: 1.65; font-size: .95rem; }

    /* ── Wsparcie (1,5% i darowizny) ───────────────────────────── */
    /* Misja: pas w kolorze akcentu pod hero — biały tekst na #b83a07 ma kontrast 5,9:1. */
    .pt-mission { position: relative; overflow: hidden; background: var(--pt-accent); color: #fff; padding: clamp(3rem, 7vw, 5.5rem) 0; }
    .pt-mission::before { content: ""; position: absolute; width: 30rem; height: 30rem; border-radius: 50%; background: var(--pt-accent-dark); left: -12rem; bottom: -16rem; }
    .pt-mission::after { content: "\201E"; position: absolute; right: 4%; top: -2.5rem; font: 700 18rem/1 'Roboto Slab', Georgia, serif; color: var(--pt-accent-dark); pointer-events: none; }
    .pt-mission-grid { position: relative; z-index: 1; display: grid; gap: 1.75rem; align-items: start; }
    @media (min-width: 900px) { .pt-mission-grid { grid-template-columns: minmax(14rem, 1fr) 3fr; gap: 3.5rem; } }
    .pt-mission-label { display: flex; align-items: center; gap: .6rem; margin: .5rem 0 0; font-size: .95rem; font-weight: 800; line-height: 1.2; letter-spacing: .14em; text-transform: uppercase; color: #fff; }
    .pt-mission-label i { font-size: 1.1rem; }
    /* „Poznaj misję i zespół” pod etykietą misji: lista osób na ciemniejszej karcie, dwa linki (biały na #9a3006/#b83a07 ≥ 6:1). */
    .pt-mission-side { display: grid; gap: 1.75rem; align-content: start; }
    .pt-mission-team { display: grid; gap: 1rem; max-width: 19rem; }
    @media (max-width: 899px) { .pt-mission-side { display: contents; } .pt-mission-team { order: 1; margin-top: 1rem; } }
    .pt-team-title { margin: 0; font: 700 1.15rem 'Roboto Slab', Georgia, serif; color: #fff; }
    .pt-team-list { list-style: none; margin: 0; padding: .4rem; display: grid; gap: .1rem; background: var(--pt-accent-dark); border-radius: 1.25rem; }
    .pt-team-list li { display: flex; align-items: center; gap: .8rem; padding: .5rem .6rem; border-radius: .9rem; }
    .pt-team-list li + li { border-top: 1px solid rgba(255,255,255,.14); border-radius: 0; }
    .pt-team-list img, .pt-team-initials { width: 3rem; height: 3rem; flex: none; border-radius: 999px; object-fit: cover; border: 2px solid #fff; }
    .pt-team-initials { display: inline-flex; align-items: center; justify-content: center; background: #fff; color: var(--pt-accent); font-weight: 800; font-size: .95rem; }
    .pt-team-list strong { display: block; color: #fff; font-size: .95rem; line-height: 1.25; }
    .pt-team-list small { display: block; margin-top: .1rem; color: #ffe1d1; font-size: .8rem; font-weight: 600; }
    .pt-team-links { list-style: none; margin: 0; padding: 0; display: grid; border-top: 1px solid rgba(255,255,255,.3); }
    .pt-team-links li { border-bottom: 1px solid rgba(255,255,255,.3); }
    .pt-team-links a { display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-height: 3rem; color: #fff; font-weight: 800; text-decoration: none; }
    .pt-team-links a i { transition: transform .15s; }
    .pt-team-links a:hover { text-decoration: underline; text-underline-offset: 4px; }
    .pt-team-links a:hover i { transform: translateX(4px); }
    .pt-team-links a:focus-visible { outline: 3px solid #fff; outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) { .pt-team-links a i { transition: none; } }
    .pt-mission-slides { display: grid; }
    .pt-mission-slide { grid-area: 1 / 1; visibility: hidden; opacity: 0; transition: opacity .35s ease, visibility .35s; }
    .pt-mission-slide.is-on { visibility: visible; opacity: 1; }
    @media (prefers-reduced-motion: reduce) { .pt-mission-slide { transition: none; } }
    .pt-mission-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem 2rem; margin-top: 2rem; }
    .pt-mission-nav { display: flex; align-items: center; gap: .5rem; }
    .pt-mission-arrow { width: 2.75rem; height: 2.75rem; border-radius: 999px; border: 2px solid #fff; background: transparent; color: #fff; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: background-color .15s, color .15s; }
    .pt-mission-arrow:hover { background: #fff; color: var(--pt-accent); }
    .pt-mission-dots { list-style: none; display: flex; margin: 0; padding: 0; }
    .pt-mission-dots button { width: 2.75rem; height: 2.75rem; border: 0; background: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; }
    .pt-mission-dots button::before { content: ""; width: .8rem; height: .8rem; border-radius: 999px; border: 2px solid #fff; transition: background-color .15s, transform .15s; }
    .pt-mission-dots button[aria-current="true"]::before { background: #fff; transform: scale(1.15); }
    .pt-mission-dots button:hover::before { background: rgba(255,255,255,.55); }
    .pt-mission-arrow:focus-visible, .pt-mission-dots button:focus-visible { outline: 3px solid #fff; outline-offset: 2px; }
    .pt-mission-text { margin: 0; max-width: 62rem; font: 600 clamp(1.3rem, 2.4vw, 1.95rem)/1.5 'Roboto Slab', Georgia, serif; color: #fff; }
    @media (max-width: 899px) { .pt-mission::after { font-size: 11rem; top: -1.5rem; } }
    .pt-support { position: relative; overflow: hidden; border-radius: calc(var(--pt-radius) + .5rem); background: var(--pt-ink); color: #f5efe9; padding: clamp(2rem, 5vw, 4rem); display: grid; gap: 2rem; align-items: center; }
    @media (min-width: 900px) { .pt-support { grid-template-columns: 1.3fr 1fr; } }
    .pt-support::before { content: ""; position: absolute; width: 26rem; height: 26rem; border-radius: 50%; background: var(--pt-orange); right: -9rem; top: -11rem; opacity: .9; }
    .pt-support > * { position: relative; }
    .pt-support .pt-title { color: #fff; }
    .pt-support .pt-eyebrow { color: #ffc9a8; }
    .pt-support p { color: #e7ddd5; line-height: 1.7; }
    .pt-krs { background: #fff; color: var(--pt-ink); border-radius: var(--pt-radius); padding: 1.5rem 1.75rem; }
    .pt-krs dt { font-size: .78rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: var(--pt-muted); }
    .pt-krs dd { margin: .2rem 0 1rem; font: 700 clamp(1.5rem, 3vw, 2.1rem) 'Roboto Slab', serif; letter-spacing: .04em; color: var(--pt-ink); }
    .pt-krs dd.small { font-size: 1rem; letter-spacing: .02em; word-break: break-all; }

    /* ── Partnerzy ─────────────────────────────────────────────── */
    .pt-partners { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 1.5rem 3rem; }
    /* Logotypy w pełnych kolorach (bez wyszarzenia i przezroczystości — tekst w logo musi być czytelny). */
    .pt-partners { gap: 2rem 4rem; }
    .pt-partners img { height: 5rem; width: auto; max-width: 15rem; object-fit: contain; }
    .pt-partners a { display: inline-flex; padding: .35rem; }

    /* ── Podstrona: pas z tytułem, menu boczne działu, treść ─────── */
    .pt-page-head { background: var(--pt-cream); padding-block: 2.25rem 2.75rem; border-bottom: 1px solid var(--pt-line); }
    .pt-page-title { font: 700 clamp(2rem, 4vw, 3rem)/1.12 'Roboto Slab', Georgia, serif; color: var(--pt-ink); margin: .6rem 0 .75rem; }
    .pt-crumbs ol { display: flex; flex-wrap: wrap; gap: .35rem; list-style: none; padding: 0; margin: 0 0 1.5rem; font-size: .85rem; color: var(--pt-muted); }
    .pt-crumbs li + li::before { content: "/"; margin-right: .35rem; color: #a8a29e; }
    .pt-crumbs a { color: var(--pt-accent); font-weight: 700; text-decoration: none; }
    .pt-crumbs a:hover { text-decoration: underline; }
    .pt-page-grid { display: grid; gap: 2.5rem; padding-block: 3rem 5rem; }
    @media (min-width: 1024px) { .pt-page-grid.has-nav { grid-template-columns: 300px minmax(0, 1fr); gap: 3.5rem; } }
    .pt-page-main { min-width: 0; max-width: 52rem; }
    .pt-prose { font-size: 1.0625rem; line-height: 1.8; color: var(--pt-text); }
    .pt-prose a { color: var(--pt-accent); }
    .pt-prose h2, .pt-prose h3 { color: var(--pt-ink); }
    .pt-prose img { border-radius: 1.25rem; }
    .pt-side { display: grid; gap: 1.25rem; align-content: start; }
    @media (min-width: 1024px) { .pt-side { position: sticky; top: 6.5rem; } }
    .pt-side nav { background: var(--pt-ink); color: #f3ece6; border-radius: var(--pt-radius); border-top: 6px solid var(--pt-orange); padding: 1.25rem; }
    .pt-side-head { display: none; font: 700 1.15rem 'Roboto Slab', serif; color: var(--pt-ink); margin: .25rem .5rem 1rem; padding-bottom: .9rem; border-bottom: 3px solid var(--pt-orange); }
    .pt-side-head a { color: inherit; text-decoration: none; }
    .pt-side-toggle { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: 1rem; background: none; border: 0; padding: .35rem .5rem; font: 700 1.1rem 'Roboto Slab', serif; color: var(--pt-ink); cursor: pointer; min-height: 2.75rem; }
    .pt-side-toggle i { transition: transform .2s; color: var(--pt-accent); }
    .pt-side-list { list-style: none; margin: 0; padding: 0; display: none; gap: .25rem; }
    .pt-side-list.is-open { display: grid; margin-top: .75rem; }
    @media (min-width: 1024px) {
        .pt-side-toggle { display: none; }
        .pt-side-head { display: block; }
        .pt-side-list { display: grid; }
    }
    .pt-side-list a { display: flex; align-items: center; justify-content: space-between; gap: .75rem; min-height: 2.75rem; padding: .55rem .85rem; border-radius: .9rem; color: var(--pt-ink); font-weight: 700; text-decoration: none; transition: background-color .15s, color .15s; }
    .pt-side-list a i { font-size: .75rem; color: var(--pt-accent); opacity: 0; transform: translateX(-4px); transition: opacity .15s, transform .15s; }
    .pt-side-list a:hover { background: #fff; color: var(--pt-accent); }
    .pt-side-list a:hover i { opacity: 1; transform: none; }
    .pt-side-list a.is-trail { color: var(--pt-accent); }
    .pt-side-list a[aria-current="page"] { background: var(--pt-accent); color: #fff; }
    .pt-side-list a[aria-current="page"] i { color: #fff; opacity: 1; transform: none; }
    .pt-side-group { display: block; padding: .9rem .85rem .3rem; font-size: .75rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: var(--pt-muted); }
    .pt-side-sub { list-style: none; margin: .2rem 0 .4rem 1rem; padding: 0 0 0 .75rem; border-left: 2px solid var(--pt-sand); display: grid; gap: .15rem; }
    .pt-side-sub a { min-height: 2.5rem; font-weight: 600; font-size: .95rem; }
    .pt-side-cta { position: relative; overflow: hidden; background: var(--pt-ink); color: #e7ddd5; border-radius: var(--pt-radius); padding: 1.5rem; }
    /* Akcent: pomarańczowy pasek u góry (nie pod tekstem — biały na pomarańczowym nie ma 4,5:1). */
    .pt-side-cta { border-top: 6px solid var(--pt-orange); }
    /* Na telefonie ramka stała nad treścią strony i spychała ją w dół; „Wesprzyj nas” jest w pasku górnym. */
    @media (max-width: 1023.98px) { .pt-side .pt-side-cta { display: none; } }
    /* Panel boczny ciemny jak ramka „Chcesz pomóc?” – kolory jasne, kontrast ≥ 4,5:1 na --pt-ink */
    .pt-side nav .pt-side-head, .pt-side nav .pt-side-toggle { color: #fff; }
    .pt-side nav .pt-side-toggle i, .pt-side nav .pt-side-list a i { color: #ff8a4c; }
    .pt-side nav .pt-side-list a { color: #f3ece6; }
    .pt-side nav .pt-side-list a:hover { background: #fff; color: var(--pt-ink); }
    .pt-side nav .pt-side-list a:hover i { color: var(--pt-accent); }
    .pt-side nav .pt-side-list a.is-trail { color: #ff8a4c; }
    .pt-side nav .pt-side-list a[aria-current="page"] { background: var(--pt-orange); color: var(--pt-ink); }
    .pt-side nav .pt-side-list a[aria-current="page"] i { color: var(--pt-ink); }
    .pt-side nav .pt-side-group { color: #cfc4bb; }
    .pt-side nav .pt-side-sub { border-left-color: rgba(255,255,255,.2); }
    .pt-side nav .pt-latest small { color: #cfc4bb; }
    .pt-side nav .pt-side-list a.pt-latest:hover small { color: var(--pt-accent); }
    .pt-side nav a:focus-visible, .pt-side nav button:focus-visible { outline: 3px solid #ff8a4c; outline-offset: 2px; }
    .pt-side-cta > * { position: relative; }
    .pt-side-cta p { margin: 0 0 1rem; font-size: .92rem; line-height: 1.6; }
    .pt-side-cta p.pt-display { font-size: 1.25rem; font-weight: 700; color: #fff; margin-bottom: .5rem; }
    .pt-typed { padding-block: 2rem 4rem; }

    /* ── Aktualności (lista i wpis) ────────────────────────────── */
    .pt-card-img.is-empty { aspect-ratio: auto; height: 5.5rem; }
    .pt-card-img.is-empty .pt-card-ph { font-size: 1.5rem; }
    .pt-card-ph { width: 100%; height: 100%; display: grid; place-items: center; background: linear-gradient(135deg, var(--pt-sand), #f8d4bd); color: var(--pt-accent); font-size: 2.25rem; }
    .pt-chips { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 2rem; }
    .pt-chips a { display: inline-flex; align-items: center; min-height: 2.5rem; padding: .4rem 1.1rem; border-radius: 999px; border: 2px solid var(--pt-line); color: var(--pt-ink); font-weight: 700; text-decoration: none; }
    .pt-chips a:hover { border-color: var(--pt-accent); color: var(--pt-accent); }
    .pt-chips a[aria-current="page"] { background: var(--pt-accent); border-color: var(--pt-accent); color: #fff; }
    .pt-pager { margin-top: 3rem; }
    @media (min-width: 1024px) { .pt-page-grid.pt-news-grid { grid-template-columns: minmax(0, 1fr) 320px; } }
    .pt-news-photo { width: 100%; max-height: 30rem; object-fit: cover; border-radius: var(--pt-radius); margin-bottom: 2rem; }
    .pt-side-list a.pt-latest { align-items: flex-start; font-weight: 700; line-height: 1.35; }
    .pt-latest small { display: block; font-size: .75rem; font-weight: 700; color: var(--pt-muted); margin-bottom: .2rem; }
    .pt-side-list a.pt-latest:hover small { color: var(--pt-accent); }
    .pt-prose iframe { width: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: 1rem; }
    .pt-prose table { display: block; overflow-x: auto; }

    /* ── Osoby (zespół, władze) w treści strony ────────────────── */
    .pt-people { display: grid; gap: 1.5rem; margin-block: 1rem; }
    /* Karty specjalistów bez ramki i tła (2026-12-03): osoby rozdzielone cienką linią, zdjęcie z kremowym „cieniem”
       przesuniętym w prawo-dół, rola małymi wersalikami. Kontrast roli #b83a07 na bieli 5,8:1. */
    .pt-person { display: grid; gap: 1.25rem; align-items: start; padding: 2rem 0; }
    .pt-person + .pt-person { border-top: 1px solid var(--pt-line); }
    @media (min-width: 640px) { .pt-person { grid-template-columns: 170px minmax(0, 1fr); gap: 2.25rem; padding: 2.5rem 0; } }
    .pt-prose .pt-person img { width: calc(100% - 10px); max-width: 220px; aspect-ratio: 4 / 5; object-fit: cover; border-radius: 1.25rem 1.25rem 1.25rem 0; margin: 0; box-shadow: 10px 10px 0 var(--pt-sand); }
    .pt-prose .pt-person h2 { margin: 0 0 .35rem; font-size: 1.45rem; }
    .pt-prose .pt-person-role { display: inline-block; margin: 0 0 1rem; padding-bottom: .35rem; border-bottom: 3px solid var(--pt-orange); color: var(--pt-accent); font-weight: 800; font-size: .8rem; letter-spacing: .08em; text-transform: uppercase; }
    .pt-prose .pt-person p { margin-block: .6rem; }

    /* ── Stopka ────────────────────────────────────────────────── */
    .pt-footer { background: var(--pt-ink); color: #e7ddd5; font-size: .95rem; }
    .pt-footer a { color: #f5efe9; text-decoration: none; }
    .pt-footer a:hover { color: #ffc9a8; text-decoration: underline; text-underline-offset: 3px; }
    .pt-footer-grid { display: grid; gap: 2.5rem; padding-block: 4rem 3rem; }
    @media (min-width: 768px) { .pt-footer-grid { grid-template-columns: 1.4fr 1fr 1fr; } }
    .pt-footer h2 { font: 700 1rem 'Roboto Slab', serif; color: #fff; margin: 0 0 1rem; }
    .pt-footer ul { list-style: none; padding: 0; margin: 0; display: grid; gap: .55rem; }
    .pt-footer address { font-style: normal; display: grid; gap: .55rem; }
    .pt-footer address i { color: #ff9a62; width: 1.1rem; }
    .pt-social { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1.25rem; }
    .pt-social a { width: 2.6rem; height: 2.6rem; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; background: var(--pt-ink-2); border: 1px solid rgba(255,255,255,.14); }
    .pt-social a:hover { background: var(--pt-accent); color: #fff; text-decoration: none; }
    .pt-footer-bottom { border-top: 1px solid rgba(255,255,255,.12); font-size: .82rem; color: #cfc4bb; }
    .pt-footer-bottom .pt-wrap { display: flex; flex-wrap: wrap; gap: .75rem 1.5rem; align-items: center; justify-content: space-between; padding-block: 1.25rem; }
    .pt-footer-bottom ul { display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; }
    .pt-footer-bottom button { background: none; border: 0; color: inherit; cursor: pointer; font: inherit; padding: 0; }
    .pt-footer-bottom button:hover { color: #ffc9a8; }
    .pt-credit { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; margin: 0; }
    .pt-credit .wecms-mark { display: inline-flex; align-items: center; gap: .45rem; color: #fff; font-weight: 600; font-size: .9rem; }
    .pt-credit .wecms-mark svg { flex: none; }
    .pt-credit .wecms-mark-name b { font-weight: 800; }
    .pt-credit a { display: inline-flex; align-items: center; min-height: 2.25rem; color: #fff; font-weight: 600; text-decoration: underline; text-decoration-color: rgba(255,255,255,.45); text-underline-offset: 4px; }
    .pt-credit a:hover { text-decoration-color: currentColor; color: #ffc9a8; }
    .pt-pictograms { flex-basis: 100%; order: 3; margin: 0; padding-top: .75rem; border-top: 1px solid rgba(255,255,255,.12); font-size: .78rem; color: #cfc4bb; }
    .pt-pictograms a { color: #f5efe9; text-decoration: underline; text-decoration-color: rgba(255,255,255,.45); text-underline-offset: 3px; }
    .pt-pictograms a:hover { color: #ffc9a8; text-decoration-color: currentColor; }
    .pt-top {
        position: fixed; right: 1rem; bottom: 1rem; z-index: 30; width: 2.75rem; height: 2.75rem; border-radius: 999px; border: 0;
        background: var(--pt-accent); color: #fff; box-shadow: 0 10px 24px -10px rgba(31,27,24,.6); cursor: pointer;
    }
    .pt-top:hover { background: var(--pt-accent-dark); }
}

/* Poza warstwą: wygrywa z globalnymi regułami app.css (nagłówki w Montserracie) i wersalikami podmenu. */
body { font-family: 'Nunito Sans', ui-sans-serif, system-ui, sans-serif; }
.pt-display, .pt-scope h1, .pt-scope h2, .pt-scope h3, #main-content h1, #main-content h2, #main-content h3 {
    font-family: 'Roboto Slab', Georgia, serif;
}
.pt-prose { --tw-prose-links: var(--pt-accent); --tw-prose-headings: var(--pt-ink); --tw-prose-bold: var(--pt-ink); }
.pt-prose a { color: var(--pt-accent); text-underline-offset: 3px; }
.pt-prose a:hover { color: var(--pt-accent-dark); }
.pt-nav > ul { gap: .25rem; }
.pt-nav > ul > li > a, .pt-nav > ul > li > button, .pt-nav > ul > li > div > a, .pt-nav > ul > li > div > button {
    text-transform: none; letter-spacing: 0; white-space: nowrap; font-size: 1rem; font-weight: 700;
}
.pt-nav > ul > li > a, .pt-nav > ul > li > div > a { padding: .55rem .7rem; }
@media (max-width: 1279.98px) { .pt-nav > ul { gap: 0; } .pt-nav > ul > li > a, .pt-nav > ul > li > div > a { padding: .55rem .45rem; } }
/* Większe menu główne na szerokich ekranach (na 1024–1279 px zostaje mniejsze, żeby zmieściło się obok logo). */
@media (min-width: 1280px) {
    .pt-nav > ul > li > a, .pt-nav > ul > li > button, .pt-nav > ul > li > div > a, .pt-nav > ul > li > div > button { font-size: 1.2rem; }
    .pt-nav > ul > li > a, .pt-nav > ul > li > div > a { padding: .6rem .8rem; }
}
/* Strzałka podmenu tuż przy nazwie i na tej samej wysokości co tekst. */
.pt-nav > ul > li > div { gap: 0; }
.pt-nav > ul > li > div > a:has(+ button) { padding-right: .25rem; }
.pt-nav > ul > li > div > button { padding: .5rem .55rem .5rem .2rem; align-self: stretch; }
/* Menu bez zaokrągleń: górne, rozwijane, mobilne i boczne (przyciski .pt-btn zostają okrągłe). */
.pt-nav *:not(.pt-btn), .pt-mobile nav *, .pt-side nav, .pt-side nav *, .pt-side-cta { border-radius: 0 !important; }
.pt-side-list a[aria-current="page"] { box-shadow: inset 4px 0 0 var(--pt-accent-dark); }
.pt-side-sub { border-left-width: 2px; }
/* Menu boczne inaczej niż ramka „Chcesz pomóc?”: pasek z lewej zamiast z góry, cienki podział pod nagłówkiem,
   pozycje oddzielone liniami, bieżąca — jaśniejsze tło z pomarańczową kreską (biały tekst na #3a3531 ≈ 12:1). */
.pt-side nav { border-top: 0; border-left: 6px solid var(--pt-orange); padding: 1.5rem 1.25rem 1rem; }
.pt-side nav .pt-side-head { font-size: .8rem; font-family: inherit; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #ff8a4c; border-bottom: 1px solid rgba(255,255,255,.15); padding-bottom: .75rem; margin: 0 0 .5rem; }
.pt-side nav .pt-side-list { gap: 0; }
.pt-side nav .pt-side-list > li + li { border-top: 1px solid rgba(255,255,255,.1); }
.pt-side nav .pt-side-list a { padding-inline: .75rem; }
.pt-side nav .pt-side-list a:hover { background: rgba(255,255,255,.1); color: #fff; }
.pt-side nav .pt-side-list a:hover i { color: #ff8a4c; }
.pt-side nav .pt-side-list a.pt-latest:hover small { color: #cfc4bb; }
.pt-side nav .pt-side-list a[aria-current="page"] { background: rgba(255,255,255,.12); color: #fff; box-shadow: inset 4px 0 0 var(--pt-orange); }
.pt-side nav .pt-side-list a[aria-current="page"] i { color: #ff8a4c; }
.pt-nav > ul > li > a:hover, .pt-nav > ul > li > div > a:hover { background: var(--pt-cream); color: var(--pt-accent); }
/* Delikatnie inny układ nagłówka (2026-12-03): wyższy pas, większe logo, menu na środku między logo a lupą,
   od 1440 px (gdy jest zapas) większe logo i cienka kreska oddzielająca lupę od menu. */
.pt-header-row { min-height: 5.5rem; }
.pt-nav { margin-inline: auto; }
@media (min-width: 1440px) {
    .pt-logo img { height: 3.5rem; max-width: 240px; }
    .pt-header-row > .flex-none { padding-left: .6rem; border-left: 1px solid var(--pt-line); }
}
/* ── Działania (moduł) — własny układ (2026-12-03) ──────────────────────────────────────────────────────────────
   Lista: duże wiersze naprzemiennie (panel z numerem po jednej stronie, opis po drugiej). Działanie: ciemny pas,
   treść na białej karcie wchodzącej na pas, panel „W skrócie” z prawej, „Inne działania” na dole.
   Kontrast: biały na #1f1b18 ≈ 17:1, #e7ddd5 ≈ 13:1, #ff8a4c ≈ 7,4:1; biały na #b83a07 5,9:1; grafit na #fdeadc ≈ 15:1. */
.pt-acts { list-style: none; margin: 0; padding: 0; display: grid; gap: clamp(2.5rem, 5vw, 4.5rem); }
.pt-act { display: grid; gap: 1.5rem; align-items: center; }
@media (min-width: 900px) {
    .pt-act { grid-template-columns: minmax(0, 5fr) minmax(0, 6fr); gap: 3.5rem; }
    .pt-act:nth-child(even) .pt-act-panel { order: 2; }
}
.pt-act-panel { position: relative; overflow: hidden; aspect-ratio: 16 / 10; border-radius: var(--pt-radius) var(--pt-radius) var(--pt-radius) 0; background: var(--pt-sand); }
.pt-act-1 .pt-act-panel { background: var(--pt-accent); }
.pt-act-2 .pt-act-panel { background: var(--pt-ink); }
.pt-act-0 .pt-act-panel { background: var(--pt-sand); }
.pt-act-panel img { width: 100%; height: 100%; object-fit: cover; }
.pt-act-num { position: absolute; left: 1.5rem; bottom: .5rem; font: 700 clamp(4.5rem, 10vw, 8rem)/1 'Roboto Slab', Georgia, serif; letter-spacing: -.04em; color: #fff; }
.pt-act-0 .pt-act-num { color: var(--pt-accent); }
.pt-act-panel img + .pt-act-num { text-shadow: 0 2px 18px rgba(0,0,0,.45); color: #fff; }
.pt-act-title { margin: 0 0 .9rem; font: 700 clamp(1.6rem, 3vw, 2.25rem)/1.15 'Roboto Slab', Georgia, serif; color: var(--pt-ink); }
.pt-act-title a { color: inherit; text-decoration: none; }
.pt-act-title a:hover { color: var(--pt-accent); text-decoration: underline; text-underline-offset: 4px; }
.pt-act-title a:focus-visible { outline: 3px solid var(--pt-orange); outline-offset: 4px; border-radius: .25rem; }
.pt-act-body > p { margin: 0 0 1.25rem; font-size: 1.05rem; line-height: 1.75; color: var(--pt-text); }
.pt-act-subs { display: flex; flex-wrap: wrap; gap: .5rem; list-style: none; margin: 0 0 1.5rem; padding: 0; }
.pt-act-subs a { display: inline-flex; min-height: 2.5rem; align-items: center; padding: .35rem 1rem; border-radius: 999px; background: var(--pt-sand); color: var(--pt-ink); font-weight: 700; font-size: .9rem; text-decoration: none; }
.pt-act-subs a:hover { background: var(--pt-ink); color: #fff; }
.pt-act-subs a:focus-visible { outline: 3px solid var(--pt-orange); outline-offset: 2px; }

.pt-act-hero { position: relative; overflow: hidden; background: var(--pt-ink); color: #fff; border-top: 6px solid var(--pt-orange); padding-block: 2.25rem 7.5rem; }
.pt-act-hero::after { content: ""; position: absolute; width: 30rem; height: 30rem; right: -10rem; top: -12rem; border-radius: 50%; background: var(--pt-ink-2); pointer-events: none; }
.pt-act-hero .pt-wrap { position: relative; z-index: 1; }
.pt-act-hero .pt-crumbs ol { color: #e7ddd5; }
.pt-act-hero .pt-crumbs a { color: #ff8a4c; }
.pt-act-hero .pt-crumbs li + li::before { color: #a8a29e; }
.pt-act-kicker { margin: 0; font-size: .8rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: #ff8a4c; }
.pt-act-h1 { margin: 0 0 .75rem; max-width: 52rem; font: 700 clamp(2.1rem, 4.6vw, 3.4rem)/1.1 'Roboto Slab', Georgia, serif; color: #fff !important; }
.pt-act-lead { max-width: 48rem; margin: 0; font-size: 1.1rem; line-height: 1.7; color: #e7ddd5; }
.pt-act-hero-in { display: grid; gap: 2rem; align-items: center; }
@media (min-width: 900px) { .pt-act-hero-in.has-photo { grid-template-columns: minmax(0, 1fr) minmax(0, 24rem); gap: 3rem; } }
.pt-act-hero-photo { margin: 0; max-width: 24rem; border-radius: var(--pt-radius) var(--pt-radius) var(--pt-radius) 0; box-shadow: 14px 14px 0 var(--pt-orange); overflow: hidden; aspect-ratio: 3 / 2; }
.pt-act-hero-photo img { display: block; width: 100%; height: 100%; object-fit: cover; }
@media (max-width: 899.98px) { .pt-act-hero-photo { max-width: 20rem; } }
/* Panel listy ze zdjęciem: ciemny gradient u dołu, żeby biały numer był czytelny na każdym zdjęciu. */
.pt-act-panel img + .pt-act-num { text-shadow: none; }
.pt-act-panel:has(img)::after { content: ""; position: absolute; inset: 45% 0 0; background: linear-gradient(to top, rgba(31,27,24,.85), rgba(31,27,24,0)); }
.pt-act-panel:has(img) .pt-act-num { z-index: 1; color: #fff; }
.pt-act-panel:has(img) { box-shadow: 14px 14px 0 var(--pt-sand); }
.pt-act:nth-child(3n+1) .pt-act-panel:has(img) { box-shadow: 14px 14px 0 var(--pt-orange); }
.pt-act:nth-child(3n+2) .pt-act-panel:has(img) { box-shadow: 14px 14px 0 var(--pt-ink); }
.pt-act-grid { position: relative; z-index: 2; display: grid; gap: 1.75rem; margin-top: -5rem; padding-bottom: clamp(3rem, 6vw, 5rem); grid-template-columns: minmax(0, 1fr); }
@media (min-width: 1024px) { .pt-act-grid { grid-template-columns: minmax(0, 1fr) 20rem; align-items: start; } }
.pt-act-main { background: #fff; border: 1px solid var(--pt-line); border-radius: var(--pt-radius); padding: clamp(1.5rem, 4vw, 3rem); box-shadow: 0 24px 50px -36px rgba(31,27,24,.55); }
.pt-act-photo { width: 100%; max-height: 28rem; object-fit: cover; border-radius: 1.25rem; margin-bottom: 2rem; }
.pt-act-aside { display: grid; gap: 1rem; }
@media (min-width: 1024px) { .pt-act-aside { position: sticky; top: 7rem; } }
.pt-act-aside-h { margin: 0; font-size: .8rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: var(--pt-accent); }
@media (min-width: 1024px) { .pt-act-aside-h { min-height: 1.5rem; color: #ff8a4c; } }
.pt-act-box { padding: 1.25rem 1.35rem; border-radius: 1.25rem; background: var(--pt-cream); border: 1px solid var(--pt-line); }
.pt-act-box h2 { margin: 0 0 .6rem; font: 700 1.05rem/1.3 'Roboto Slab', Georgia, serif; color: var(--pt-ink); }
.pt-act-box p { margin: 0; font-size: .95rem; line-height: 1.6; color: var(--pt-text); }
.pt-act-box ul { list-style: none; margin: 0; padding: 0; }
.pt-act-box li + li { border-top: 1px solid var(--pt-line); }
.pt-act-box li a { display: flex; min-height: 2.75rem; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 700; color: var(--pt-ink); text-decoration: none; }
.pt-act-box li a i { color: var(--pt-accent); font-size: .8rem; }
.pt-act-box li a:hover { color: var(--pt-accent); }
.pt-act-box p a { color: var(--pt-accent); font-weight: 700; }
.pt-act-box a:focus-visible { outline: 3px solid var(--pt-orange); outline-offset: 2px; border-radius: .25rem; }
.pt-act-support { background: var(--pt-accent); border-color: var(--pt-accent); }
.pt-act-support h2, .pt-act-support p { color: #fff; }

.pt-act-others { background: var(--pt-sand); padding-block: clamp(2.5rem, 5vw, 4rem); }
.pt-act-others h2 { margin: 0 0 1.25rem; font-size: 1.6rem; color: var(--pt-ink); }
.pt-act-others-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 1rem; }
@media (min-width: 768px) { .pt-act-others-list { grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); } }
.pt-act-others-list a { display: flex; min-height: 5.5rem; align-items: center; gap: 1rem; padding: 1rem 1.35rem; border-radius: 1.25rem; background: #fff; color: var(--pt-ink); text-decoration: none; }
.pt-act-others-list a:hover { background: var(--pt-ink); color: #fff; }
.pt-act-others-list a:hover .pt-act-others-num, .pt-act-others-list a:hover i { color: #ff8a4c; }
.pt-act-others-list a:focus-visible { outline: 3px solid var(--pt-ink); outline-offset: 3px; }
.pt-act-others-num { font: 700 1.9rem/1 'Roboto Slab', Georgia, serif; color: var(--pt-accent); }
.pt-act-others-t { flex: 1 1 auto; font: 700 1.1rem/1.3 'Roboto Slab', Georgia, serif; }
.pt-act-others-list i { color: var(--pt-accent); }
/* ── BIP w szablonie „pietrus” ─────────────────────────────────────────────────────────────────────────────────
   Wspólne widoki BIP (resources/views/bip*) mają własne style poza warstwą CSS — tu nadpisane selektorami z `body`
   (wyższa szczegółowość), żeby BIP wyglądał jak reszta strony: krem, pomarańczowy akcent, szeryfowe nagłówki,
   zaokrąglenia. Kontrast: tekst akcentu #b83a07 na bieli 5,8:1, na kremie 5,5:1; grafit na kremie ≥ 14:1. */
/* Osobny wygląd BIP (2026-12-03): biały wąski nagłówek z logo, ciemny pas z logo BIP na białej plakietce i tytułem,
   a na nim dwie białe karty — menu z danymi podmiotu i treść — wchodzące na pas. Kontrast: biały na #1f1b18 ≈ 17:1,
   #ff8a4c na #1f1b18 ≈ 7,4:1, #e7ddd5 na #1f1b18 ≈ 13:1. */
body .site-header-minimal { border-bottom: 0 !important; }
body .site-header-minimal > div { max-width: var(--pt-wrap) !important; padding: .6rem 1.25rem !important; }
body .site-header-minimal > div > a:last-child { padding: 0 1.1rem !important; border: 2px solid var(--pt-ink); border-radius: 999px; text-decoration: none !important; color: var(--pt-ink) !important; }
body .site-header-minimal > div > a:last-child:hover { background: var(--pt-ink); color: #fff !important; }
body .bip-head { position: relative; overflow: hidden; border-top: 6px solid var(--pt-orange); border-bottom: 0; background: var(--pt-ink); }
body .bip-head::after { content: ""; position: absolute; width: 26rem; height: 26rem; border-radius: 50%; background: var(--pt-ink-2, #2b2622); right: -8rem; top: -10rem; pointer-events: none; }
body .bip-head-in { position: relative; z-index: 1; max-width: var(--pt-wrap); padding: 2.5rem 1.25rem 6.5rem; }
body .bip-head-brand { gap: 1.5rem; }
body .bip-head-brand img { height: 4rem; padding: .7rem 1rem; border-radius: 1.25rem; background: #fff; box-sizing: content-box; }
body .bip-head-k { color: #ff8a4c; letter-spacing: .14em; }
body .bip-head-k a { color: #ff8a4c; }
body .bip-head-k a:hover { color: #fff; }
body .bip-head-t { font-family: 'Roboto Slab', Georgia, serif; font-weight: 700; font-size: clamp(1.6rem, 3.4vw, 2.6rem); color: #fff; }
body .bip-head-s { color: #e7ddd5; font-size: 1.05rem; }
@media (max-width: 639.98px) { body .bip-head-in { padding: 1.75rem 1.25rem 5.5rem; } body .bip-head-brand { flex-direction: column; align-items: flex-start; gap: 1rem; } body .bip-head-brand img { height: 2.5rem; padding: .5rem .75rem; border-radius: .9rem; } body .site-header-minimal > div > a:last-child { font-size: .8rem !important; } }
body .bip-back { border: 2px solid #fff; border-radius: 999px; color: #fff; background: transparent; }
body .bip-back:hover { background: #fff; color: var(--pt-ink); }
body .bip-wrap { max-width: var(--pt-wrap); padding: 0 1.25rem 4rem; gap: 1.75rem; grid-template-columns: minmax(0, 1fr); }
@media (min-width: 1024px) { body .bip-wrap { grid-template-columns: 18rem minmax(0, 1fr); } }
body .bip-wrap > aside, body .bip-wrap > :not(aside) { position: relative; z-index: 2; margin-top: -4.5rem; background: #fff; border: 1px solid var(--pt-line); border-radius: var(--pt-radius); box-shadow: 0 24px 50px -36px rgba(31,27,24,.55); }
body .bip-wrap > :not(aside) { padding: clamp(1.25rem, 3vw, 2.25rem); }
@media (max-width: 1023.98px) { body .bip-wrap > :not(aside) { margin-top: 0; } }
/* Menu BIP jedzie ze stroną (bez pustej lewej kolumny po przewinięciu); dłuższe przewija się w sobie. */
@media (min-width: 1024px) { body .bip-wrap > aside { position: sticky; top: 1.25rem; align-self: start; max-height: calc(100vh - 2.5rem); overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; } }
/* Menu BIP w innym układzie (2026-12-03): bez białej karty — ciemna karta nawigacji (jak pas nagłówka), bieżąca
   pozycja jako biała „pigułka”, nagłówki grup małe pomarańczowe; dane podmiotu w osobnej kremowej karcie pod menu.
   Kontrast: #f3ece6 na #1f1b18 ≈ 15:1, #ff8a4c na #1f1b18 ≈ 7,4:1, grafit na bieli ≈ 17:1. */
body .bip-wrap > aside { padding: 0; background: transparent; border: 0 !important; box-shadow: none; }
@media (min-width: 1024px) { body .bip-wrap > aside { padding-right: 0 !important; } }
body .bm-nav { border-radius: var(--pt-radius); background: var(--pt-ink); color: #f3ece6; box-shadow: 0 0 0 1px rgba(255,255,255,.12), 0 24px 50px -36px rgba(31,27,24,.7); }
body .bm-toggle { color: #fff; }
body .bm-toggle:focus-visible { outline-color: #ff8a4c; }
body .bm-body { padding: .5rem .75rem 1rem; }
body .bm-group-h { margin: 1rem .5rem .4rem; color: #ff8a4c; letter-spacing: .14em; }
body .bm-list > li + li { border-top: 0; }
body .bm-link { margin: 2px 0; border: 0; border-radius: 999px; padding: .5rem .9rem; color: #f3ece6; font-weight: 600; }
body .bm-link i { color: #ff8a4c; }
body .bm-link:hover { background: rgba(255,255,255,.1); color: #fff; }
body .bm-link:focus-visible { outline: 3px solid #ff8a4c; outline-offset: 0; }
body .bm-link[aria-current="page"] { background: #fff; color: var(--pt-ink); font-weight: 800; }
body .bm-link[aria-current="page"] i { color: var(--pt-accent); }
body .bip-wrap > aside [aria-label="Dane identyfikacyjne podmiotu BIP"] { margin-top: 1rem; padding: 1.25rem; border: 1px solid var(--pt-line) !important; border-radius: var(--pt-radius); background: var(--pt-cream); color: var(--pt-ink); }
body .bip-wrap > aside [aria-label="Dane identyfikacyjne podmiotu BIP"] .text-muted { color: var(--pt-muted); }
body .bip-search { border-radius: 1.25rem; background: var(--pt-sand); padding: 1.5rem 1.75rem; }
body .bip-search-label { font-family: 'Roboto Slab', Georgia, serif; font-weight: 700; color: var(--pt-ink); }
body .bip-search-input { border: 2px solid var(--pt-ink); border-radius: 999px; padding: .5rem 1.25rem; }
body .bip-search-btn { border-color: var(--pt-accent); border-radius: 999px; background: var(--pt-accent); }
body .bip-search-btn:hover { border-color: var(--pt-accent-dark); background: var(--pt-accent-dark); }
body .bip-search-hint { color: var(--pt-text); }
body .bip-search-hint a { color: var(--pt-accent); }
body .bip-intro h2, body .bip-intro h3 { font-family: 'Roboto Slab', Georgia, serif; color: var(--pt-ink); }
body .bip-intro li::marker { color: var(--pt-accent); }
body .bip-intro a { color: var(--pt-accent); }
body .bip-h2 { font-family: 'Roboto Slab', Georgia, serif; font-weight: 700; color: var(--pt-ink); }
/* Spis działów i szybkie przejścia (strona startowa BIP bez kafli) w kolorach szablonu. Kontrast: #57534e na bieli 7,6:1. */
body .bip-index { border-top: 3px solid var(--pt-orange); }
body .bip-index > li { border-bottom-color: var(--pt-line); }
body .bip-index a { color: var(--pt-ink); border-radius: .5rem; }
body .bip-index a:hover { background: var(--pt-cream); }
body .bip-index-i { color: var(--pt-accent); }
body .bip-index-t { font-family: 'Roboto Slab', Georgia, serif; }
body .bip-index-n, body .bip-index-a { color: var(--pt-muted); }
body .bip-quick a { color: var(--pt-accent); }
body .bip-quick a:hover { color: var(--pt-ink); }
body .bip-cat { border-bottom: 3px solid var(--pt-orange); font-family: 'Roboto Slab', Georgia, serif; font-size: 1.15rem; font-weight: 700; color: var(--pt-ink); }
body .bip-doc { border: 1px solid var(--pt-line); border-radius: 1rem; }
body .bip-doc:hover, body .bip-doc:focus-within { border-color: var(--pt-accent); background: var(--pt-cream); }
body .bip-doc-t { color: var(--pt-ink); }
body .bip-doc-t:hover { color: var(--pt-accent); }
body .bip-doc-files { border-radius: 999px; background: var(--pt-ink); }
body .bip-doc-s, body .bip-doc-meta { color: var(--pt-text); }
body .bip-tbl th { border-bottom-color: var(--pt-orange); }
body .bip-tbl td { border-bottom-color: var(--pt-line); }
body .bip-tbl tbody tr:hover { background: var(--pt-cream); }
body .bip-tbl a { color: var(--pt-accent); }
</style>
@endonce
