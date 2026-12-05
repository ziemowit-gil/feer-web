{{--
    Nagłówek szablonu „bezpieczenstwo”: granatowy pasek górny z zakładkami odbiorców (Ustawienia → Szablon,
    „Zakładki odbiorców”: Etykieta|slug strony), KRS, ułatwieniami dostępu, social media i „Wesprzyj nas”;
    pod nim biała, przyklejona belka z logo, menu z separatorami (Ustawienia → Menu) i szukajką.
--}}
@include('templates.bezpieczenstwo.partials.styles')
@php
    $bzSupportUrl = (class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null)
        ?? ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show') ? route('support.show') : null);
    $bzPath = trim(request()->path(), '/');
    $bzTabs = collect($siteSettings->servicesTabs())->map(fn (array $tab) => $tab + ['url' => url($tab['slug']), 'current' => $bzPath === $tab['slug'] || str_starts_with($bzPath, $tab['slug'].'/')]);
    $bzSocial = $siteSettings->socialLinks(5);
@endphp
<div class="bz-topbar bz-scope">
    <div class="bz-wrap">
        @if ($bzTabs->isNotEmpty())
            <nav aria-label="Dla kogo">
                <ul class="bz-tabs" role="list">
                    @foreach ($bzTabs as $tab)
                        <li><a href="{{ $tab['url'] }}" @if ($tab['current']) aria-current="page" @endif>{{ $tab['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @elseif ($siteSettings->krs_number)
            <span class="bz-krs">KRS {{ $siteSettings->krs_number }}</span>
        @endif

        <div class="bz-tools">
            <div role="group" aria-label="Ułatwienia dostępu" class="flex items-center gap-1">
                <button type="button" class="bz-icon-btn" data-a11y-contrast="contrast-bw" aria-pressed="false" aria-label="Wersja kontrastowa (czarno-żółta)">
                    <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
                </button>
                <button type="button" class="bz-icon-btn" data-a11y-font="down" aria-label="Zmniejsz czcionkę">A-</button>
                <button type="button" class="bz-icon-btn" data-a11y-font="up" aria-label="Zwiększ czcionkę">A+</button>
            </div>

            @if ($bzSocial)
                <span class="bz-sep hidden md:block" aria-hidden="true"></span>
                <ul class="hidden items-center gap-1 md:flex" aria-label="Media społecznościowe">
                    @foreach ($bzSocial as [$url, $icon, $label])
                        <li><a href="{{ $url }}" target="_blank" rel="noopener" class="bz-icon-btn" aria-label="{{ $label }} (otwiera się w nowej karcie)">
                            <i class="{{ $icon }}" aria-hidden="true"></i></a></li>
                    @endforeach
                </ul>
            @endif

            @if ($bzSupportUrl)
                <span class="bz-sep hidden sm:block" aria-hidden="true"></span>
                <a href="{{ $bzSupportUrl }}" class="bz-btn bz-btn-primary bz-btn-sm">
                    <i class="fa-solid fa-heart" aria-hidden="true"></i> Wesprzyj nas
                </a>
            @endif
        </div>
    </div>
</div>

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

        <nav class="bz-nav hidden lg:block" aria-label="Nawigacja główna">
            @include('partials.main-nav-items', ['navItems' => $navItems ?? collect(), 'mobile' => false, 'navSoft' => true])
        </nav>

        <div class="flex flex-none items-center gap-2 {{ ($navItems ?? collect())->isEmpty() ? 'ml-auto' : 'ml-auto lg:ml-2' }}">
            <div class="relative">
                <button type="button" class="bz-round-btn" @click="searchOpen = !searchOpen; $nextTick(() => searchOpen && $refs.bzSearch.focus())"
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

            <button type="button" class="bz-round-btn lg:hidden" @click="mobileOpen = !mobileOpen"
                    :aria-expanded="mobileOpen" aria-controls="bz-mobile-menu" aria-label="Menu">
                <i class="fa-solid fa-bars" x-show="!mobileOpen" aria-hidden="true"></i>
                <i class="fa-solid fa-xmark" x-show="mobileOpen" x-cloak aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div id="bz-mobile-menu" class="bz-mobile lg:hidden" x-show="mobileOpen" x-cloak>
        <nav aria-label="Nawigacja główna (telefon)">
            @include('partials.main-nav-items', ['navItems' => $navItems ?? collect(), 'mobile' => true])
        </nav>
        @if ($bzSupportUrl)
            <a href="{{ $bzSupportUrl }}" class="bz-btn bz-btn-primary mt-4 w-full">
                <i class="fa-solid fa-heart" aria-hidden="true"></i> Wesprzyj nas
            </a>
        @endif
    </div>
</header>
