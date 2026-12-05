{{--
    Style szablonu „materialy” (prefiks mt-), inline, bo wdrożenie nie buduje CSS Tailwinda. @once — dołączają je nagłówek i stopka.
    Kolory marki ustawione na stałe, żeby kontrast nie zależał od ustawień witryny: brand #1a5fe0 z białym tekstem 5,6:1
    (#1e6dff miałby 4,48:1), brand-dark #1546c8 na bieli 7,7:1 i na brand-light #eaf1ff 6,8:1, muted #4b5563 na bieli 7,6:1,
    ink #1d1d1a na bieli 16,9:1, bursztyn #ea8f00 na ink 6,8:1. Najmniejszy tekst 0,875 rem.
--}}
@once
<style>
    :root { --color-brand: #1a5fe0; --color-brand-dark: #1546c8; --color-brand-light: #eaf1ff; --color-ink: #1d1d1a; --color-muted: #4b5563; }
    .mt, .mt button { font-family: Montserrat, Arial, sans-serif; }
    .mt-wrap { max-width: 72rem; margin: 0 auto; padding: 0 1rem; }
    .mt a:focus-visible, .mt button:focus-visible { outline: 3px solid var(--color-brand-dark); outline-offset: 2px; border-radius: .25rem; }

    .mt-header { position: sticky; top: 0; z-index: 40; background: #fff; color: var(--color-ink); box-shadow: 0 1px 0 #e5e7eb; }
    .mt-header-in { display: flex; align-items: center; gap: .5rem 1.5rem; flex-wrap: wrap; min-height: 4rem; padding-top: .35rem; padding-bottom: .35rem; }
    .mt-brand { display: flex; align-items: center; gap: .75rem; color: var(--color-ink); text-decoration: none; font-weight: 800; font-size: 1.05rem; }
    .mt-brand img { height: 2.5rem; width: auto; max-width: 8rem; object-fit: contain; }
    .mt-nav { flex: 1; }
    .mt-nav ul { display: flex; flex-wrap: wrap; justify-content: center; gap: 0 .25rem; margin: 0; padding: 0; list-style: none; }
    .mt-nav a { display: inline-flex; align-items: center; min-height: 2.75rem; padding: 0 .9rem; color: var(--color-ink); font-size: .9375rem; font-weight: 600; text-decoration: none; }
    .mt-nav a:hover, .mt-nav a[aria-current="page"] { color: var(--color-brand-dark); text-decoration: underline; text-underline-offset: 5px; }
    .mt-tools { display: flex; align-items: center; gap: .25rem; margin-left: auto; }
    .mt-tool, .mt-back { display: inline-flex; align-items: center; gap: .4rem; min-height: 2.75rem; padding: 0 .75rem; border: 0; border-radius: .375rem; background: transparent; color: var(--color-ink); font-size: .875rem; font-weight: 600; text-decoration: none; cursor: pointer; }
    .mt-tool:hover { background: var(--color-brand-light); color: var(--color-brand-dark); }
    .mt-tool[aria-pressed="true"], .mt-tool[aria-expanded="true"] { background: var(--color-ink); color: #fff; }
    .mt-back { background: var(--color-brand-light); color: var(--color-brand-dark); font-weight: 700; }
    .mt-back:hover { background: var(--color-brand-dark); color: #fff; }

    .mt-foot { background: var(--color-ink); color: #fff; margin-top: 3rem; }
    .mt-foot-grid { display: grid; gap: 2rem; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); padding-top: 2.5rem; padding-bottom: 2.5rem; }
    .mt-foot h2 { margin: 0 0 .75rem; font-size: 1rem; font-weight: 800; color: #fff; }
    .mt-foot p, .mt-foot address, .mt-foot li { margin: 0 0 .4rem; font-size: .9375rem; font-style: normal; line-height: 1.6; color: #fff; }
    .mt-foot ul { margin: 0; padding: 0; list-style: none; }
    .mt-foot a { color: #fff; text-decoration: underline; text-underline-offset: 3px; }
    .mt-foot a:hover { color: #ea8f00; }
    .mt-foot a:focus-visible, .mt-foot button:focus-visible { outline-color: #ea8f00; }
    .mt-foot-bar { border-top: 1px solid #4b4b47; }
    .mt-foot-bar-in { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem 1rem; min-height: 3.25rem; font-size: .875rem; }
    .mt-foot-bar button { min-height: 2.75rem; border: 0; background: transparent; color: #fff; font-size: .875rem; text-decoration: underline; cursor: pointer; }
    .mt-foot-bar button:hover { color: #ea8f00; }
</style>
@endonce
