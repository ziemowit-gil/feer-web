<style>
    .rt-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.75rem; padding: .35rem 1rem; border-radius: .375rem; background: #f3f4f6; color: #1a1a1a; font-size: .9rem; font-weight: 700; white-space: nowrap; cursor: pointer; }
    .rt-btn:hover { background: #e5e7eb; }
    .rt-btn.is-main { background: var(--color-brand-dark); color: #fff; }
    .rt-btn.is-main:hover { background: #1a1a1a; }
    .rt-btn.is-danger { color: #b91c1c; }
    .rt-btn:focus-visible { outline: 3px solid var(--color-brand-dark); outline-offset: 2px; }
    .rt-grid { display: grid; gap: 1.5rem; align-items: start; }
    @media (min-width: 1100px) { .rt-grid { grid-template-columns: minmax(0, 1fr) 24rem; } }
    .rt-list { display: grid; gap: .4rem; }
    .rt-row { display: grid; grid-template-columns: 4rem minmax(0, 1fr) auto auto; align-items: center; gap: .5rem 1.25rem; padding: .75rem 1.1rem; border-radius: .375rem; background: #fff; }
    .rt-row img, .rt-ph { width: 4rem; height: 4rem; border-radius: 50%; object-fit: cover; }
    .rt-ph { display: grid; place-items: center; background: #e5e7eb; font-weight: 700; }
    .rt-row h2 { font-size: 1.05rem; font-weight: 700; }
    .rt-row p, .rt-hint { font-size: .9rem; line-height: 1.45; color: #4b5563; }
    .rt-dot { display: inline-flex; align-items: center; gap: .5rem; font-size: .9rem; font-weight: 600; }
    .rt-dot::before { content: ""; width: .6rem; height: .6rem; border-radius: 50%; background: #15803d; }
    .rt-dot.is-off::before { background: #fff; box-shadow: inset 0 0 0 2px #6b7280; }
    .rt-act { display: flex; gap: .4rem; }
    .rt-card { display: grid; gap: 1.1rem; padding: 1.5rem; border-radius: .5rem; background: #fff; }
    .rt-card h2 { font-size: 1.2rem; font-weight: 700; }
    .rt-card label { font-weight: 700; }
    .rt-card :is(input[type="text"], input[type="url"], input[type="number"], textarea) { width: 100%; margin-top: .35rem; border-radius: .375rem; border-color: #6b7280; font-weight: 400; }
    .rt-check { display: flex; align-items: center; gap: .7rem; min-height: 2.4rem; font-weight: 400 !important; }
    .rt-check input { width: 1.25rem; height: 1.25rem; border-radius: .25rem; border-color: #6b7280; }
    .rt-gr { display: grid; grid-template-columns: minmax(0, 1fr) 5rem; gap: .25rem .75rem; }
    .rt-gr .rt-check { grid-column: 1 / -1; font-size: .9rem; }
    @media (max-width: 760px) { .rt-row { grid-template-columns: 4rem minmax(0, 1fr); } .rt-dot, .rt-act { grid-column: 2; } }
</style>
