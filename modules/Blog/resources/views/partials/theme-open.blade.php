{{--
    Motyw bloga z szablonu witryny: gdy szablon ma `templates/{szablon}/partials/blog-theme`, blog dołącza go
    z part=open (CSS i otwarcie owinięcia) i part=close (zamknięcie) — np. kreatywni: kremowy pas nagłówka, krój
    i kolory marki. $blogHead (opcjonalnie: eyebrow, title, lead) — pas nagłówka strony nad treścią.
    Para z theme-close. Bez motywu blog wygląda jak dotąd.
--}}
@php $blogThemeView = 'templates.'.($siteSettings->site_template ?? 'default').'.partials.blog-theme'; @endphp
@if (view()->exists($blogThemeView))
    @include($blogThemeView, ['part' => 'open', 'head' => $blogHead ?? null])
@endif
