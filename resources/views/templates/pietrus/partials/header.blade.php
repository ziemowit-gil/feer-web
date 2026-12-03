{{--
    Nagłówek szablonu „pietrus”: ciemny pasek górny (e-mail, telefon, ułatwienia dostępu, social media,
    „Wesprzyj nas”) z pomarańczową kreską i biała, przyklejona belka z logo, menu (Ustawienia → Menu) i szukajką.
    Pasek górny jest nad landmarkiem „banner”, żeby przyklejała się tylko belka.
--}}
@include('templates.pietrus.partials.styles')
@php
    // „Wesprzyj nas”: aktywna zbiórka modułu „Darowizny i zbiórki”, w przeciwnym razie strona /wsparcie.
    $ptSupportUrl = (class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null)
        ?? ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show') ? route('support.show') : null);
    // BIP (moduł BIP, osobna witryna BIP albo zewnętrzny adres) — jak na pietrus.org.pl stale w pasku górnym i stopce.
    try {
        $ptBipHref = ($siteSettings->bip_mode ?? 'internal') === 'external' || \Illuminate\Support\Facades\Route::has('bip') || $siteSettings->bipSite()
            ? $siteSettings->bipHref() : null;
    } catch (\Throwable) {
        $ptBipHref = null;
    }
    $ptBipExternal = filled($ptBipHref) && $siteSettings->bipIsExternal();
    // Wbudowany BIP ze sprawozdaniami rocznymi: od razu do tabeli „Sprawozdania roczne” (jak /bip na pietrus.org.pl).
    if (filled($ptBipHref) && ! $ptBipExternal && ($siteSettings->bip_show_reports ?? true) && $siteSettings->isModuleEnabled('reports')
        && ! str_contains($ptBipHref, '#') && \App\Models\AnnualReport::published()->exists()) {
        $ptBipHref .= '#sprawozdania';
    }
    $ptSocial = $siteSettings->socialLinks(4);
@endphp
<div class="pt-topbar pt-scope">
        <div class="pt-wrap">
            <div class="pt-topbar-contact">
                @if ($siteSettings->contact_email)
                    <a href="mailto:{{ $siteSettings->contact_email }}">
                        <i class="fa-regular fa-envelope" aria-hidden="true"></i><span class="sr-only">E-mail: </span>{{ $siteSettings->contact_email }}
                    </a>
                @endif
                @if ($siteSettings->contact_phone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $siteSettings->contact_phone) }}">
                        <i class="fa-solid fa-phone" aria-hidden="true"></i><span class="sr-only">Telefon: </span>{{ $siteSettings->contact_phone }}
                    </a>
                @endif
            </div>

            <div class="pt-topbar-tools">
                <div role="group" aria-label="Ułatwienia dostępu" class="flex items-center gap-1.5">
                    <button type="button" class="pt-icon-btn" data-a11y-contrast="contrast-bw" aria-pressed="false" aria-label="Wersja kontrastowa (czarno-żółta)">
                        <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="pt-icon-btn" data-a11y-font="down" aria-label="Zmniejsz czcionkę">A-</button>
                    <button type="button" class="pt-icon-btn" data-a11y-font="up" aria-label="Zwiększ czcionkę">A+</button>
                    <button type="button" class="pt-icon-btn hidden sm:inline-flex" data-a11y-underline-links aria-pressed="false" aria-label="Podkreśl linki">
                        <i class="fa-solid fa-link" aria-hidden="true"></i>
                    </button>
                </div>

                @if ($ptBipHref)
                    <span class="pt-sep" aria-hidden="true"></span>
                    <a href="{{ $ptBipHref }}" class="pt-bip" @if ($ptBipExternal) target="_blank" rel="noopener" @endif>
                        <span aria-hidden="true">BIP</span><span class="sr-only">Biuletyn Informacji Publicznej{{ $ptBipExternal ? ' (otwiera się w nowej karcie)' : '' }}</span>
                    </a>
                @endif

                @if ($ptSocial)
                    <span class="pt-sep hidden md:block" aria-hidden="true"></span>
                    <ul class="hidden items-center gap-1.5 md:flex" aria-label="Media społecznościowe">
                        @foreach ($ptSocial as [$url, $icon, $label])
                            <li><a href="{{ $url }}" target="_blank" rel="noopener" class="pt-icon-btn" aria-label="{{ $label }} (otwiera się w nowej karcie)">
                                <i class="{{ $icon }}" aria-hidden="true"></i></a></li>
                        @endforeach
                    </ul>
                @endif

                @if ($ptSupportUrl)
                    <span class="pt-sep hidden sm:block" aria-hidden="true"></span>
                    <a href="{{ $ptSupportUrl }}" class="pt-btn pt-btn-primary pt-btn-sm">
                        <i class="fa-solid fa-heart" aria-hidden="true"></i> Wesprzyj nas
                    </a>
                @endif
            </div>
        </div>
