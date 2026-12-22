{{--
    Nagłówek szablonu „ready4it”: granatowy, przyklejony pasek przechodzący w hero — logo (albo znak tekstowy
    <Ready4IT/>), menu z Ustawienia → Menu, ułatwienia dostępu, szukajka i „Wesprzyj nas”.
--}}
@include('templates.ready4it.partials.styles')
@php
    $r4SupportUrl = (class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null)
        ?? ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show') ? route('support.show') : null);
@endphp
<header class="r4-header r4-scope r4-dark" x-data="{ mobileOpen: false, searchOpen: false }"
        @keydown.escape="mobileOpen = false; searchOpen = false">
    <div class="r4-wrap r4-header-row">
        <a href="{{ site_home_url() }}" class="r4-logo" aria-label="{{ $siteSettings->site_name }} — strona główna">
            @if ($siteSettings->logoUrl())
                <img src="{{ $siteSettings->logoUrl() }}" alt="">
            @else
                @include('templates.ready4it.partials.wordmark')
            @endif
        </a>

        <nav class="r4-nav" aria-label="Nawigacja główna">
            @include('partials.main-nav-items', ['navItems' => $navItems ?? collect(), 'mobile' => false, 'navSoft' => true, 'onBrand' => true])
        </nav>

        <div class="r4-tools">
            <div role="group" aria-label="Ułatwienia dostępu" class="r4-a11y">
                <button type="button" class="r4-tool" data-a11y-contrast="contrast-bw" aria-pressed="false" aria-label="Wersja kontrastowa (czarno-żółta)">
                    <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
                </button>
                <button type="button" class="r4-tool" data-a11y-font="down" aria-label="Zmniejsz czcionkę">A-</button>
                <button type="button" class="r4-tool" data-a11y-font="up" aria-label="Zwiększ czcionkę">A+</button>
            </div>
            <button type="button" class="r4-tool" @click="searchOpen = !searchOpen; mobileOpen = false; $nextTick(() => searchOpen && $refs.r4Search.focus())"
                    aria-expanded="false" :aria-expanded="searchOpen.toString()" aria-controls="r4-search" aria-label="Szukaj w serwisie">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            </button>
            @if ($r4SupportUrl)
                <a href="{{ $r4SupportUrl }}" class="r4-btn r4-btn-sm">Wesprzyj nas</a>
            @endif
            <button type="button" class="r4-tool r4-burger" @click="mobileOpen = !mobileOpen; searchOpen = false"
                    aria-expanded="false" :aria-expanded="mobileOpen.toString()" aria-controls="r4-mobile" aria-label="Menu">
                <i class="fa-solid fa-bars" x-show="!mobileOpen" aria-hidden="true"></i>
                <i class="fa-solid fa-xmark" x-show="mobileOpen" x-cloak aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div id="r4-search" class="r4-search" x-show="searchOpen" x-cloak>
        <form class="r4-wrap" action="{{ route('search') }}" method="GET" role="search">
            <label for="r4-search-input" class="sr-only">Szukaj w serwisie</label>
            <input id="r4-search-input" x-ref="r4Search" type="search" name="q" value="{{ request('q') }}" placeholder="Czego szukasz?">
            <button type="submit" class="r4-btn">Szukaj</button>
        </form>
    </div>

    <div id="r4-mobile" class="r4-mobile" x-show="mobileOpen" x-cloak>
        <nav aria-label="Nawigacja główna (telefon)">
            @include('partials.main-nav-items', ['navItems' => $navItems ?? collect(), 'mobile' => true])
        </nav>
        <div role="group" aria-label="Ułatwienia dostępu" class="mt-4 flex items-center gap-2 sm:hidden">
            <button type="button" class="r4-tool" data-a11y-contrast="contrast-bw" aria-pressed="false" aria-label="Wersja kontrastowa (czarno-żółta)">
                <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
            </button>
            <button type="button" class="r4-tool" data-a11y-font="down" aria-label="Zmniejsz czcionkę">A-</button>
            <button type="button" class="r4-tool" data-a11y-font="up" aria-label="Zwiększ czcionkę">A+</button>
        </div>
        @if ($r4SupportUrl)
            <a href="{{ $r4SupportUrl }}" class="r4-btn mt-4 w-full">Wesprzyj nas</a>
        @endif
    </div>
</header>
