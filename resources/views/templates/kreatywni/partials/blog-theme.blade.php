{{--
    Motyw bloga (moduł Blog) w szablonie „kreatywni” — dołączany przez blog::partials.theme-open/close.
    part=open: style bazowe szablonu, nadpisania wyglądu bloga (krój Montserrat, zieleń i żółć marki, zaokrąglone
    miętowe panele, karty z żółtym podświetleniem, przyciski-pigułki) i kremowy pas nagłówka ($head: eyebrow, title,
    lead — jak na /oferta). part=close: zamknięcie owinięcia. Kontrast: zieleń #1b4a07 na bieli i mięcie > 10:1.
--}}
@if (($part ?? 'open') === 'open')
    @include('templates.kreatywni.partials.base-css')
    @once
        <style>
            .kc-blog { padding-bottom: 1rem; }
            .kc-blog h1, .kc-blog h2, .kc-blog h3 { font-family: Montserrat, Arial, sans-serif; color: var(--kc-forest); }
            .kc-blog h2, .kc-blog h3 { font-weight: 800; }
            /* Panele i karty: miętowe, zaokrąglone, bez ramek. */
            .kc-blog .bg-gray-50 { background: var(--kc-mint) !important; border-radius: 1.25rem !important; }
            .kc-blog .rounded-md, .kc-blog .rounded-lg { border-radius: 1.25rem; }
            .kc-blog .shadow-sm, .kc-blog .shadow { box-shadow: none !important; }
            .kc-blog article .rounded-md img, .kc-blog .rounded-md > img { border-radius: 1.25rem; }
            /* Karty wpisów (siatka, wyróżniony): białe na miętowym tle sekcji, żółte po najechaniu. */
            .kc-blog [data-blog-card], .kc-blog .blog-card { border-radius: var(--kc-radius); overflow: hidden; background: #fff; transition: background-color .15s; }
            .kc-blog [data-blog-card]:hover, .kc-blog .blog-card:hover { background: var(--kc-sun); }
            /* Linki i akcenty w kolorze marki. */
            .kc-blog .text-brand-dark { color: var(--kc-forest) !important; }
            .kc-blog .bg-brand { background: var(--kc-lime) !important; }
            .kc-blog a.underline, .kc-blog .underline { text-decoration-color: var(--kc-lime); text-decoration-thickness: 2px; }
            .kc-blog a:hover { text-decoration-color: var(--kc-forest); }
            /* Przyciski: zielone pigułki jak w szablonie. */
            .kc-blog .bg-brand-dark { background: var(--kc-green) !important; border-radius: 999px !important; }
            .kc-blog .bg-brand-dark:hover { background: var(--kc-forest) !important; }
            .kc-blog input[type="search"], .kc-blog input[type="text"], .kc-blog input[type="email"], .kc-blog textarea { border-radius: .9rem; }
            /* Treść wpisu: wygodna typografia jak na podstronach warsztatów. */
            .kc-blog .blog-portal-body { line-height: 1.75; }
            .kc-blog .blog-portal-body h2 { margin: 2rem 0 .75rem; font-size: 1.6rem; }
            .kc-blog .blog-portal-body h3 { margin: 1.5rem 0 .6rem; font-size: 1.25rem; }
            .kc-blog .blog-portal-body a { color: var(--kc-forest); font-weight: 700; text-decoration: underline; text-decoration-color: var(--kc-lime); text-decoration-thickness: 2px; text-underline-offset: 3px; }
            .kc-blog .blog-portal-body blockquote { padding-left: 1rem; border-left: 4px solid var(--kc-lime); }
            .kc-blog .blog-portal-body img { border-radius: 1.25rem; }
            /* Pas nagłówka: na stronie bloga treść zaczyna się zaraz pod nim. */
            .kc-blog .kc-page-head + .mx-auto { padding-top: 2.5rem; }
            .kc-blog .kc-page-head .kc-lead { margin-bottom: 0; }
        </style>
    @endonce
    <div class="kc kc-blog">
    @if (! empty($head['title']))
        <section class="kc-page-head" aria-labelledby="kc-page-title">
            <div class="kc-wrap">
                @if (! empty($head['eyebrow']))<p class="kc-eyebrow kc-hand">{{ $head['eyebrow'] }}</p>@endif
                <h1 id="kc-page-title">{{ $head['title'] }}</h1>
                @if (! empty($head['lead']))<p class="kc-lead">{{ $head['lead'] }}</p>@endif
            </div>
        </section>
    @endif
@else
    </div>
@endif
