@once
<style>
    .dn { --dn-ink: #1D1D1A; --dn-muted: #4B5563; --dn-brand: #1752BF; --dn-brand-hover: #0F3D91; --dn-light: #EAF1FF; --dn-line: #6B7280; --dn-bg: #F3F4F6; --dn-ok: #14532D; --dn-err: #991B1B; --dn-err-bg: #FEF2F2;
        --dn-card: #FFFFFF; --dn-page: transparent; --dn-radius: .5rem; --dn-font: inherit; --dn-heading: inherit; --dn-accent: #EA8F00;
        color: var(--dn-ink); background: var(--dn-page); font-family: var(--dn-font); font-size: 1rem; line-height: 1.6; }
    .dn h1, .dn h2, .dn h3, .dn legend, .dn-btn { font-family: var(--dn-heading); }
    .dn *, .dn *::before, .dn *::after { box-sizing: border-box; }
    .template-kreatywni .dn { --dn-wrap: 75rem; }
    .dn-wrap { max-width: var(--dn-wrap, 72rem); margin: 0 auto; padding: 2rem 1rem 3rem; }
    .dn-grid { display: grid; gap: 2rem; }
    @media (min-width: 64rem) { .dn-grid { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); align-items: start; } }
    @media (min-width: 64rem) and (min-height: 44rem) {
        .dn-grid > [data-dn-col="main"]:not(:has(.dn-sec--content > *, .dn-sec--offline > *)) { position: sticky; top: 7rem; }
    }
    .dn-block { margin: 1.5rem 0; }
    .dn-methods { margin: 0; padding-left: 1.25rem; }
    .dn-block-title { font-weight: 800; margin: 0 0 .5rem; }
    .dn-grid--left { }
    @media (min-width: 64rem) { .dn-grid--left { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); } }
    .dn-single { max-width: 46rem; margin: 0 auto; }
    .dn-sec + .dn-sec { margin-top: 1.5rem; }
    .dn-hero { background: var(--dn-light); border-radius: var(--dn-radius); padding: clamp(1.25rem, 3vw, 2.5rem); margin: 0 0 2rem; }
    .dn-hero .dn-hero-img { max-height: 22rem; }
    .dn h1 { font-size: clamp(1.75rem, 1.3rem + 2vw, 2.5rem); line-height: 1.2; margin: 0 0 .75rem; font-weight: 800; }
    .dn h2 { font-size: 1.375rem; line-height: 1.3; margin: 0 0 .75rem; font-weight: 800; }
    .dn h3 { font-size: 1.125rem; margin: 0 0 .5rem; font-weight: 700; }
    .dn p { margin: 0 0 .75rem; }
    .dn-lead { font-size: 1.15rem; color: var(--dn-ink); }
    .dn-muted { color: var(--dn-muted); font-size: .925rem; }
    .dn-hero-img { width: 100%; max-width: 100%; aspect-ratio: 16 / 9; object-fit: cover; border-radius: var(--dn-radius); margin: 0 0 1.25rem; }
    .dn-card { background: var(--dn-card); border-radius: var(--dn-radius); padding: 1.5rem; box-shadow: 0 0 0 1px #E5E7EB; container-type: inline-size; }
    .dn-card + .dn-card { margin-top: 1.5rem; }
    .dn-lang { display: flex; flex-wrap: wrap; gap: .5rem; margin: 0 0 1rem; padding: 0; list-style: none; font-size: .9rem; }
    .dn-lang a { display: inline-block; padding: .25rem .6rem; border-radius: .375rem; color: var(--dn-brand); font-weight: 700; text-decoration: underline; }
    .dn-lang a[aria-current] { background: var(--dn-brand); color: #fff; text-decoration: none; }
    .dn-progress { margin: 1rem 0 1.25rem; }
    .dn-progress progress { width: 100%; height: 1rem; appearance: none; border: 0; border-radius: 999px; background: var(--dn-bg); overflow: hidden; }
    .dn-progress progress::-webkit-progress-bar { background: var(--dn-bg); border-radius: 999px; }
    .dn-progress progress::-webkit-progress-value { background: var(--dn-brand); border-radius: 999px; }
    .dn-progress progress::-moz-progress-bar { background: var(--dn-brand); border-radius: 999px; }
    .dn-progress-figures { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .5rem; font-weight: 700; margin-top: .4rem; }
    .dn fieldset { border: 0; margin: 0 0 1.5rem; padding: 0; min-width: 0; }
    .dn legend { font-weight: 800; font-size: 1.1rem; margin-bottom: .6rem; padding: 0; }
    .dn-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(7.5rem, 1fr)); gap: .6rem; }
    .dn-tiles--2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .dn-tiles[data-count="2"], .dn-tiles[data-count="4"] { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @container (min-width: 34rem) { .dn-tiles[data-count="4"] { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .dn-tile { position: relative; display: grid; }
    .dn-tile input { position: absolute; opacity: 0; inset: 0; width: 100%; height: 100%; margin: 0; cursor: pointer; }
    .dn-tile span { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 3.25rem; padding: .6rem .4rem; border: 2px solid var(--dn-line); border-radius: var(--dn-radius); background: var(--dn-card); font-weight: 800; font-size: 1.1rem; text-align: center; }
    .dn-tile span small { font-weight: 600; font-size: .8rem; color: var(--dn-muted); }
    .dn-tile input:hover + span { border-color: var(--dn-brand); background: var(--dn-light); }
    .dn-tile input:checked + span { border-color: var(--dn-brand); background: var(--dn-brand); color: #fff; }
    .dn-tile input:checked + span small { color: #fff; }
    .dn-tile input:checked + span::before { content: "✓"; content: "✓" / ""; position: absolute; top: .3rem; right: .45rem; font-size: .85rem; line-height: 1.2; }
    .dn-tile input:focus-visible + span, .dn-check input:focus-visible { outline: 3px solid var(--dn-ink); outline-offset: 3px; }
    .dn-impact { display: flex; gap: 1rem; align-items: center; margin-top: .9rem; padding: .9rem 1rem; border-radius: var(--dn-radius); background: var(--dn-light); min-height: 3.5rem; }
    .dn-impact img { width: 4rem; height: 4rem; object-fit: cover; border-radius: .375rem; flex: none; }
    .dn-impact i { font-size: 1.5rem; color: var(--dn-brand); flex: none; }
    .dn-field { margin-bottom: 1rem; }
    .dn-field label, .dn-label { display: block; font-weight: 700; margin-bottom: .3rem; }
    .dn-req { color: var(--dn-err); font-weight: 700; }
    .dn-input { width: 100%; min-height: 2.75rem; padding: .55rem .75rem; border: 2px solid var(--dn-line); border-radius: calc(var(--dn-radius) * .75); background: var(--dn-card); color: var(--dn-ink); font: inherit; }
    .dn-input:focus-visible { outline: 3px solid var(--dn-brand); outline-offset: 1px; border-color: var(--dn-brand); }
    .dn-input[aria-invalid="true"] { border-color: var(--dn-err); }
    .dn-hint { display: block; color: var(--dn-muted); font-size: .9rem; margin-top: .25rem; }
    .dn-hint--tiles { margin-top: .6rem !important; }
    .dn-pay-note { text-align: center; margin-top: .75rem !important; }
    .dn-error { display: block; color: var(--dn-err); font-weight: 700; font-size: .95rem; margin-top: .3rem; }
    .dn-error::before { content: "⚠ "; }
    .dn-row { display: grid; gap: 0 1rem; }
    @media (min-width: 40rem) { .dn-row { grid-template-columns: 1fr 1fr; } }
    .dn-check { display: flex; gap: .65rem; align-items: flex-start; margin-bottom: .75rem; }
    .dn-check input { width: 1.35rem; height: 1.35rem; margin-top: .15rem; flex: none; accent-color: var(--dn-brand); }
    .dn-radio-list { display: grid; gap: .5rem; }
    .dn-radio { display: flex; gap: .65rem; align-items: flex-start; padding: .75rem; border: 2px solid var(--dn-line); border-radius: var(--dn-radius); background: var(--dn-card); cursor: pointer; }
    .dn-radio:has(input:checked) { border-color: var(--dn-brand); background: var(--dn-light); }
    .dn-radio input { width: 1.25rem; height: 1.25rem; margin-top: .2rem; flex: none; accent-color: var(--dn-brand); }
    .dn-radio:has(input:focus-visible) { outline: 3px solid var(--dn-ink); outline-offset: 2px; }
    .dn-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 3rem; padding: .7rem 1.4rem; border: 2px solid var(--dn-brand); border-radius: var(--dn-radius); background: var(--dn-brand); color: #fff; font: inherit; font-weight: 800; cursor: pointer; text-decoration: none; }
    .dn-btn:hover { background: var(--dn-brand-hover); border-color: var(--dn-brand-hover); color: #fff; }
    .dn-btn:focus-visible { outline: 3px solid var(--dn-ink); outline-offset: 3px; }
    .dn-btn[disabled], .dn-btn[aria-disabled="true"] { background: #4B5563; border-color: #4B5563; cursor: progress; }
    .dn-btn--ghost { background: var(--dn-card); color: var(--dn-brand); }
    .dn-btn--ghost:hover { background: var(--dn-light); color: var(--dn-brand-hover); }
    .dn-btn--block { width: 100%; font-size: 1.15rem; }
    .dn-btn--small { min-height: 2.5rem; padding: .4rem .9rem; font-size: .925rem; }
    .dn-alert { padding: 1rem 1.15rem; border-radius: var(--dn-radius); margin-bottom: 1.25rem; }
    .dn-alert--error { background: var(--dn-err-bg); color: var(--dn-err); border-left: 6px solid var(--dn-err); }
    .dn-alert--error a { color: var(--dn-err); font-weight: 700; }
    .dn-alert--ok { background: #F0FDF4; color: var(--dn-ok); border-left: 6px solid var(--dn-ok); }
    .dn-alert--info { background: var(--dn-light); color: var(--dn-ink); border-left: 6px solid var(--dn-brand); }
    .dn-alert ul { margin: .5rem 0 0; padding-left: 1.25rem; }
    .dn-steps { display: flex; gap: .5rem; margin: 0 0 1.25rem; padding: 0; list-style: none; counter-reset: dnstep; font-size: .9rem; }
    .dn-steps li { flex: 1; padding: .5rem; border-radius: .375rem; background: var(--dn-bg); font-weight: 700; text-align: center; }
    .dn-steps li[aria-current="step"] { background: var(--dn-brand); color: #fff; }
    .dn-steps li.is-done { background: var(--dn-light); color: var(--dn-ink); }
    .dn-step-nav { display: flex; justify-content: space-between; gap: 1rem; margin-top: 1rem; }
    .dn-acct { padding: 1rem 0; border-top: 1px solid #E5E7EB; }
    .dn-acct:first-of-type { border-top: 0; padding-top: 0; }
    .dn-acct dl { display: grid; grid-template-columns: auto 1fr; gap: .25rem .75rem; margin: 0 0 .75rem; }
    .dn-acct dt { font-weight: 700; }
    .dn-acct dd { margin: 0; overflow-wrap: anywhere; }
    .dn-iban { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 1.05rem; letter-spacing: .02em; }
    .dn-qr { display: flex; gap: 1rem; align-items: center; margin-top: .5rem; }
    .dn-qr svg { width: 9rem; height: 9rem; background: #fff; padding: .25rem; border: 1px solid #E5E7EB; flex: none; }
    .dn-ticker { list-style: none; margin: 0; padding: 0; }
    .dn-ticker li { display: flex; justify-content: space-between; gap: 1rem; padding: .5rem 0; border-top: 1px solid #E5E7EB; }
    .dn-ticker li:first-child { border-top: 0; }
    .dn-body p { margin-bottom: 1rem; }
    .dn-embed { width: 100%; min-height: 40rem; border: 0; border-radius: .5rem; background: #fff; }
    .dn-blik { margin-top: .75rem; padding: 1rem; border-radius: var(--dn-radius); background: var(--dn-bg); }
    .dn-blik-code { max-width: 12rem; font-size: 1.5rem; letter-spacing: .3em; text-align: center; font-family: ui-monospace, monospace; }
    .dn-live { min-height: 1.5rem; }
    .dn-sr { position: absolute !important; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
    .dn-hp { position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden; }
    .dn a { color: var(--dn-brand); }
    .dn a:hover { color: var(--dn-brand-hover); }
    .dn a.dn-btn, .dn a.dn-btn:hover { color: #fff; text-decoration: none; }
    .dn a.dn-btn--ghost { color: var(--dn-brand); }
    .dn a.dn-btn--ghost:hover { color: var(--dn-brand-hover); }
    .dn a:focus-visible { outline: 3px solid var(--dn-ink); outline-offset: 2px; }
    [x-cloak] { display: none !important; }
    @media (prefers-reduced-motion: reduce) { .dn * { transition: none !important; animation: none !important; } }
    @media (forced-colors: active) {
        .dn-tile span, .dn-radio, .dn-input, .dn-btn { border: 2px solid CanvasText; }
        .dn-tile input:checked + span { forced-color-adjust: none; background: Highlight; color: HighlightText; }
    }
</style>
@endonce