</div>

<header class="pt-header pt-scope" x-data="{ mobileOpen: false, searchOpen: false }"
        @keydown.escape="mobileOpen = false; searchOpen = false">
        <div class="pt-wrap pt-header-row">
            <a href="{{ site_home_url() }}" class="pt-logo" aria-label="{{ $siteSettings->site_name }} — strona główna">
                @if ($siteSettings->logoUrl())
                    <img src="{{ $siteSettings->logoUrl() }}" alt="{{ $siteSettings->logoAltText() }}">
                @else
                    <span class="pt-logo-mark" aria-hidden="true">{{ mb_substr($siteSettings->site_name, 0, 1) }}</span>
                @endif
                @if (! $siteSettings->logoUrl() || ! $siteSettings->showLogoOnly())
                    <span class="hidden sm:block">
                        @unless ($siteSettings->logoUrl())
                            <span class="pt-logo-name">{{ $siteSettings->site_name }}</span>
                        @endunless
                        @if ($siteSettings->tagline && ! $siteSettings->logoUrl())
                            <span class="pt-logo-tag">{{ $siteSettings->tagline }}</span>
                        @endif
                    </span>
                @endif
            </a>

            <nav class="pt-nav hidden lg:block" aria-label="Nawigacja główna">
                @include('partials.main-nav-items', ['navItems' => $navItems ?? collect(), 'mobile' => false, 'navSoft' => true])
            </nav>

            <div class="flex flex-none items-center gap-2 {{ ($navItems ?? collect())->isEmpty() ? 'ml-auto' : 'ml-auto lg:ml-2' }}">
                <div class="relative">
                    <button type="button" class="pt-round-btn" @click="searchOpen = !searchOpen; $nextTick(() => searchOpen && $refs.ptSearch.focus())"
                            :aria-expanded="searchOpen" aria-controls="pt-search-panel" aria-label="Szukaj w serwisie">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    </button>
                    <div id="pt-search-panel" class="pt-search-panel" x-show="searchOpen" x-cloak x-transition @click.outside="searchOpen = false">
                        <form action="{{ route('search') }}" method="GET" role="search">
                            <label for="pt-search-input" class="sr-only">Szukaj w serwisie</label>
                            <input id="pt-search-input" x-ref="ptSearch" type="search" name="q" value="{{ request('q') }}" placeholder="Czego szukasz?">
                            <button type="submit" aria-label="Szukaj"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                        </form>
                    </div>
                </div>

                <button type="button" class="pt-round-btn lg:hidden" @click="mobileOpen = !mobileOpen"
                        :aria-expanded="mobileOpen" aria-controls="pt-mobile-menu" aria-label="Menu">
                    <i class="fa-solid fa-bars" x-show="!mobileOpen" aria-hidden="true"></i>
                    <i class="fa-solid fa-xmark" x-show="mobileOpen" x-cloak aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div id="pt-mobile-menu" class="pt-mobile lg:hidden" x-show="mobileOpen" x-cloak>
            <nav aria-label="Nawigacja główna (telefon)">
                @include('partials.main-nav-items', ['navItems' => $navItems ?? collect(), 'mobile' => true])
            </nav>
            @if ($ptSupportUrl)
                <a href="{{ $ptSupportUrl }}" class="pt-btn pt-btn-primary mt-4 w-full">
                    <i class="fa-solid fa-heart" aria-hidden="true"></i> Wesprzyj nas
                </a>
            @endif
        </div>
</header>
