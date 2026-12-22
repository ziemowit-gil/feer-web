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
    .r4-header-row { display: flex; align-items: center; gap: 1.25rem; min-height: 5.25rem; }
    .r4-logo { display: inline-flex; align-items: center; flex: none; color: #fff; text-decoration: none; }
    .r4-logo img { height: 2.5rem; width: auto; max-width: 240px; object-fit: contain; }
    .r4-wordmark { font: 700 1.55rem/1 'Courier New', ui-monospace, monospace; letter-spacing: -.05em; white-space: nowrap; }
    .r4-wordmark b { color: var(--r4-orange); font-weight: 700; }
    .r4-nav { display: none; margin-inline: auto; }
    .r4-tools { display: flex; align-items: center; gap: .15rem; margin-left: auto; }
    .r4-tool { min-width: 2.75rem; height: 2.75rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; color: #fff; font-weight: 700; font-size: .9rem; cursor: pointer; }
    .r4-tool:hover, .r4-tool[aria-pressed="true"], .r4-tool[aria-expanded="true"] { background: var(--r4-navy); }
    .r4-tools .r4-btn { margin-left: .5rem; white-space: nowrap; }
    .r4-tool i { font-size: 1.15rem; }
    .r4-a11y { position: relative; }
    .r4-a11y-panel { position: absolute; right: 0; top: calc(100% + .6rem); width: 15rem; display: grid; gap: .6rem; padding: 1rem; border-radius: 1rem; background: #fff; color: var(--r4-ink); font-weight: 600; }
    .r4-a11y-panel > div { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
    .r4-a11y-panel button { min-height: 2.75rem; border-radius: .6rem; background: var(--r4-soft); color: var(--r4-ink); font-weight: 700; cursor: pointer; }
    .r4-a11y-panel button:hover, .r4-a11y-panel button[aria-pressed="true"] { background: var(--r4-night); color: #fff; }
    .r4-a11y-panel button:focus-visible { outline-color: var(--r4-rust); }
    .r4-a11y, .r4-tools .r4-btn { display: none; }
    @media (min-width: 640px) { .r4-a11y { display: block; } .r4-tools .r4-btn { display: inline-flex; } }
    @media (min-width: 1280px) { .r4-nav { display: block; } .r4-tools { margin-left: 0; } .r4-burger, .r4-mobile { display: none !important; } }
    .r4-search { background: var(--r4-navy); padding-block: 1rem; }
    .r4-search form { display: flex; gap: .75rem; }
    .r4-search input { flex: 1; min-width: 0; border: 0; border-radius: 999px; padding: .8rem 1.4rem; font-size: 1.05rem; color: var(--r4-ink); background: #fff; }
    .r4-mobile { background: #fff; color: var(--r4-ink); max-height: calc(100dvh - 5.25rem); overflow-y: auto; padding: .75rem 1.25rem 1.5rem; }
    .r4-mobile .r4-tool { color: var(--r4-ink); }
    .r4-mobile .r4-tool:hover { background: var(--r4-soft); }

    /* Pierścień z łuków */
    .r4-ring { position: absolute; border-radius: 50%; aspect-ratio: 1; pointer-events: none;
        background: conic-gradient(from var(--r4-from, 20deg), var(--r4-mint) 0 38%, transparent 38% 42%, var(--r4-pink) 42% 74%, transparent 74% 78%, var(--r4-orange) 78% 96%, transparent 96%);
        -webkit-mask: radial-gradient(farthest-side, transparent 73%, #000 73.4%); mask: radial-gradient(farthest-side, transparent 73%, #000 73.4%); }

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

    /* Grafika projektu: kwadrat w kolorze projektu */
    .r4-strip-art, .r4-index-art { position: relative; overflow: hidden; aspect-ratio: 1; border-radius: var(--r4-radius); }
    .r4-strip-art img, .r4-index-art img { width: 100%; height: 100%; object-fit: cover; }
    :is(.r4-strip-art, .r4-index-art) .r4-ring { inset: 14%; }

    /* Projekty na stronie głównej: spis nazw i grafika otwartego */
    .r4-index { display: grid; gap: 4rem; margin-top: 2.5rem; align-items: start; }
    .r4-index-item + .r4-index-item { margin-top: .25rem; }
    .r4-index-item summary { display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; padding-block: .9rem; cursor: pointer; list-style: none; color: var(--r4-muted); transition: color .15s; }
    .r4-index-item summary::-webkit-details-marker { display: none; }
    .r4-index-item[open] summary, .r4-index-item summary:hover { color: var(--r4-ink); }
    #main-content .r4-index-item h3 { font-size: clamp(1.85rem, 4.3vw, 3.6rem); line-height: 1.05; font-weight: 800; letter-spacing: -.035em; color: inherit; }
    .r4-index-item summary i { font-size: 1.4rem; color: var(--r4-rust); transition: transform .2s; }
    .r4-index-item[open] summary i { transform: rotate(45deg); }
    .r4-index-body { padding-block: .25rem 2rem; }
    .r4-index-body p { max-width: 34rem; font-size: 1.15rem; line-height: 1.6; }
    .r4-index-body .r4-btn { margin-top: 1.4rem; }
    .r4-index-inline { width: 100%; max-width: 24rem; aspect-ratio: 1; object-fit: cover; border-radius: 1.25rem; margin-bottom: 1.25rem; }
    .r4-index-stage { display: none; }
    @media (min-width: 960px) {
        .r4-index { grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); }
        .r4-index-inline { display: none; }
        .r4-index-stage { display: grid; position: sticky; top: 6.5rem; }
        .r4-index-art { grid-area: 1 / 1; opacity: 0; transition: opacity .35s; }
        .r4-index-art.is-on { opacity: 1; }
    }
    @media (prefers-reduced-motion: reduce) { .r4-index-art, .r4-index-item summary i { transition: none; } }

    /* Lista projektów: szerokie wiersze, grafika na zmianę po lewej i po prawej */
    .r4-title-xl { font-size: clamp(2.8rem, 7vw, 6rem); font-weight: 800; letter-spacing: -.04em; }
    .r4-strip { position: relative; display: grid; gap: 1.75rem; align-items: center; margin-top: clamp(3rem, 6vw, 5.5rem); }
    @media (min-width: 860px) { .r4-strip { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: clamp(3rem, 6vw, 6rem); } .r4-strip:nth-of-type(even) { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); } .r4-strip:nth-of-type(even) .r4-strip-art { order: 2; } }
    #main-content .r4-strip h2 { font-size: clamp(2rem, 4.4vw, 3.8rem); line-height: 1; font-weight: 800; letter-spacing: -.035em; color: var(--r4-ink); }
    .r4-strip h2 a { color: inherit; text-decoration: none; }
    .r4-strip h2 a::after { content: ""; position: absolute; inset: 0; }
    .r4-strip:hover h2 { color: var(--r4-rust); }
    .r4-strip p { margin-top: 1.25rem; max-width: 36rem; font-size: 1.15rem; line-height: 1.65; }
    .r4-strip .r4-more { color: var(--r4-rust); }

    /* Strona projektu */
    .r4-proj-head { display: grid; gap: 2.5rem; align-items: center; padding-block: clamp(2.5rem, 6vw, 5rem); }
    @media (min-width: 900px) { .r4-proj-head { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); gap: clamp(3rem, 6vw, 6rem); } }
    #main-content .r4-proj-head h1 { font-size: clamp(2.6rem, 6.4vw, 5.6rem); line-height: .98; font-weight: 800; letter-spacing: -.04em; color: var(--r4-ink); }
    .r4-proj-lead { margin-top: 1.5rem; max-width: 38rem; font-size: clamp(1.15rem, 1.6vw, 1.4rem); line-height: 1.5; }
    .r4-proj-head .r4-btn:not(.r4-btn-night):hover { background: var(--r4-night); color: #fff; }
    .r4-keys { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 1.5rem 2.5rem; padding-bottom: 3rem; }
    :is(.r4-keys, .r4-metrics) dt { color: var(--r4-muted); } .r4-keys dd { font-size: 1.15rem; font-weight: 700; color: var(--r4-ink); }
    .r4-rows { padding-block: 1rem clamp(4rem, 8vw, 7rem); display: grid; gap: clamp(3.5rem, 7vw, 6rem); }
    .r4-row { display: grid; gap: 1.25rem; }
    @media (min-width: 900px) { .r4-row { grid-template-columns: minmax(0, 4fr) minmax(0, 8fr); gap: 3rem; } .r4-row > h2 { position: sticky; top: 6.5rem; align-self: start; } }
    #main-content .r4-row > h2 { font-size: clamp(1.6rem, 2.6vw, 2.2rem); line-height: 1.1; font-weight: 750; color: var(--r4-ink); overflow-wrap: break-word; }
    .r4-metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: 2rem; } .r4-metrics > div { display: flex; flex-direction: column-reverse; justify-content: flex-end; }
    .r4-metrics dd { font-size: clamp(2.8rem, 5vw, 4.4rem); line-height: 1; font-weight: 800; font-stretch: 118%; letter-spacing: -.04em; color: var(--r4-ink); }
    .r4-pairs { display: grid; gap: 1.5rem; } .r4-pairs > * { display: grid; gap: .25rem 2rem; line-height: 1.6; }
    @media (min-width: 640px) { .r4-pairs > * { grid-template-columns: 14rem minmax(0, 1fr); } }
    .r4-pairs :is(dt, strong) { font-weight: 700; color: var(--r4-ink); }
    .r4-quotes { display: grid; gap: 2.5rem; } .r4-quotes p { font-size: clamp(1.3rem, 2.2vw, 1.8rem); line-height: 1.35; font-weight: 600; color: var(--r4-ink); } .r4-quotes footer { margin-top: .75rem; color: var(--r4-muted); }
    .r4-linklist { display: grid; gap: .5rem; } .r4-linklist a { display: inline-flex; gap: .75rem; align-items: center; min-height: 2.75rem; font-size: 1.25rem; font-weight: 700; color: var(--r4-ink); text-decoration: none; }
    .r4-linklist a:hover { color: var(--r4-rust); text-decoration: underline; text-underline-offset: 5px; }
    .r4-nextproj { display: block; background: var(--r4-soft); color: var(--r4-ink); text-decoration: none; transition: background-color .15s, color .15s; }
    .r4-nextproj:hover { background: var(--r4-orange); color: var(--r4-night); }
    .r4-nextproj .r4-wrap { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 2rem; padding-block: clamp(2.5rem, 5vw, 4rem); }
    .r4-nextproj .r4-wrap > span { width: 100%; font-weight: 600; } .r4-nextproj strong { font-size: clamp(1.9rem, 5vw, 4rem); line-height: 1; font-weight: 800; font-stretch: 112%; letter-spacing: -.035em; } .r4-nextproj i { font-size: 2rem; margin-left: auto; }
    .r4-scope .r4-nextproj:focus-visible { outline-offset: -5px; }
    .r4-more { display: inline-flex; align-items: center; gap: .6rem; margin-top: 1.4rem; font-weight: 700; }
    .r4-more i, .r4-next-go i, .r4-join i { transition: transform .2s; }
    .r4-strip:hover .r4-more i, .r4-next:hover i, .r4-join a:hover i { transform: translateX(.35rem); }
    @media (prefers-reduced-motion: reduce) { .r4-more i, .r4-next-go i, .r4-join i { transition: none; } }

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

    /* Newsletter */
    .r4-news { background: var(--r4-night); color: #fff; position: relative; overflow: hidden; }
    .r4-news-grid { position: relative; display: grid; gap: 2.5rem; }
    @media (min-width: 960px) { .r4-news.is-band .r4-news-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 5rem; align-items: center; } }
    .r4-news:not(.is-band) { border-radius: var(--r4-radius); }
    .r4-news:not(.is-band) .r4-news-grid { padding: clamp(1.5rem, 4vw, 2.5rem); }
    .r4-news > .r4-ring { width: 34rem; left: -17rem; bottom: -21rem; }
    .r4-news .r4-title { color: #fff; }
    .r4-news .r4-intro { color: var(--r4-dim); font-size: 1.2rem; }
    .r4-news-list { margin-top: 1.5rem; display: grid; gap: .5rem; list-style: disc; padding-left: 1.2rem; color: var(--r4-dim); }
    .r4-news-list ::marker { color: var(--r4-orange); }
    .r4-news-form { display: grid; gap: 1.35rem; }
    .r4-news [hidden] { display: none; }
    .r4-news-label { display: block; margin-bottom: .5rem; font-weight: 700; }
    .r4-news-label span { font-weight: 400; color: var(--r4-dim); }
    .r4-field { width: 100%; min-height: 3.5rem; padding: .75rem 1.5rem; border: 2px solid transparent; border-radius: 999px; background: #fff; color: var(--r4-ink); font-size: 1.1rem; }
    .r4-news .r4-field:focus { outline: 3px solid var(--r4-orange); outline-offset: 3px; box-shadow: none; }
    .r4-field[aria-invalid="true"] { border-color: #c81e1e; }
    .r4-news-check { display: grid; grid-template-columns: 1.6rem 1fr; gap: .9rem; align-items: start; line-height: 1.5; color: var(--r4-dim); cursor: pointer; }
    .r4-news-check a { color: #fff; text-decoration: underline; text-underline-offset: 3px; }
    .r4-news-check input { width: 1.6rem; height: 1.6rem; border: 0; border-radius: .4rem; }
    .r4-news-check input:checked { background-color: var(--r4-rust); }
    .r4-news-topics { border: 0; padding: 0; margin: 0; display: grid; gap: .6rem; }
    .r4-news-err { margin-top: .5rem; font-weight: 700; color: #ffc2b0; }
    .r4-news-quiz { display: grid; gap: .5rem 1.25rem; }
    @media (min-width: 560px) { .r4-news-quiz { grid-template-columns: minmax(0, 1fr) 8rem; align-items: center; } .r4-news-quiz .r4-news-label { margin: 0; } .r4-news-quiz .r4-news-err { grid-column: 1 / -1; margin: 0; } }
    .r4-news .nlw__hp { position: absolute; left: -10000px; }
    .r4-news .nlw__status:not(:empty) { padding: 1.1rem 1.4rem; border-radius: 1rem; background: #fff; color: var(--r4-ink); font-weight: 700; line-height: 1.5; }
    .r4-news.is-band .r4-news-faq { grid-column: 1 / -1; }
    .r4-news-faq summary { cursor: pointer; padding-block: .6rem; font-weight: 700; }
    .r4-news-faq p { color: var(--r4-dim); line-height: 1.6; padding-bottom: .75rem; }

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

    /* Meetup: program i zapisy (modules/Ready4IT_Meetupy) */
    .r4-talks { margin-top: 1.75rem; display: grid; gap: 2.25rem; line-height: 1.65; }
    .r4-talks > li { display: grid; gap: .35rem 1.5rem; }
    @media (min-width: 640px) { .r4-talks > li { grid-template-columns: 8.5rem minmax(0, 1fr); } }
    .r4-talk-when { color: var(--r4-muted); }
    .r4-talk-when strong { display: block; font-size: 1.5rem; line-height: 1.2; font-weight: 800; font-stretch: 112%; color: var(--r4-ink); }
    #main-content .r4-talks h3 { font-size: 1.3rem; line-height: 1.25; font-weight: 700; color: var(--r4-ink); }
    .r4-talk-who { margin-block: .3rem .5rem; font-weight: 600; }
    .r4-talk-who a { color: var(--r4-rust); text-decoration: underline; text-underline-offset: 3px; }
    .r4-signup { margin-top: 3.5rem; max-width: 44rem; padding: clamp(1.5rem, 4vw, 2.75rem); border-radius: var(--r4-radius); background: var(--r4-soft); }
    #main-content .r4-signup h2 { font-size: clamp(1.9rem, 3.4vw, 2.8rem); line-height: 1; font-weight: 800; color: var(--r4-ink); }
    .r4-signup-lead { margin-top: .9rem; font-size: 1.1rem; line-height: 1.55; }
    .r4-signup-note { margin-top: .9rem; font-size: 1.15rem; line-height: 1.55; font-weight: 600; color: var(--r4-ink); }
    .r4-signup form { display: grid; gap: 1.35rem; margin-top: 1.75rem; }
    .r4-signup form > div > label:not(.r4-signup-check) { display: block; margin-bottom: .45rem; font-weight: 700; color: var(--r4-ink); }
    .r4-signup label span { font-weight: 400; }
    .r4-signup .r4-field { border-color: #6b7389; }
    .r4-signup .r4-field[aria-invalid="true"] { border-color: #b3261e; }
    .r4-signup textarea.r4-field { border-radius: 1.25rem; }
    .r4-signup .r4-field:focus { border-color: var(--r4-ink); outline: 3px solid var(--r4-rust); outline-offset: 2px; box-shadow: none; }
    .r4-signup-hint { margin-top: .4rem; color: var(--r4-muted); }
    .r4-signup-err { margin-top: .45rem; font-weight: 700; color: #b3261e; }
    .r4-signup-check { display: grid; grid-template-columns: 1.6rem 1fr; gap: .9rem; align-items: start; line-height: 1.5; cursor: pointer; }
    .r4-signup-check input { width: 1.6rem; height: 1.6rem; border: 2px solid #6b7389; border-radius: .4rem; }
    .r4-signup-check input:checked { background-color: var(--r4-rust); border-color: var(--r4-rust); }
    .r4-signup-check a { color: var(--r4-rust); font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
    .r4-signup .r4-btn { justify-self: start; }
    .r4-signup .r4-btn:hover { background: var(--r4-night); color: #fff; }

    /* Podstrony: menu działu po lewej, treść po prawej */
    .r4-page { padding-block: clamp(2rem, 4vw, 3.5rem) clamp(4rem, 8vw, 7rem); }
    .r4-page-grid { display: grid; gap: 2.5rem; }
    .r4-page article { max-width: 50rem; }
    @media (min-width: 900px) { .r4-page-grid { grid-template-columns: 19rem minmax(0, 1fr); gap: clamp(3rem, 6vw, 6rem); align-items: start; } .r4-page-grid > aside { order: -1; } }
    #main-content .r4-page h1 { font-size: clamp(2.3rem, 5vw, 4.2rem); line-height: 1; font-weight: 800; letter-spacing: -.035em; color: var(--r4-ink); }
    .r4-side { position: relative; isolation: isolate; overflow: hidden; padding: 1.75rem 1.1rem 1.25rem; border-radius: var(--r4-radius); background: var(--r4-night); color: #fff; }
    .r4-side > .r4-ring { z-index: -1; width: 8rem; right: -4rem; top: -4rem; }
    .r4-side-title { padding: 0 3.5rem 1.1rem .9rem; font-size: 1.5rem; line-height: 1.1; font-weight: 800; font-stretch: 112%; letter-spacing: -.02em; }
    .r4-side-title a { color: inherit; text-decoration: none; text-underline-offset: 5px; }
    .r4-side-title a:hover { text-decoration: underline; }
    .r4-side ul { display: grid; gap: .25rem; }
    .r4-side ul ul { margin-top: .25rem; padding-left: .9rem; }
    .r4-side li > a { display: flex; align-items: center; min-height: 2.9rem; padding: .55rem 1.1rem; border-radius: 1.45rem; font-weight: 600; line-height: 1.3; color: #fff; text-decoration: none; transition: background-color .15s; }
    .r4-side li > a:hover { background: #26397a; }
    .r4-side li > a[aria-current="page"] { background: #fff; color: var(--r4-night); font-weight: 700; }
    .r4-side-group { padding: .9rem 1.1rem .25rem; font-weight: 700; color: var(--r4-dim); }

    /* Mapa strony */
    .r4-map .r4-rows { padding-block: clamp(3rem, 6vw, 5rem) 0; gap: clamp(2.5rem, 5vw, 4rem); }
    .r4-map-search { margin-top: 2rem; max-width: 36rem; }
    .r4-map-search label { display: block; margin-bottom: .5rem; font-weight: 700; color: var(--r4-ink); }
    .r4-map-search .r4-field { border-color: #6b7389; }
    .r4-map-search .r4-field:focus { border-color: var(--r4-ink); outline: 3px solid var(--r4-rust); outline-offset: 2px; box-shadow: none; }
    .r4-map-search p { margin-top: .6rem; color: var(--r4-muted); }
    .r4-map-list { display: grid; gap: .35rem 2.5rem; align-items: start; }
    @media (min-width: 640px) { .r4-map-list { grid-template-columns: 1fr 1fr; } }
    .r4-map-list > li > a { display: inline-block; padding-block: .4rem; font-size: 1.2rem; font-weight: 700; line-height: 1.35; color: var(--r4-ink); text-decoration: none; text-underline-offset: 5px; }
    .r4-map-list > li > a:hover { color: var(--r4-rust); text-decoration: underline; }
    .r4-map-list > li > span { display: block; color: var(--r4-muted); }

    /* Cookies: karta w rogu; oba przyciski jednakowe (odmowa tak łatwa jak zgoda) */
    .r4-cookies { position: fixed; z-index: 150; left: 1.25rem; bottom: 1.25rem; width: min(27rem, calc(100vw - 2.5rem)); max-height: calc(100dvh - 2.5rem); overflow: auto; border-radius: var(--r4-radius); background: var(--r4-navy); color: #fff; box-shadow: 0 1.5rem 3.5rem -1rem rgba(7, 16, 42, .6); }
    .r4-cookies-in { display: grid; gap: 1.25rem; padding: 1.6rem 1.6rem 1.5rem; line-height: 1.55; }
    .r4-cookies-title { margin-bottom: .4rem; font-size: 1.4rem; line-height: 1.1; font-weight: 800; font-stretch: 112%; letter-spacing: -.02em; }
    .r4-cookies a { color: #fff; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
    .r4-cookies [data-cookie-status] { margin-top: .75rem; font-weight: 700; }
    .r4-cookies-btns { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; }
    .r4-cookies-btns .r4-btn { min-height: 2.9rem; padding-inline: 1rem; cursor: pointer; }

    /* Kontakt */
    .r4-contact-head { position: relative; isolation: isolate; }
    .r4-contact-head .r4-wrap { padding-block: clamp(3.5rem, 8vw, 6.5rem); }
    .r4-contact-head > .r4-ring { z-index: -1; width: min(34rem, 90vw); right: -9rem; top: -11rem; }
    .r4-contact-grid { display: grid; gap: 3rem; padding-block: clamp(3rem, 7vw, 6rem); }
    @media (min-width: 960px) { .r4-contact-grid { grid-template-columns: minmax(0, 1fr) 24rem; gap: clamp(3rem, 6vw, 6rem); align-items: start; } .r4-contact-side { position: sticky; top: 6.75rem; } }
    .r4-contact-side { padding: 2rem; border-radius: var(--r4-radius); background: var(--r4-night); color: #fff; }
    .r4-contact-side .r4-person { margin-bottom: 1.75rem; line-height: 1.45; }
    .r4-contact-side .r4-person img { width: 5.5rem; height: 5.5rem; }
    #main-content .r4-contact-side h2 { font-size: 1.4rem; line-height: 1.15; font-weight: 800; }
    .r4-contact-side dl { margin-top: 1.1rem; }
    .r4-contact-side dt { color: var(--r4-dim); font-size: .95rem; }
    .r4-contact-side dd { margin-bottom: .9rem; font-weight: 600; line-height: 1.45; overflow-wrap: anywhere; }
    .r4-contact-side dd a { text-decoration: underline; text-underline-offset: 4px; }
    .r4-contact-side .r4-social { margin-top: .5rem; }
    .r4-contact-more { display: grid; gap: 1.5rem; padding-bottom: clamp(4rem, 8vw, 7rem); }
    .r4-contact-more:not(:has(*)) { display: none; }

    /* ReadyTeam (modules/Ready4IT_ReadyTeam) */
    .r4-team { display: grid; gap: clamp(4rem, 8vw, 7rem); padding-block: clamp(3.5rem, 7vw, 6rem) clamp(4rem, 8vw, 7rem); }
    .r4-team > section { scroll-margin-top: 7rem; }
    .r4-team-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(17rem, 100%), 1fr)); gap: 3rem 2rem; align-items: start; margin-top: 2.25rem; }
    .r4-team-grid > li > img, .r4-team-ph { width: 100%; height: auto; aspect-ratio: 1; object-fit: cover; border-radius: var(--r4-radius); }
    .r4-team-ph { display: grid; place-items: center; background: var(--r4-night); color: #fff; font-size: 4rem; font-weight: 800; font-stretch: 118%; }
    #main-content .r4-team-grid h3 { margin-top: 1.1rem; font-size: 1.5rem; line-height: 1.15; font-weight: 750; color: var(--r4-ink); }
    .r4-team-role { margin-top: .3rem; line-height: 1.45; color: var(--r4-muted); }
    .r4-team-grid summary { display: inline-flex; align-items: center; gap: .6rem; min-height: 2.75rem; margin-top: .35rem; font-weight: 700; color: var(--r4-rust); cursor: pointer; list-style: none; }
    .r4-team-grid summary::-webkit-details-marker { display: none; }
    .r4-team-grid summary:hover > span { text-decoration: underline; text-underline-offset: 4px; }
    .r4-team-grid summary i { transition: transform .2s; }
    .r4-team-grid details[open] summary i { transform: rotate(45deg); }
    .r4-team-grid details p { padding-bottom: .75rem; line-height: 1.65; white-space: pre-line; }
    .r4-team-in { display: inline-flex; align-items: center; gap: .5rem; min-height: 2.75rem; font-weight: 700; color: var(--r4-ink); text-decoration: none; }
    .r4-team-in:hover { text-decoration: underline; text-underline-offset: 4px; }
    @media (prefers-reduced-motion: reduce) { .r4-team-grid summary i { transition: none; } }

    /* Strona wydarzeń */
    .r4-evs-next { margin-top: 2.25rem; }
    .r4-evs-when { font-size: clamp(1.4rem, 2.4vw, 1.9rem); line-height: 1.1; font-weight: 800; font-stretch: 118%; letter-spacing: -.02em; color: var(--r4-orange); }
    #main-content .r4-evs-next h2 { margin-top: .5rem; font-size: clamp(1.7rem, 3.2vw, 2.7rem); line-height: 1.08; font-weight: 750; color: #fff; }
    .r4-evs-next .r4-hero-text { margin-top: 1rem; }
    .r4-evs-place { margin-top: .9rem; font-weight: 600; }
    .r4-evs-next .r4-status { color: #fff; }
    .r4-evs-next .r4-status::before { background: var(--r4-mint); }
    .r4-evs { display: grid; gap: 2.5rem; padding-block: clamp(3.5rem, 7vw, 6rem); }
    @media (min-width: 1000px) { .r4-evs { grid-template-columns: 22rem minmax(0, 1fr); gap: clamp(3rem, 6vw, 6rem); align-items: start; } .r4-evs-side { position: sticky; top: 6.75rem; } }
    .r4-evs-side .r4-cal { position: static; padding: 1.35rem; background: var(--r4-night); color: #fff; }
    .r4-evs-side .r4-cal :is(strong, td, .r4-cal-nav) { color: #fff; }
    .r4-evs-side .r4-cal th { color: var(--r4-dim); }
    .r4-evs-side .r4-cal-nav:hover { background: var(--r4-navy); }
    .r4-evs-side .r4-day { width: 2.5rem; height: 2.5rem; }
    .r4-evs-side .r4-day.is-today { box-shadow: inset 0 0 0 2px #fff; }
    .r4-evs-side button.r4-day:hover, .r4-evs-side button.r4-day[aria-pressed="true"] { background: #fff; color: var(--r4-night); }
    .r4-evs-side :focus-visible { outline-color: #fff !important; }
    .r4-evs-filter { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1.5rem; }
    .r4-evs-filter button { min-height: 2.75rem; padding: .4rem 1.15rem; border-radius: 999px; background: var(--r4-soft); color: var(--r4-ink); font-weight: 700; cursor: pointer; }
    .r4-evs-filter button:hover { background: #dfe5f5; }
    .r4-evs-filter button[aria-pressed="true"] { background: var(--r4-night); color: #fff; }
    .r4-evs-list { display: grid; gap: .5rem; margin: 1.5rem -1.25rem 0; }
    .r4-evs-list > li { position: relative; display: grid; grid-template-columns: 6rem minmax(0, 1fr) auto; gap: .5rem 1.75rem; align-items: center; padding: 1.5rem 1.25rem; border-radius: 1.25rem; transition: background-color .15s; }
    .r4-evs-list > li:hover { background: var(--r4-soft); }
    .r4-evs-list time { align-self: start; line-height: 1.2; color: var(--r4-ink); }
    .r4-evs-list time b { display: block; font-size: 3.6rem; line-height: .95; font-weight: 800; font-stretch: 118%; letter-spacing: -.05em; }
    .r4-evs-list time span { font-weight: 600; }
    #main-content .r4-evs-list h3 { font-size: clamp(1.4rem, 2.4vw, 1.95rem); line-height: 1.12; font-weight: 750; color: var(--r4-ink); }
    :is(.r4-evs-list, .r4-evs-past) h3 a { color: inherit; text-decoration: none; }
    :is(.r4-evs-list, .r4-evs-past) h3 a::after { content: ""; position: absolute; inset: 0; border-radius: 1.25rem; }
    :is(.r4-evs-list, .r4-evs-past) li:hover h3 { color: var(--r4-rust); }
    .r4-evs-list p { margin-top: .5rem; line-height: 1.55; }
    .r4-evs-meta { font-weight: 600; color: var(--r4-ink); }
    .r4-evs-list > li > i { font-size: 1.4rem; color: var(--r4-rust); transition: transform .2s; }
    .r4-evs-list > li:hover > i { transform: translateX(.35rem); }
    @media (max-width: 640px) { .r4-evs-list > li { grid-template-columns: 1fr; } .r4-evs-list > li > i { display: none; } .r4-evs-list time { display: flex; align-items: baseline; gap: .6rem; } }
    @media (prefers-reduced-motion: reduce) { .r4-evs-list > li > i { transition: none; } }
    .r4-evs-none { margin-top: 1.5rem; font-size: 1.15rem; line-height: 1.6; }
    .r4-evs-past { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(20rem, 100%), 1fr)); gap: 2.5rem 2rem; margin-top: 2.25rem; }
    .r4-evs-past > li { position: relative; }
    .r4-evs-cover { position: relative; overflow: hidden; display: grid; place-items: center; aspect-ratio: 1.91; border-radius: 1.25rem; background: var(--r4-night); color: #fff; }
    .r4-evs-cover img { width: 100%; height: 100%; object-fit: cover; }
    .r4-evs-cover b { font-size: 2.8rem; font-weight: 800; font-stretch: 118%; letter-spacing: -.04em; }
    .r4-evs-cover .r4-ring { width: 60%; right: -14%; top: -30%; }
    #main-content .r4-evs-past h3 { margin-top: 1.1rem; font-size: 1.4rem; line-height: 1.2; font-weight: 750; color: var(--r4-ink); }
    .r4-evs-past p { margin-top: .3rem; color: var(--r4-muted); }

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
.r4-news [hidden], .r4-cookies[hidden], .r4-cookies [hidden] { display: none !important; }
/* Formularze z kreatora (formularz/_embed) i formularz kontaktowy: pola jak w newsletterze. Poza warstwą, bo pola mają klasy Tailwinda. */
.r4-form { max-width: 46rem; }
/* Kroki i pola warunkowe chowa skrypt atrybutem hidden. */
.r4-form [hidden] { display: none !important; }
.r4-form form > * + * { margin-top: 1.5rem !important; }
.r4-form form label:not(:has(input)), .r4-form legend { font-size: 1.02rem !important; font-weight: 700; color: var(--r4-ink); }
.r4-form input[type="checkbox"] + label { font-weight: 400 !important; line-height: 1.5; }
.r4-form .text-xs, .r4-form form .text-sm { font-size: .97rem !important; line-height: 1.5; }
.r4-form :is(input:not([type="checkbox"], [type="radio"], [type="hidden"], [type="file"]), select, textarea) { width: 100% !important; min-height: 3.4rem; padding: .75rem 1.4rem; border: 2px solid #6b7389 !important; border-radius: 999px !important; background-color: #fff; color: var(--r4-ink); font-size: 1.08rem !important; }
.r4-form select { padding-right: 3rem; }
.r4-form textarea { min-height: 10rem; border-radius: 1.4rem !important; }
.r4-form [id^="spam-answer"]:is(input) { max-width: 9rem; }
.r4-form :is(input, select, textarea):focus { border-color: var(--r4-ink) !important; outline: 3px solid var(--r4-rust) !important; outline-offset: 2px; box-shadow: none !important; }
.r4-form [aria-invalid="true"] { border-color: #b3261e !important; background-color: #fff5f4; }
.r4-form :is(input[type="checkbox"], input[type="radio"]) { flex: none; width: 1.6rem !important; height: 1.6rem !important; margin-top: 0 !important; margin-right: .35rem; border: 2px solid #6b7389; }
.r4-form input[type="checkbox"] { border-radius: .4rem; }
.r4-form :is(input[type="checkbox"], input[type="radio"]):checked { background-color: var(--r4-rust) !important; border-color: var(--r4-rust); }
.r4-form form a:not([class*="bg-"]) { color: var(--r4-rust); font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
.r4-form button[type="submit"] { display: inline-flex; align-items: center; justify-content: center; gap: .6rem; width: auto !important; min-height: 3.4rem; padding: .7rem 2rem; border: 0; border-radius: 999px !important; background: var(--r4-orange) !important; color: var(--r4-night) !important; font-size: 1.08rem !important; font-weight: 700; cursor: pointer; }
.r4-form button[type="submit"]:hover { background: var(--r4-night) !important; color: #fff !important; }
.r4-form button[type="submit"]:focus-visible { outline: 3px solid var(--r4-rust); outline-offset: 3px; }
/* Prośba o powiadomienia czeka na decyzję o cookies, żeby okienka się nie zasłaniały. */
.r4-cookies:not([hidden]) ~ #push-prompt { display: none; }
/* Poza warstwą: app.css ustawia krój nagłówków bez warstwy (h1–h6 → --font-heading). */
:root { --font-heading: 'Mona Sans', ui-sans-serif, system-ui, sans-serif; }
h1, h2, h3, h4 { font-family: 'Mona Sans', ui-sans-serif, system-ui, sans-serif; }
/* Poza warstwą: wspólne partiale mają klasy Tailwinda (uppercase, font-bold, ramki) z warstwy utilities. */
.r4-nav a, .r4-nav button, .r4-mobile nav a, .r4-mobile nav button { text-transform: none !important; letter-spacing: 0 !important; font-weight: 600 !important; }
.r4-nav > ul { gap: .15rem !important; padding: .35rem; border-radius: 999px; background: var(--r4-navy); }
.r4-nav > ul > li > :is(a, button) { display: flex; align-items: center; gap: .45rem; min-height: 2.75rem; padding: .35rem 1.05rem !important; border: 0 !important; border-radius: 999px; font-size: 1rem; line-height: 1.2; color: #fff; white-space: nowrap; }
.r4-nav > ul > li > :is(a, button):hover, .r4-nav > ul > li > button[aria-expanded="true"] { background: #26397a; color: #fff !important; text-decoration: none; }
.r4-nav > ul > li > a[aria-current="page"], .r4-nav > ul > li > button.border-white:not([aria-expanded="true"]) { background: #fff; color: var(--r4-night) !important; }
.r4-nav > ul > li > button i { transition: transform .2s; }
.r4-nav > ul > li > button[aria-expanded="true"] i { transform: rotate(180deg); }
.r4-nav ul ul { width: 17rem !important; margin-top: .7rem !important; border: 0 !important; border-radius: 1.25rem !important; padding: .6rem !important; box-shadow: 0 1.25rem 2.5rem -1rem rgba(7, 16, 42, .45); }
/* Niewidoczny mostek między przyciskiem a panelem, żeby podmenu nie znikało w drodze kursora. */
.r4-nav ul ul::before { content: ""; position: absolute; left: 0; right: 0; top: -.8rem; height: .8rem; }
.r4-nav ul ul a { display: block; padding: .65rem .9rem !important; border: 0 !important; border-radius: .6rem; color: var(--r4-ink) !important; font-size: 1rem; }
.r4-nav ul ul a:hover, .r4-nav ul ul a[aria-current="page"] { background: var(--r4-soft); text-decoration: none !important; }
.r4-crumbs { padding-top: 1.5rem; font-size: .95rem; color: var(--r4-muted); }
.r4-crumbs ol { display: flex; flex-wrap: wrap; align-items: center; gap: .15rem .6rem; }
.r4-crumbs li { display: flex; align-items: center; gap: .6rem; }
.r4-crumbs a { display: inline-flex; align-items: center; min-height: 2rem; color: inherit; text-underline-offset: 4px; }
.r4-crumbs a:hover { color: var(--r4-rust); text-decoration: underline; }
.r4-crumbs [aria-current] { font-weight: 700; color: var(--r4-ink); }
.r4-crumbs i { font-size: .65rem; }
/* Strona /newsletter: wspólny układ w kolorach i kroju Ready4IT (wyższa swoistość niż style modułu). */
body .nls { --ink: var(--r4-ink); --muted: var(--r4-muted); --brand: var(--r4-rust); --brand-dark: var(--r4-rust); --brand-deep: var(--r4-night); --tint: var(--r4-soft); --soft: var(--r4-soft); font-family: inherit; }
body .nls .nls-title { font-size: clamp(2.6rem, 6vw, 5rem); font-weight: 800; line-height: 1; letter-spacing: -.04em; }
body .nls .nls-eyebrow { display: none; }
body .nls .nls-panel { border-radius: var(--r4-radius); }
body .nls .nls-input { border-radius: 999px; padding-inline: 1.4rem; }
/* Podstrony na mapie: samo wcięcie, bez kreski ze wspólnego partiala. */
.r4-map-list ul { border: 0 !important; margin: 0 0 .5rem !important; padding-left: 1.25rem !important; }
.r4-map-list ul a { text-decoration: none; }
.r4-map-list ul a:hover { text-decoration: underline; }
.r4-map [hidden] { display: none !important; }
html.contrast-bw .r4-ring { display: none; }
</style>
@endonce
