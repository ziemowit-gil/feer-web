{{-- Sekcja układu strony zbiórki: Tytuł, wstęp i zdjęcie zbiórki (zawiera jedyny nagłówek H1 strony). Nadpisanie w szablonie witryny: templates/<szablon>/donations/sections/intro.blade.php --}}
<h1>{{ $title }}</h1>
@if ($campaign->tr('lead', $locale))<p class="dn-lead">{{ $campaign->tr('lead', $locale) }}</p>@endif
@if ($campaign->image_url)
    <img class="dn-hero-img" src="{{ $campaign->image_url }}" alt="{{ $campaign->tr('image_alt', $locale) }}">
@endif
