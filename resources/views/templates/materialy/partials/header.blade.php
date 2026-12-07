{{--
    Nagłówek szablonu „materialy”: biały pasek z logo, menu głównym, A+, kontrastem, panelem dostępności
    i przyciskiem powrotu do witryny nadrzędnej (gdy jest; podpis to jej adres, np. feer.org.pl). Nazwa witryny w panelu
    jest robocza, dlatego obok logo stały napis „Materiały edukacyjne”. Style: partials/base-css (prefiks mt-).
--}}
@php
    $navItems ??= collect();
    $mtItems = \App\Support\HeaderNav::items($navItems);
    $mtParent = $siteSettings->parent_site_id ? $siteSettings->parentSite : null;
    // Adres witryny nadrzędnej z jej domeny albo z adresu głównego (url('/') na domenie podserwisu wskazywałby podserwis).
    $mtBack = $mtParent ? ($mtParent->domain ? 'https://'.$mtParent->domain : rtrim((string) config('app.url'), '/')).'/' : null;
    // Sklep: koszyk z liczbą pozycji, a gdy pusty — link do sklepu (tylko gdy są płatne materiały).
    $mtShop = $siteSettings->isModuleEnabled('sklep') && \Illuminate\Support\Facades\Route::has('sklep.index');
    $mtCartCount = $mtShop ? count(app(\App\Support\SklepCart::class)->ids()) : 0;
    $mtShopHasItems = $mtShop && ($mtCartCount > 0 || \App\Models\EducationalMaterial::visible()->where('price_grosze', '>', 0)->exists());
@endphp

@include('templates.materialy.partials.base-css')

<header class="mt mt-header"
        x-data="{ open: (function () { try { return localStorage.getItem('a11y-panmt-open') === '1' } catch (e) { return false } })() }"
        x-effect="(() => { try { localStorage.setItem('a11y-panmt-open', open ? '1' : '0') } catch (e) {} })()"
        @keydown.escape.window="if (open) { open = false; $refs.a11yToggle.focus() }"
        @a11y-open.window="open = true; $nextTick(() => $refs.a11yToggle.focus())">
    <div class="mt-wrap mt-header-in">
        <a class="mt-brand" href="{{ site_home_url() }}" aria-label="Materiały edukacyjne — strona główna">
            @if ($siteSettings->logoUrl())<img src="{{ $siteSettings->logoUrl() }}" alt="{{ $siteSettings->logoAltText() }}">@endif
            <span>Materiały edukacyjne</span>
        </a>

        @if ($mtItems->isNotEmpty())
            <nav class="mt-nav" aria-label="Nawigacja główna">
                <ul>
                    @foreach ($mtItems as $item)
                        <li><a href="{{ $item->url }}" @if ($item->current) aria-current="page" @endif>{{ $item->label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <div class="mt-tools">
            <button type="button" class="mt-tool" data-a11y-font="up" aria-label="Powiększ tekst">A+</button>
            <button type="button" class="mt-tool" data-a11y-contrast="contrast" aria-pressed="false" aria-label="Wysoki kontrast"><i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i></button>
            <button type="button" class="mt-tool" x-ref="a11yToggle" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="a11y-panel"><i class="fa-solid fa-sliders" aria-hidden="true"></i><span>Dostępność</span></button>
            @if ($mtShopHasItems)
                @if ($mtCartCount > 0)
                    <a class="mt-tool" href="{{ route('sklep.cart') }}"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i><span>Koszyk ({{ $mtCartCount }})</span><span class="sr-only"> — liczba pozycji: {{ $mtCartCount }}</span></a>
                @else
                    <a class="mt-tool" href="{{ route('sklep.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i><span>Sklep</span></a>
                @endif
            @endif
            @if ($mtBack)
                <a class="mt-back" href="{{ $mtBack }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ parse_url($mtBack, PHP_URL_HOST) }}<span class="sr-only"> — strona {{ $mtParent->site_name }}</span></a>
            @endif
        </div>
    </div>
    @include('partials.a11y-panel')
</header>
