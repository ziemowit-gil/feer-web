{{-- Zamyka owinięcie z partials/theme-open (tylko gdy szablon ma motyw bloga). --}}
@php $blogThemeView = 'templates.'.($siteSettings->site_template ?? 'default').'.partials.blog-theme'; @endphp
@if (view()->exists($blogThemeView))
    @include($blogThemeView, ['part' => 'close'])
@endif
