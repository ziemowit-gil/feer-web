{{-- Układ formularza wydarzenia: spis sekcji, sekcje „tytuł po lewej, pola po prawej”, panel publikacji. Zwykły CSS, bez przebudowy Tailwinda. --}}
<style>
    .evf-top { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-bottom: 1.25rem; }
    .evl-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 2.75rem; padding: .35rem 1rem; border-radius: .375rem; background: #fff; color: #1a1a1a; font-size: .9rem; font-weight: 700; cursor: pointer; }
    .evl-btn:hover { background: #e5e7eb; }
    :is(.evf-card, .evf-body, .evf-opt-body) .evl-btn { background: #f3f4f6; }
    :is(.evf-card, .evf-body, .evf-opt-body) .evl-btn:hover { background: #e5e7eb; }
    .evf-card .evl-btn.is-main { background: var(--color-brand-dark); color: #fff; min-height: 3.1rem; font-size: 1rem; }
    .evf-card .evl-btn.is-main:hover { background: #1a1a1a; }
    .evf { display: grid; gap: 1.5rem; align-items: start; }
    .evf-nav { display: none; }
    @media (min-width: 1024px) { .evf { grid-template-columns: minmax(0, 1fr) 20rem; } .evf-side { position: sticky; top: 1rem; max-height: calc(100vh - 2rem); overflow-y: auto; } }
    @media (min-width: 1440px) { .evf { grid-template-columns: 12rem minmax(0, 1fr) 20rem; } .evf-nav { display: block; position: sticky; top: 1rem; } }
    .evf-nav a { display: flex; align-items: center; min-height: 2.6rem; padding: .3rem .85rem; border-radius: .375rem; font-weight: 600; color: #1a1a1a; }
    .evf-nav a:hover { background: #fff; }
    .evf-main { display: grid; gap: .75rem; min-width: 0; }
    .evf-sec { display: grid; gap: 1.25rem 2.5rem; padding: 1.75rem; border-radius: .5rem; background: #fff; scroll-margin-top: 1rem; }
    @media (min-width: 1200px) { .evf-sec { grid-template-columns: 11rem minmax(0, 1fr); } }
    .evf-sec > header h2, .evf-opt-title { font-size: 1.25rem; line-height: 1.25; font-weight: 700; }
    .evf-sec > header p { margin-top: .3rem; font-size: .9rem; line-height: 1.45; color: #4b5563; }
    .evf-body { display: grid; gap: 1.25rem; min-width: 0; }
    .evf-opt { border-radius: .5rem; background: #fff; scroll-margin-top: 1rem; }
    .evf-opt > summary { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem 1.25rem; padding: 1.15rem 1.75rem; border-radius: .5rem; cursor: pointer; list-style: none; }
    .evf-opt > summary::-webkit-details-marker, .evf-look > summary::-webkit-details-marker { display: none; }
    .evf-opt > summary:hover { background: #f9fafb; }
    .evf-opt-hint { flex: 1 1 12rem; font-size: .9rem; color: #4b5563; }
    .evf-opt > summary i, .evf-look > summary i { transition: transform .15s; }
    .evf-opt[open] > summary i, .evf-look[open] > summary i { transform: rotate(180deg); }
    .evf-opt-body { padding: .5rem 1.75rem 1.75rem; }
    .evl-dot { display: inline-flex; align-items: center; gap: .5rem; font-size: .9rem; font-weight: 600; }
    .evl-dot::before { content: ""; width: .6rem; height: .6rem; border-radius: 50%; background: #15803d; }
    .evl-dot.is-draft::before { background: #fff; box-shadow: inset 0 0 0 2px #6b7280; }
    .evf-side { display: grid; gap: .75rem; }
    .evf-card { display: grid; gap: .75rem; padding: 1.35rem; border-radius: .5rem; background: #fff; }
    .evf-card h2, .evf-look > summary { font-size: 1.1rem; font-weight: 700; }
    .evf-look > summary { display: flex; align-items: center; justify-content: space-between; min-height: 2rem; cursor: pointer; list-style: none; }
    .evf-look:not([open]) { gap: 0; }
    .evf-switch { display: grid; grid-template-columns: 1.4rem 1fr; gap: .75rem; padding-block: .35rem; font-size: .9rem; line-height: 1.45; color: #4b5563; cursor: pointer; }
    .evf-switch input { width: 1.4rem; height: 1.4rem; }
    .evf-switch strong { display: block; font-size: 1rem; color: #1a1a1a; }
    .evf-small { font-size: .85rem; line-height: 1.45; color: #4b5563; }
    .evf-note { padding: .85rem 1.1rem; border-radius: .375rem; background: #f3f4f6; line-height: 1.5; }
    .evf-note a { font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
    .evf-map { position: relative; z-index: 0; }
    .evf-errors { padding: 1.1rem 1.35rem; border-radius: .5rem; background: #fef2f2; color: #991b1b; }
    .evf-errors p { font-weight: 700; }
    .evf-errors ul { margin-top: .4rem; padding-left: 1.2rem; list-style: disc; }
    .evf-errors a { text-decoration: underline; text-underline-offset: 3px; }
    .evf-err { margin-top: .35rem; font-size: .9rem; font-weight: 700; color: #b91c1c; }
    .evf [aria-invalid="true"] { border-color: #b91c1c; box-shadow: 0 0 0 1px #b91c1c; }
    :is(.evf, .evf-top) :is(a, summary, button):focus-visible { outline: 3px solid var(--color-brand-dark); outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) { .evf summary i { transition: none; } }
</style>
