{{--
    Nagłówek szablonu „bezpieczenstwo” (wzór: bezpieczenstwo.org): jeden jasny, przyklejony pasek — logo po lewej,
    menu zwykłymi literami (Ustawienia → Menu), a po prawej ułatwienia dostępu, szukajka i „Wesprzyj nas”.
    Bez ciemnego paska górnego; odbiorcy (pole „Zakładki odbiorców”) są w sekcji „Jak pomagamy” strony głównej.
--}}
@include('templates.bezpieczenstwo.partials.styles')
@php
    $bzSupportUrl = (class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null)
        ?? ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show') ? route('support.show') : null);
@endphp
<header class="bz-header bz-scope" x-data="{ mobileOpen: false, searchOpen: false }"
        @keydown.escape="mobileOpen = false; searchOpen = false">
    <div class="bz-wrap bz-header-row">
        <a href="{{ site_home_url() }}" class="bz-logo" aria-label="{{ $siteSettings->site_name }} — strona główna">
            @if ($siteSettings->logoUrl())
                <img src="{{ $siteSettings->logoUrl() }}" alt="{{ $siteSettings->logoAltText() }}">
            @else
                <span class="bz-logo-mark" aria-hidden="true">{{ mb_substr($siteSettings->site_name, 0, 1) }}</span>
            @endif
            @if (! $siteSettings->logoUrl() || ! $siteSettings->showLogoOnly())
                <span class="hidden sm:block">
                    @unless ($siteSettings->logoUrl())
                        <span class="bz-logo-name">{{ $siteSettings->site_name }}</span>
                    @endunless
                    @if ($siteSettings->tagline && ! $siteSettings->logoUrl())
                        <span class="bz-logo-tag">{{ $siteSettings->tagline }}</span>
                    @endif
                </span>
            @endif
        </a>

        <nav class="bz-nav" aria-label="Nawigacja główna">
            @include('partials.main-nav-items', ['navItems' => $navItems ?? collect(), 'mobile' => false, 'navSoft' => true])
        </nav>

        <div class="bz-header-tools">
            <div role="group" aria-label="Ułatwienia dostępu" class="hidden items-center md:flex">
                <button type="button" class="bz-tool" data-a11y-contrast="contrast-bw" aria-pressed="false" aria-label="Wersja kontrastowa (czarno-żółta)">
                    <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
                </button>
                <button type="button" class="bz-tool" data-a11y-font="down" aria-label="Zmniejsz czcionkę">A-</button>
                <button type="button" class="bz-tool" data-a11y-font="up" aria-label="Zwiększ czcionkę">A+</button>
            </div>

            <div class="relative">
                <button type="button" class="bz-tool" @click="searchOpen = !searchOpen; $nextTick(() => searchOpen && $refs.bzSearch.focus())"
                        :aria-expanded="searchOpen" aria-controls="bz-search-panel" aria-label="Szukaj w serwisie">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </button>
                <div id="bz-search-panel" class="bz-search-panel" x-show="searchOpen" x-cloak @click.outside="searchOpen = false">
                    <form action="{{ route('search') }}" method="GET" role="search">
                        <label for="bz-search-input" class="sr-only">Szukaj w serwisie</label>
                        <input id="bz-search-input" x-ref="bzSearch" type="search" name="q" value="{{ request('q') }}" placeholder="Czego szukasz?">
                        <button type="submit" aria-label="Szukaj"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                    </form>
                </div>
            </div>

            @if ($bzSupportUrl)
                <a href="{{ $bzSupportUrl }}" class="bz-btn bz-btn-primary bz-btn-sm hidden sm:inline-flex">Wesprzyj nas</a>
            @endif

            <button type="button" class="bz-tool bz-burger" @click="mobileOpen = !mobileOpen"
                    :aria-expanded="mobileOpen" aria-controls="bz-mobile-menu" aria-label="Rozwiń menu">
                <i class="fa-solid fa-bars" x-show="!mobileOpen" aria-hidden="true"></i>
                <i class="fa-solid fa-xmark" x-show="mobileOpen" x-cloak aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div id="bz-mobile-menu" class="bz-mobile" x-show="mobileOpen" x-cloak>
        <nav aria-label="Nawigacja główna (telefon)">
            @include('partials.main-nav-items', ['navItems' => $navItems ?? collect(), 'mobile' => true])
        </nav>
        <div role="group" aria-label="Ułatwienia dostępu" class="mt-4 flex items-center gap-2 md:hidden">
            <button type="button" class="bz-tool" data-a11y-contrast="contrast-bw" aria-pressed="false" aria-label="Wersja kontrastowa (czarno-żółta)">
                <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
            </button>
            <button type="button" class="bz-tool" data-a11y-font="down" aria-label="Zmniejsz czcionkę">A-</button>
            <button type="button" class="bz-tool" data-a11y-font="up" aria-label="Zwiększ czcionkę">A+</button>
        </div>
        @if ($bzSupportUrl)
            <a href="{{ $bzSupportUrl }}" class="bz-btn bz-btn-primary mt-4 w-full">Wesprzyj nas</a>
        @endif
    </div>
</header>
