{{--
    Styl szablonu „ready4it” (Fundacja Ready4IT). Mona Sans w szerokiej odmianie w nagłówkach, granat #07102A, pomarańcz
    #FF6A1F oraz róż i mięta z logotypu NextGenIT. Motyw: pierścień z łuków (logo NextGenIT i AGILE pod Wawelem).
    Płasko: bez ramek, cieni i etykiet nad tytułami. Klasy `r4-*` — szablon nie wymaga przebudowy Tailwinda.

    Kontrast (WCAG 1.4.3): granat na pomarańczu 6,5:1; #B93E00 na bieli 5,6:1; #46506B na bieli 8:1, na #F0F3FB 7,2:1;
    #C6CEE6 na granacie 11:1. Biały na pomarańczu (2,8:1) nie występuje. Róż i mięta tylko dekoracyjnie.
--}}
@once
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mona+Sans:wdth,wght@75..125,200..900&display=swap">
<style>
@layer components {
    :root {
        --r4-night: #07102a; --r4-navy: #13214d; --r4-orange: #ff6a1f; --r4-rust: #b93e00; --r4-pink: #ff2e63; --r4-mint: #3df5c8;
        --r4-ink: #0b1228; --r4-text: #2b3350; --r4-muted: #46506b; --r4-soft: #f0f3fb; --r4-dim: #c6cee6; --r4-radius: 1.5rem;
    }
    body { font-family: 'Mona Sans', ui-sans-serif, system-ui, sans-serif; color: var(--r4-text); }
    #main-content h1, #main-content h2, #main-content h3 { font-stretch: 112%; letter-spacing: -.02em; text-wrap: balance; }
    .r4-wrap { width: 100%; max-width: 1320px; margin-inline: auto; padding-inline: 1.25rem; }
    @media (min-width: 768px) { .r4-wrap { padding-inline: 2rem; } }
    .r4-section { padding-block: clamp(4rem, 8vw, 7rem); }
    .r4-soft { background: var(--r4-soft); }
    .r4-title { font-size: clamp(2rem, 4.2vw, 3.4rem); line-height: 1.05; font-weight: 750; color: var(--r4-ink); }
    .r4-intro { margin-top: 1rem; max-width: 38rem; font-size: 1.1rem; line-height: 1.6; color: var(--r4-muted); }
    .r4-scope :is(a, button, summary, input):focus-visible { outline: 3px solid var(--r4-rust); outline-offset: 3px; border-radius: .35rem; }
    .r4-dark :is(a, button, input):focus-visible { outline-color: #fff; }

    .r4-btns { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 2rem; }
    .r4-btn { display: inline-flex; align-items: center; justify-content: center; gap: .6rem; min-height: 3.25rem; padding: .7rem 1.6rem; border-radius: 999px; font-weight: 700; font-size: 1.02rem; text-align: center; text-decoration: none; background: var(--r4-orange); color: var(--r4-night); transition: background-color .15s, color .15s; }
    .r4-btn:hover { background: #fff; }
    .r4-btn-night { background: var(--r4-night); color: #fff; }
    .r4-btn-night:hover { background: var(--r4-navy); color: #fff; }
    .r4-btn-quiet { background: var(--r4-navy); color: #fff; }
    .r4-btn-quiet:hover { background: #fff; color: var(--r4-night); }
    .r4-btn-sm { min-height: 2.6rem; padding: .4rem 1.15rem; font-size: .95rem; }

    /* Nagłówek */
    .r4-header { position: sticky; top: 0; z-index: 40; background: var(--r4-night); color: #fff; }
    .r4-header-row { display: flex; align-items: center; gap: 1.25rem; min-height: 4.75rem; }
    .r4-logo { display: inline-flex; align-items: center; flex: none; color: #fff; text-decoration: none; }
    .r4-logo img { height: 2.5rem; width: auto; max-width: 240px; object-fit: contain; }
    .r4-wordmark { font: 700 1.55rem/1 'Courier New', ui-monospace, monospace; letter-spacing: -.05em; white-space: nowrap; }
    .r4-wordmark b { color: var(--r4-orange); font-weight: 700; }
    .r4-nav { display: none; margin-left: auto; }
    .r4-tools { display: flex; align-items: center; gap: .15rem; margin-left: auto; }
    .r4-tool { min-width: 2.75rem; height: 2.75rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; color: #fff; font-weight: 700; font-size: .9rem; cursor: pointer; }
    .r4-tool:hover, .r4-tool[aria-pressed="true"], .r4-tool[aria-expanded="true"] { background: var(--r4-navy); }
    .r4-tools .r4-btn { margin-left: .5rem; white-space: nowrap; }
    .r4-a11y, .r4-tools .r4-btn { display: none; }
    @media (min-width: 640px) { .r4-a11y { display: flex; } .r4-tools .r4-btn { display: inline-flex; } }
    @media (min-width: 1240px) { .r4-nav { display: block; } .r4-tools { margin-left: .5rem; } .r4-burger, .r4-mobile { display: none !important; } }
    .r4-search { background: var(--r4-navy); padding-block: 1rem; }
    .r4-search form { display: flex; gap: .75rem; }
    .r4-search input { flex: 1; min-width: 0; border: 0; border-radius: 999px; padding: .8rem 1.4rem; font-size: 1.05rem; color: var(--r4-ink); background: #fff; }
    .r4-mobile { background: #fff; color: var(--r4-ink); max-height: calc(100dvh - 4.75rem); overflow-y: auto; padding: .75rem 1.25rem 1.5rem; }
    .r4-mobile .r4-tool { color: var(--r4-ink); }
    .r4-mobile .r4-tool:hover { background: var(--r4-soft); }

    /* Pierścień z łuków */
    .r4-ring { position: absolute; border-radius: 50%; aspect-ratio: 1; pointer-events: none;
        background: conic-gradient(from var(--r4-from, 20deg), var(--r4-mint) 0 38%, transparent 38% 42%, var(--r4-pink) 42% 74%, transparent 74% 78%, var(--r4-orange) 78% 96%, transparent 96%);
        -webkit-mask: radial-gradient(farthest-side, transparent 73%, #000 73.4%); mask: radial-gradient(farthest-side, transparent 73%, #000 73.4%); }
    .r4-ring-mono { background: conic-gradient(from 20deg, currentColor 0 38%, transparent 38% 42%, currentColor 42% 74%, transparent 74% 78%, currentColor 78% 96%, transparent 96%); }

    /* Hero */
    .r4-hero { background: var(--r4-night); color: #fff; overflow: hidden; }
    .r4-hero-grid { display: grid; gap: 3rem; align-items: center; padding-block: clamp(2.5rem, 6vw, 5.5rem); }
    @media (min-width: 960px) { .r4-hero-grid { grid-template-columns: minmax(0, 1.08fr) minmax(0, 1fr); gap: 4rem; } }
    #main-content .r4-hero h1 { font-size: clamp(2.5rem, 5.4vw, 4.9rem); line-height: 1; font-weight: 800; font-stretch: 118%; letter-spacing: -.035em; color: #fff; }
    .r4-hero-text { margin-top: 1.5rem; max-width: 35rem; font-size: clamp(1.08rem, 1.4vw, 1.25rem); line-height: 1.6; color: var(--r4-dim); }
    .r4-hero-media { position: relative; isolation: isolate; }
    .r4-hero-media > img { width: 100%; aspect-ratio: 6 / 5; object-fit: cover; border-radius: var(--r4-radius); }
    .r4-hero-media .r4-ring { z-index: -1; width: 68%; right: -22%; top: -24%; }
    .r4-orbit { position: relative; aspect-ratio: 1; max-width: 33rem; margin-inline: auto; display: grid; place-items: center; }
    .r4-orbit .r4-ring { z-index: 0; inset: 0; width: 100%; right: auto; top: 0; }
    .r4-orbit .r4-ring + .r4-ring { inset: 24%; width: 52%; --r4-from: 200deg; }
    .r4-orbit .r4-wordmark { font-size: clamp(1.5rem, 3vw, 2.4rem); }
    .r4-social { display: flex; flex-wrap: wrap; gap: .4rem; margin: 2rem 0 0 -.7rem; }
    .r4-social a { width: 2.75rem; height: 2.75rem; display: grid; place-items: center; border-radius: 999px; font-size: 1.25rem; color: #fff; }
    .r4-social a:hover { background: var(--r4-navy); }
    @media (prefers-reduced-motion: no-preference) {
        .r4-hero .r4-ring { animation: r4-turn 1.4s cubic-bezier(.2, .8, .2, 1) both; }
        @keyframes r4-turn { from { transform: rotate(-150deg); } }
    }

    /* Pasek najbliższego wydarzenia */
    .r4-next { display: block; background: var(--r4-orange); color: var(--r4-night); text-decoration: none; transition: background-color .15s; }
    .r4-next:hover { background: #ff8547; }
    .r4-next-row { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 2rem; padding-block: 1.35rem; }
    .r4-next time { font-weight: 800; font-stretch: 118%; font-size: clamp(1.35rem, 2.4vw, 1.9rem); letter-spacing: -.02em; }
    .r4-next strong { font-size: 1.15rem; font-weight: 700; }
    .r4-next-go { margin-left: auto; display: inline-flex; gap: .6rem; align-items: center; font-weight: 700; }
    .r4-scope .r4-next:focus-visible { outline-color: var(--r4-night); outline-offset: -5px; }

    /* Projekty: mozaika 7/5 i 5/7, każda karta w kolorze projektu */
    .r4-projects { display: grid; gap: 1.25rem; margin-top: 3rem; }
    .r4-project { position: relative; isolation: isolate; overflow: hidden; display: flex; flex-direction: column; min-height: 22rem; padding: clamp(1.5rem, 3vw, 2.5rem); border-radius: var(--r4-radius); }
    @media (min-width: 860px) {
        .r4-projects { grid-template-columns: repeat(12, minmax(0, 1fr)); }
        .r4-project { grid-column: span 5; min-height: 27rem; }
        .r4-project:nth-child(4n+1), .r4-project:nth-child(4n) { grid-column: span 7; }
        .r4-project:last-child:nth-child(odd) { grid-column: 1 / -1; }
    }
    .r4-project .r4-ring { z-index: -1; width: min(24rem, 80%); right: -5.5rem; top: -7rem; opacity: .2; transition: transform .7s cubic-bezier(.2, .8, .2, 1); }
    .r4-project-img { width: 7rem; height: 7rem; object-fit: cover; border-radius: 1rem; }
    .r4-project-body { margin-top: auto; padding-top: 3rem; max-width: 36rem; }
    #main-content .r4-project h3 { font-size: clamp(1.75rem, 3.1vw, 2.7rem); line-height: 1.05; font-weight: 800; color: inherit; }
    .r4-project h3 a { color: inherit; text-decoration: none; }
    .r4-project h3 a::after { content: ""; position: absolute; inset: 0; border-radius: var(--r4-radius); }
    .r4-project h3 a:focus-visible { outline: 0; }
    .r4-project:has(a:focus-visible) { outline: 3px solid var(--r4-rust); outline-offset: 4px; }
    .r4-project p { margin-top: .9rem; line-height: 1.6; font-size: 1.05rem; }
    .r4-more { display: inline-flex; align-items: center; gap: .6rem; margin-top: 1.4rem; font-weight: 700; }
    .r4-more i, .r4-next-go i, .r4-join i { transition: transform .2s; }
    .r4-project:hover .r4-more i, .r4-next:hover i, .r4-join a:hover i { transform: translateX(.35rem); }
    @media (prefers-reduced-motion: no-preference) { .r4-project:hover .r4-ring { transform: rotate(70deg); } }
    @media (prefers-reduced-motion: reduce) { .r4-more i, .r4-next-go i, .r4-join i, .r4-project .r4-ring { transition: none; } }

    /* Wydarzenia: lista i kalendarz */
    .r4-agenda { display: grid; gap: 2.5rem; margin-top: 2.75rem; }
    @media (min-width: 1000px) { .r4-agenda { grid-template-columns: minmax(0, 1fr) 25rem; gap: 4rem; align-items: start; } .r4-cal { position: sticky; top: 6.5rem; } }
    .r4-agenda-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem 1.5rem; min-height: 2.75rem; }
    #main-content .r4-agenda-title { font-size: 1.35rem; font-weight: 700; color: var(--r4-ink); }
    .r4-textbtn { font-weight: 700; color: var(--r4-rust); cursor: pointer; min-height: 2.75rem; text-underline-offset: 4px; }
    .r4-textbtn:hover { text-decoration: underline; }
    .r4-events { display: grid; gap: .75rem; margin-top: 1rem; }
    .r4-event { position: relative; display: grid; grid-template-columns: 4.75rem minmax(0, 1fr); gap: 1.25rem; align-items: center; padding: 1.4rem 1.5rem; border-radius: 1.25rem; background: #fff; transition: background-color .15s, color .15s; }
    .r4-event-date { text-align: center; line-height: 1.15; color: var(--r4-ink); }
    .r4-event-date b { display: block; font-size: 2.6rem; line-height: 1; font-weight: 800; font-stretch: 118%; letter-spacing: -.04em; }
    .r4-event-date span { font-size: .95rem; font-weight: 600; }
    #main-content .r4-event-title { font-size: 1.3rem; line-height: 1.25; font-weight: 700; letter-spacing: -.01em; color: var(--r4-ink); }
    .r4-event-title a { color: inherit; text-decoration: none; }
    .r4-event-title a::after { content: ""; position: absolute; inset: 0; border-radius: 1.25rem; }
    .r4-event-meta { margin-top: .35rem; color: var(--r4-muted); line-height: 1.5; }
    .r4-status { display: inline-flex; align-items: center; gap: .5rem; margin-top: .35rem; font-weight: 600; color: var(--r4-ink); }
    .r4-status::before { content: ""; width: .6rem; height: .6rem; border-radius: 50%; background: #0a8f5b; }
    .r4-status.is-past::before { background: #6b7389; }
    .r4-event:hover, #main-content .r4-event:hover :is(.r4-event-title, .r4-event-date, .r4-event-meta, .r4-status) { background: var(--r4-night); color: #fff; }
    .r4-empty { margin-top: 1rem; padding: 2rem; border-radius: 1.25rem; background: #fff; line-height: 1.6; }
    .r4-cal { padding: 1.5rem; border-radius: var(--r4-radius); background: #fff; }
    .r4-cal-head { display: flex; align-items: center; justify-content: space-between; }
    .r4-cal-head strong { font-size: 1.15rem; color: var(--r4-ink); }
    .r4-cal-nav { width: 2.75rem; height: 2.75rem; border-radius: 999px; color: var(--r4-ink); cursor: pointer; }
    .r4-cal-nav:hover { background: var(--r4-soft); }
    .r4-cal table { width: 100%; margin-top: .75rem; table-layout: fixed; border-collapse: collapse; text-align: center; }
    .r4-cal th { padding-block: .5rem; font-size: .85rem; font-weight: 600; color: var(--r4-muted); }
    .r4-cal td { padding: .1rem 0; height: 2.95rem; color: var(--r4-text); }
    .r4-day { width: 2.75rem; height: 2.75rem; display: inline-grid; place-items: center; border-radius: 50%; }
    .r4-day.is-today { box-shadow: inset 0 0 0 2px var(--r4-ink); font-weight: 700; }
    button.r4-day { background: var(--r4-orange); color: var(--r4-night); font-weight: 800; cursor: pointer; }
    button.r4-day:hover, button.r4-day[aria-pressed="true"] { background: var(--r4-night); color: #fff; }

    /* Dołącz do nas */
    .r4-join-sec { background: var(--r4-night); color: #fff; }
    .r4-join-sec .r4-title { color: #fff; } .r4-join-sec .r4-intro { color: var(--r4-dim); }
    .r4-join { margin-top: 2.5rem; display: grid; gap: .75rem; }
    .r4-join a { display: grid; gap: .5rem 2rem; align-items: center; padding: 1.75rem clamp(1.25rem, 3vw, 2.25rem); border-radius: 1.25rem; background: var(--r4-navy); color: #fff; text-decoration: none; transition: background-color .15s, color .15s; }
    @media (min-width: 860px) { .r4-join a { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto; } }
    .r4-join strong { font-size: clamp(1.4rem, 2.6vw, 2.1rem); line-height: 1.1; font-weight: 750; font-stretch: 112%; letter-spacing: -.02em; }
    .r4-join span { color: var(--r4-dim); line-height: 1.55; }
    .r4-join a:hover, .r4-join a:hover span { background: var(--r4-orange); color: var(--r4-night); }

    /* Partnerzy */
    .r4-partners { display: grid; grid-template-columns: repeat(auto-fit, minmax(10.5rem, 1fr)); gap: 1rem; margin-top: 2.5rem; }
    .r4-partners > li > * { display: grid; place-items: center; height: 8rem; padding: 1.25rem; border-radius: 1.25rem; background: var(--r4-soft); color: var(--r4-ink); font-weight: 700; line-height: 1.25; text-align: center; text-decoration: none; }
    .r4-partners a:hover { background: #dfe5f5; }
    .r4-partners img { max-height: 4.5rem; max-width: 100%; object-fit: contain; mix-blend-mode: multiply; }

    /* Kontakt */
    .r4-contact { background: var(--r4-orange); color: var(--r4-night); }
    .r4-contact .r4-wrap { display: grid; gap: 2.5rem; align-items: center; }
    @media (min-width: 900px) { .r4-contact .r4-wrap { grid-template-columns: minmax(0, 1fr) auto; } }
    .r4-contact .r4-title { max-width: 46rem; } .r4-contact .r4-intro { color: var(--r4-night); }
    .r4-contact .r4-btn:not(.r4-btn-night) { background: #fff; }
    .r4-contact .r4-btn:not(.r4-btn-night):hover { background: var(--r4-soft); }
    .r4-contact :focus-visible { outline-color: var(--r4-night) !important; }
    .r4-person { display: flex; align-items: center; gap: 1.25rem; }
    .r4-person img, .r4-person-ph { width: 7.5rem; height: 7.5rem; border-radius: 50%; object-fit: cover; flex: none; }
    .r4-person-ph { display: grid; place-items: center; background: var(--r4-night); color: #fff; font-size: 2rem; font-weight: 800; }
    .r4-person strong { display: block; font-size: 1.25rem; } .r4-person a { font-weight: 700; color: inherit; text-decoration: underline; text-underline-offset: 4px; overflow-wrap: anywhere; }

    /* Strona wydarzenia */
    .r4-ev-body { display: grid; gap: 3rem; padding-block: clamp(3rem, 6vw, 5rem); }
    @media (min-width: 1000px) { .r4-ev-body { grid-template-columns: minmax(0, 1fr) 23rem; gap: 5rem; align-items: start; } .r4-facts { position: sticky; top: 6.5rem; } }
    #main-content .r4-hero.is-event h1 { font-size: clamp(2.2rem, 4.6vw, 4rem); }
    .r4-hero-media .r4-datebox { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; }
    .r4-datebox b { font-size: clamp(5rem, 10vw, 8.5rem); line-height: .9; font-weight: 850; font-stretch: 122%; letter-spacing: -.05em; }
    .r4-datebox span { font-size: 1.35rem; font-weight: 600; }
    .r4-facts { padding: 1.75rem; border-radius: var(--r4-radius); background: var(--r4-soft); }
    .r4-facts dt { color: var(--r4-muted); font-size: .95rem; } .r4-facts dd { font-weight: 700; color: var(--r4-ink); line-height: 1.45; overflow-wrap: anywhere; }
    .r4-facts dd + dt { margin-top: 1.1rem; } .r4-facts .r4-btn { width: 100%; margin-top: 1.5rem; }
    .r4-facts .r4-btn:hover { background: var(--r4-night); color: #fff; }
    .r4-prose { max-width: 44rem; font-size: 1.1rem; line-height: 1.7; }
    .r4-prose > * + * { margin-top: 1.1rem; }
    #main-content .r4-prose :is(h2, h3) { color: var(--r4-ink); line-height: 1.15; font-weight: 750; }
    #main-content .r4-prose h2 { font-size: clamp(1.6rem, 2.6vw, 2.1rem); margin-top: 2.75rem; }
    #main-content .r4-prose h3 { font-size: 1.3rem; margin-top: 2rem; }
    #main-content .r4-prose > :first-child { margin-top: 0; }
    .r4-prose ul { list-style: disc; padding-left: 1.3rem; } .r4-prose ol { list-style: decimal; padding-left: 1.5rem; }
    .r4-prose li + li { margin-top: .5rem; } .r4-prose li::marker { color: var(--r4-rust); font-weight: 700; }
    .r4-prose a { color: var(--r4-rust); font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
    .r4-block { margin-top: 3.5rem; max-width: 44rem; }
    #main-content .r4-block > h2 { font-size: clamp(1.6rem, 2.6vw, 2.1rem); font-weight: 750; color: var(--r4-ink); }
    .r4-faq { display: grid; gap: .6rem; margin-top: 1.25rem; }
    .r4-faq details { border-radius: 1rem; background: var(--r4-soft); }
    .r4-faq summary { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 1.1rem 1.4rem; font-weight: 700; color: var(--r4-ink); cursor: pointer; list-style: none; }
    .r4-faq summary::-webkit-details-marker { display: none; }
    .r4-faq summary i { color: var(--r4-rust); transition: transform .2s; } .r4-faq details[open] summary i { transform: rotate(45deg); }
    .r4-faq details > div { padding: 0 1.4rem 1.3rem; line-height: 1.65; white-space: pre-line; }

    /* Stopka */
    .r4-footer { background: var(--r4-night); color: var(--r4-dim); }
    .r4-footer-grid { display: grid; gap: 2.5rem; padding-block: 4rem 3rem; }
    @media (min-width: 640px) { .r4-footer-grid { grid-template-columns: 1fr 1fr; } }
    @media (min-width: 1000px) { .r4-footer-grid { grid-template-columns: 1.6fr 1.1fr 1fr 1fr; } }
    .r4-footer h2 { font-size: 1.05rem; font-weight: 700; color: #fff; margin-bottom: .9rem; }
    .r4-footer ul:not(.r4-social) { display: grid; gap: .3rem; }
    .r4-footer a, .r4-footer-bottom button { color: inherit; text-underline-offset: 4px; } .r4-footer li > a { display: inline-block; padding-block: .25rem; }
    .r4-footer a:hover, .r4-footer-bottom button:hover { color: #fff; text-decoration: underline; }
    .r4-footer .r4-social { margin-top: 1.25rem; } .r4-footer .r4-social a { display: grid; padding: 0; text-decoration: none; color: #fff; }
    .r4-footer address { font-style: normal; line-height: 1.75; }
    .r4-footer-bottom { display: flex; flex-wrap: wrap; gap: .75rem 2rem; justify-content: space-between; padding-bottom: 2rem; font-size: .92rem; }
    .r4-footer-bottom ul { display: flex !important; flex-wrap: wrap; gap: .25rem 1.5rem !important; } .r4-footer-bottom button { cursor: pointer; padding-block: .25rem; }
    .r4-footer-bottom p { width: 100%; }
}
/* Poza warstwą: wspólne partiale mają klasy Tailwinda (uppercase, font-bold, ramki) z warstwy utilities. */
.r4-nav a, .r4-nav button, .r4-mobile nav a, .r4-mobile nav button { text-transform: none !important; letter-spacing: 0 !important; font-weight: 600 !important; }
.r4-nav > ul { gap: 1.5rem !important; }
.r4-nav > ul > li > :is(a, button) { font-size: 1rem; color: #fff; border-color: transparent !important; white-space: nowrap; min-height: 2.75rem; }
.r4-nav > ul > li > :is(a:hover, button:hover, a[aria-current="page"], button[aria-expanded="true"]) { color: var(--r4-orange) !important; text-decoration: none; }
.r4-nav ul ul { border: 0 !important; border-radius: 1rem !important; padding: .6rem !important; }
.r4-nav ul ul a { display: block; padding: .65rem .9rem !important; border: 0 !important; border-radius: .6rem; color: var(--r4-ink) !important; font-size: 1rem; }
.r4-nav ul ul a:hover { background: var(--r4-soft); text-decoration: none !important; }
.r4-news .nlw { --nlw-btn-bg: var(--r4-night); --nlw-btn-hover: var(--r4-navy); --nlw-brand: var(--r4-rust); --nlw-brand-dark: var(--r4-rust); --nlw-accent: var(--r4-orange); --nlw-text: var(--r4-ink); --nlw-muted: var(--r4-muted); --nlw-chip-on: #fff1e8; font-family: inherit; }
html.contrast-bw .r4-ring { display: none; }
</style>
@endonce
