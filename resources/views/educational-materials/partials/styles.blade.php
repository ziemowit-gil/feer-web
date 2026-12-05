{{-- Style kart materiałów (strona /materialy i lista [materialy] w treści) — wbudowane, bo push nie buduje Tailwinda. --}}
<style>
    /* Materiały FEER — style wbudowane (push na produkcję nie buduje Tailwinda). Płasko: bez ramek, cieni i etykiet. */
    /* Nagłówek strony /materialy: brand-light, H1 i wstęp po lewej, kafelek z informacją o archiwum po prawej. */
    .mat-hero { background: var(--color-brand-light, #e8f0ff); padding: 1.5rem 0; }
    @media (min-width: 768px) { .mat-hero { padding: 2rem 0; } }
    .mat-hero-grid { display: grid; gap: 1rem; align-items: start; }
    @media (min-width: 1024px) { .mat-hero-grid { grid-template-columns: minmax(0, 1fr) 20rem; gap: 3rem; } }
    .mat-hero-title { margin: 0; font-family: var(--font-heading); font-size: clamp(1.75rem, 4vw, 2.5rem); font-weight: 800; line-height: 1.1; letter-spacing: -.01em; color: var(--color-ink, #1a1a1a); }
    .mat-hero-intro { max-width: 44rem; margin-top: .5rem; font-size: 1rem; line-height: 1.6; color: var(--color-ink, #1a1a1a); }
    .mat-hero-intro p { margin: 0 0 .75rem; }
    .mat-hero-intro p:last-child { margin-bottom: 0; }
    .mat-hero-intro a { color: var(--color-brand-dark, #1752bf); text-decoration: underline; text-underline-offset: 3px; }
    .mat-hero-note { padding: .75rem 1rem; border-radius: .5rem; background: #fff; font-size: .875rem; line-height: 1.55; color: var(--color-ink, #1a1a1a); }
    .mat-hero-note-h { display: flex; gap: .5rem; align-items: center; min-height: 1.75rem; margin: 0; font-family: var(--font-heading); font-size: .9375rem; font-weight: 800; cursor: pointer; list-style: none; }
    .mat-hero-note-h::-webkit-details-marker { display: none; }
    .mat-hero-note-chev { margin-left: auto; font-size: .75rem; color: var(--color-brand-dark, #1752bf); transition: transform .15s; }
    .mat-hero-note[open] .mat-hero-note-chev { transform: rotate(180deg); }
    .mat-hero-note-h:hover { text-decoration: underline; text-underline-offset: 3px; }
    .mat-hero-note-h:focus-visible { outline: 2px solid var(--color-brand-dark, #1752bf); outline-offset: 3px; border-radius: .25rem; }
    .mat-hero-note-body { margin-top: .5rem; }
    .mat-hero-note-h > i { color: var(--color-brand-dark, #1752bf); }
    .mat-hero-note-body p { margin: 0 0 .5rem; }
    .mat-hero-note-body p:last-child { margin-bottom: 0; }
    .mat-hero-note-body a { color: var(--color-brand-dark, #1752bf); text-decoration: underline; text-underline-offset: 3px; overflow-wrap: anywhere; }
    .mat-hero-note-body a:hover { text-decoration-thickness: 2px; }

    /* Ikona typu: pełny kafelek w kolorze typu + nazwa typu tekstem (typ nie zależy od samego koloru). */
    .mat-type-icon { display: inline-flex; flex-shrink: 0; width: 2.25rem; height: 2.25rem; align-items: center; justify-content: center; border-radius: .375rem; background: var(--color-brand-dark, #1752bf); color: #fff; font-size: .9375rem; }
    .mat-card--video .mat-type-icon { background: var(--color-ink, #1a1a1a); color: #fff; }
    .mat-card--scenariusz .mat-type-icon { background: #ea8f00; color: var(--color-ink, #1a1a1a); }

    /* Układ: filtry po lewej (przyklejone na dużych ekranach), wyniki po prawej. */
    /* Filtry jako jeden pasek nad wynikami: wyszukiwanie na całą szerokość, pod nim typ i listy w jednym rzędzie. */
    .mat-layout { display: grid; gap: 2rem; }
    .mat-aside { padding: 1.25rem; border-radius: .5rem; background: #f9fafb; }
    .mat-aside-h { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .mat-filters { display: grid; gap: 1rem; }
    @media (min-width: 768px) { .mat-filters { grid-template-columns: repeat(3, minmax(0, 1fr)); align-items: end; } }
    .mat-filters > .mat-field:first-child, .mat-filters > .mat-fieldset, .mat-filters > .mat-actions { grid-column: 1 / -1; }
    .mat-search { position: relative; }
    .mat-search > i { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--color-muted, #4b5563); pointer-events: none; }
    .mat-input::placeholder { color: #4b5563; opacity: 1; }
    .mat-search .mat-input { min-height: 3.25rem; padding-left: 2.75rem; font-size: 1.0625rem; }
    .mat-field { margin: 0; min-width: 0; }
    .mat-fieldset { padding: 0; border: 0; }
    .mat-label { display: block; margin-bottom: .375rem; padding: 0; font-size: .875rem; font-weight: 700; color: var(--color-ink, #1a1a1a); }
    .mat-input { width: 100%; min-height: 2.75rem; padding: 0 .875rem; border: 1px solid #6b7280; border-radius: .375rem; background: #fff; color: var(--color-ink, #1a1a1a); font-size: 1rem; }
    .mat-select { padding-right: 2.25rem; }
    .mat-input:focus { outline: 3px solid var(--color-brand, #1e6dff); outline-offset: 1px; border-color: var(--color-brand-dark, #1752bf); }
    .mat-options { display: flex; flex-wrap: wrap; gap: .5rem; }
    .mat-option { display: inline-flex; align-items: center; gap: .5rem; min-height: 2.75rem; padding: 0 1rem; border-radius: .375rem; background: #fff; font-size: .9375rem; color: var(--color-ink, #1a1a1a); cursor: pointer; }
    .mat-option:hover { background: #e5e7eb; }
    .mat-option input { width: 1.125rem; height: 1.125rem; margin: 0; accent-color: var(--color-brand-dark, #1752bf); }
    .mat-option input:focus-visible { outline: 3px solid var(--color-brand, #1e6dff); outline-offset: 2px; }
    .mat-option:has(input:checked) { background: var(--color-ink, #1a1a1a); color: #fff; font-weight: 700; }
    .mat-option:has(input:checked) input { accent-color: #fff; }
    .mat-option:has(input:checked) .mat-option-n { color: #fff; }
    .mat-option-n { font-size: .875rem; color: var(--color-muted, #4b5563); }
    .mat-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1rem; }
    .mat-btn { display: inline-flex; min-height: 2.75rem; align-items: center; padding: 0 1rem; border-radius: .375rem; background: var(--color-brand-dark, #1752bf); color: #fff; font-size: .9375rem; font-weight: 700; cursor: pointer; }
    .mat-btn:hover { background: var(--color-ink, #1a1a1a); }
    .mat-btn:focus-visible { outline: 3px solid var(--color-brand, #1e6dff); outline-offset: 2px; }
    .mat-btn[hidden], .mat-reset[hidden] { display: none; }
    .mat-reset { display: inline-flex; min-height: 2.75rem; align-items: center; font-size: .9375rem; font-weight: 700; color: var(--color-brand-dark, #1752bf); text-decoration: underline; text-underline-offset: 4px; }
    .mat-reset:hover { text-decoration: none; }
    .mat-reset:focus-visible, .mat-aside-more a:focus-visible { outline: 3px solid var(--color-brand-dark, #1752bf); outline-offset: 2px; border-radius: .25rem; }
    .mat-aside-more { margin: .5rem 0 0; font-size: .875rem; }
    .mat-aside-more a { display: inline-flex; min-height: 2.75rem; align-items: center; font-weight: 700; color: var(--color-brand-dark, #1752bf); text-decoration: underline; text-underline-offset: 4px; }
    .mat-aside-more a:hover { text-decoration: none; }

    .mat-results-bar { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: .5rem 1rem; margin-bottom: 1.5rem; }
    .mat-count { margin: 0; font-size: .9375rem; font-weight: 700; color: var(--color-ink, #1a1a1a); }
    .mat-groups > [hidden] { display: none; }
    .mat-groups > * + * { margin-top: 4rem; }
    .mat-group-h { display: flex; flex-wrap: wrap; align-items: baseline; gap: .25rem .75rem; margin-bottom: 1.25rem; font-size: 1.5rem; font-weight: 800; line-height: 1.25; color: var(--color-ink, #1a1a1a); }
    .mat-group-count { font-family: var(--font-sans); font-size: .9375rem; font-weight: 400; color: var(--color-muted, #4b5563); }
    .mat-slider-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
    .mat-slider-h { margin-bottom: 0; }
    .mat-slider-nav { display: flex; gap: .5rem; }
    .mat-slider-nav[hidden] { display: none; }
    .mat-slider-btn { display: inline-flex; align-items: center; justify-content: center; min-width: 2.75rem; min-height: 2.75rem; border-radius: .375rem; background: var(--color-ink, #1a1a1a); color: #fff; transition: background-color .15s; }
    .mat-slider-btn:hover:not(:disabled) { background: var(--color-brand-dark, #1752bf); }
    .mat-slider-btn:focus-visible { outline: 2px solid var(--color-brand-dark, #1752bf); outline-offset: 2px; }
    .mat-slider-btn:disabled { background: #e5e7eb; color: #4b5563; cursor: default; }
    .mat-slider { display: flex; gap: 1.5rem; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; padding-bottom: .25rem; scrollbar-width: none; }
    .mat-slider::-webkit-scrollbar { display: none; }
    .mat-slider:focus-visible { outline: 2px solid var(--color-brand-dark, #1752bf); outline-offset: 4px; border-radius: .5rem; }
    .mat-slide { display: flex; flex: 0 0 85%; scroll-snap-align: start; }
    @media (min-width: 640px) { .mat-slide { flex-basis: calc((100% - 1.5rem) / 2); } }
    @media (min-width: 1024px) { .mat-slide { flex-basis: calc((100% - 3rem) / 3); } }
    @media (min-width: 1280px) { .mat-slide { flex-basis: calc((100% - 4.5rem) / 4); } }
    @media (prefers-reduced-motion: reduce) { .mat-slider { scroll-behavior: auto; } }
    .mat-card--compact .mat-body { padding: .875rem 1rem 1rem; gap: .375rem; }
    .mat-card--compact .mat-type { margin-bottom: .375rem; font-size: .8125rem; }
    .mat-card--compact .mat-type-icon { display: none; }
    .mat-card--compact:hover .mat-link, .mat-card--compact:has(.mat-link:focus-visible) .mat-link { text-decoration: underline; text-underline-offset: 3px; }
    .mat-card--compact .mat-title { font-size: 1rem; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .mat-grid { display: grid; gap: 1.5rem; }
    @media (min-width: 640px) { .mat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1280px) { .mat-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .mat-grid > li { display: flex; }
    .mat-grid > li[hidden] { display: none; }

    .mat-card { position: relative; display: flex; flex-direction: column; width: 100%; overflow: hidden; border-radius: .5rem; background: #f9fafb; transition: background-color .15s; }
    .mat-card:hover { background: #f3f4f6; }
    .mat-card:has(.mat-link:focus-visible) { outline: 3px solid var(--color-brand, #1e6dff); outline-offset: 3px; }
    .mat-thumb { position: relative; aspect-ratio: 16 / 9; overflow: hidden; }
    .mat-thumb--video { background: var(--color-ink, #1a1a1a); }
    .mat-thumb--doc { background: var(--color-brand-light, #e8f0ff); }
    .mat-thumb-img { width: 100%; height: 100%; object-fit: cover; transition: transform .4s; }
    .mat-card:hover .mat-thumb-img { transform: scale(1.03); }
    .mat-play { position: absolute; left: 1rem; bottom: 1rem; display: flex; width: 2.75rem; height: 2.75rem; align-items: center; justify-content: center; border-radius: .375rem; background: #fff; color: var(--color-ink, #1a1a1a); transition: background-color .15s, color .15s; }
    .mat-card:hover .mat-play { background: var(--color-brand-dark, #1752bf); color: #fff; }
    .mat-doc-icon { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: var(--color-brand-dark, #1752bf); }
    .mat-thumb-canvas { position: relative; z-index: 1; display: block; width: 100%; height: 100%; object-fit: contain; }

    .mat-body { display: flex; flex: 1; flex-direction: column; padding: 1.25rem; }
    .mat-thumb--scenariusz { background: #fdf1de; }
    .mat-thumb--scenariusz .mat-doc-icon { color: var(--color-ink, #1a1a1a); }
    .mat-type { display: flex; align-items: center; gap: .625rem; margin: 0 0 .75rem; font-size: .875rem; font-weight: 700; color: var(--color-ink, #1a1a1a); }
    .mat-eyebrow { margin: 0 0 .25rem; font-size: .8125rem; font-weight: 700; color: var(--color-muted, #4b5563); }
    .mat-title { margin: 0; font-size: 1.125rem; font-weight: 700; line-height: 1.35; color: var(--color-ink, #1a1a1a); display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .mat-link { color: inherit; text-decoration: none; }
    .mat-link:focus-visible { outline: none; }
    .mat-link::after { content: ''; position: absolute; inset: 0; z-index: 2; }
    .mat-meta { display: flex; flex-wrap: wrap; gap: .25rem 1rem; margin: .5rem 0 0; font-size: .875rem; color: var(--color-muted, #4b5563); }
    .mat-meta-item { display: inline-flex; align-items: center; gap: .375rem; }
    .mat-desc { margin: .75rem 0 0; font-size: .875rem; line-height: 1.6; color: var(--color-muted, #4b5563); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .mat-cta { display: inline-flex; align-items: center; gap: .5rem; min-height: 2.75rem; margin-top: auto; padding-top: 1rem; font-size: .9375rem; font-weight: 700; color: var(--color-brand-dark, #1752bf); }
    .mat-type-format { margin-left: .25rem; font-weight: 400; color: var(--color-muted, #4b5563); }
    .mat-type-format::before { content: '· '; }
    .mat-actions-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .25rem 1rem; margin-top: auto; padding-top: 1rem; }
    .mat-actions-row .mat-cta { margin-top: 0; padding-top: 0; }
    .mat-download { position: relative; z-index: 3; display: inline-flex; min-height: 2.75rem; align-items: center; gap: .5rem; padding: 0 .875rem; border-radius: .375rem; background: #fff; color: var(--color-ink, #1a1a1a); font-size: .875rem; font-weight: 700; text-decoration: none; }
    .mat-download:hover { background: var(--color-ink, #1a1a1a); color: #fff; }
    .mat-download:hover .mat-download-meta { color: #fff; }
    .mat-download:focus-visible { outline: 3px solid var(--color-brand-dark, #1752bf); outline-offset: 2px; }
    .mat-actions-btns { display: flex; flex-wrap: wrap; gap: .5rem; margin-left: auto; }
    .mat-copy { border: 0; cursor: pointer; font-family: inherit; }
    .mat-card:target { background: var(--color-brand-light, #e8f0ff); outline: 3px solid var(--color-brand-dark, #1752bf); outline-offset: 2px; }
    .mat-card { scroll-margin-top: 6rem; }
    /* Strona główna witryny „materialy”: jasny pas (#eaf1ff) z tytułem, wyszukiwarką, skrótami typów i kafelkami.
       Kontrast: ink na #eaf1ff 15:1, brand-dark #1546c8 na #eaf1ff 6,8:1 i na bieli 7,7:1, biały na #1a5fe0 5,6:1,
       ramka pola #6b7280 na bieli 4,8:1. */
    .mat-home { background: var(--color-brand-light, #eaf1ff); color: var(--color-ink, #1d1d1a); padding: 2.5rem 0 3rem; }
    @media (min-width: 768px) { .mat-home { padding: 3.5rem 0 4rem; } }
    .mat-home-grid { display: grid; gap: 2rem; align-items: center; }
    @media (min-width: 1024px) { .mat-home-grid { grid-template-columns: minmax(0, 1fr) 19rem; gap: 4rem; } }
    .mat-home-title { margin: 0; font-family: var(--font-heading); font-size: clamp(2rem, 5vw, 3rem); font-weight: 800; line-height: 1.1; color: var(--color-ink, #1d1d1a); }
    .mat-home-intro { max-width: 40rem; margin-top: .75rem; font-size: 1.0625rem; line-height: 1.6; }
    .mat-home-intro p { margin: 0 0 .5rem; }
    .mat-home-intro a { color: var(--color-brand-dark, #1546c8); text-decoration: underline; text-underline-offset: 3px; }
    .mat-home-search { max-width: 40rem; margin-top: 1.5rem; }
    .mat-home-label { display: block; margin-bottom: .5rem; font-size: 1rem; font-weight: 700; }
    .mat-home-search-row { display: flex; flex-wrap: wrap; gap: .5rem; }
    .mat-home-field { flex: 1 1 16rem; }
    .mat-home-field .mat-input { min-height: 3.25rem; border-radius: .5rem; font-size: 1.0625rem; }
    .mat-home-btn { min-height: 3.25rem; padding: 0 1.5rem; border: 0; border-radius: .5rem; background: var(--color-brand, #1a5fe0); color: #fff; font-size: 1rem; font-weight: 700; cursor: pointer; }
    .mat-home-btn:hover { background: var(--color-ink, #1d1d1a); }
    .mat-home-btn:focus-visible { outline: 3px solid var(--color-ink, #1d1d1a); outline-offset: 2px; }
    .mat-home-chips { display: flex; flex-wrap: wrap; gap: .5rem; margin: 1rem 0 0; padding: 0; list-style: none; }
    .mat-home-chip { display: inline-flex; align-items: center; gap: .5rem; min-height: 2.75rem; padding: 0 1rem; border-radius: 999px; background: #fff; color: var(--color-brand-dark, #1546c8); font-size: .9375rem; font-weight: 700; text-decoration: none; }
    .mat-home-chip:hover { background: var(--color-brand-dark, #1546c8); color: #fff; }
    .mat-home-chip:focus-visible { outline: 3px solid var(--color-ink, #1d1d1a); outline-offset: 2px; }
    .mat-home-tiles { display: grid; gap: .75rem; margin: 0; padding: 0; list-style: none; }
    .mat-home-tile { display: flex; align-items: center; gap: 1rem; padding: 1rem 1.25rem; border-radius: .75rem; background: #fff; font-size: 1rem; }
    .mat-home-tile strong { display: block; font-size: 1.75rem; font-weight: 800; line-height: 1.1; }
    .mat-home-tile-icon { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 3rem; height: 3rem; border-radius: 999px; background: var(--color-brand-dark, #1546c8); color: #fff; font-size: 1.25rem; }
    .mat-home-tile--video .mat-home-tile-icon { background: var(--color-ink, #1d1d1a); }
    .mat-home-tile--scenariusz .mat-home-tile-icon { background: #ea8f00; color: var(--color-ink, #1d1d1a); }
    .mat-home-tile--note { display: block; padding: 0; background: transparent; }
    .mat-download-meta { font-weight: 400; color: var(--color-muted, #4b5563); }
    .mat-card:hover .mat-cta, .mat-card:has(.mat-link:focus-visible) .mat-cta { text-decoration: underline; text-underline-offset: 4px; }
    .mat-empty { margin-top: 1rem; padding: 1.5rem; border-radius: .5rem; background: #f9fafb; color: var(--color-ink, #1a1a1a); }
    .mat-empty p { margin: 0 0 .5rem; }
    .mat-empty[hidden] { display: none; }
    @media (prefers-reduced-motion: reduce) { .mat-card, .mat-thumb-img, .mat-play { transition: none; } .mat-card:hover .mat-thumb-img { transform: none; } }
</style>
