{{--
    Stopka szablonu „pietrus”: grafitowa, z logo i opisem, danymi kontaktowymi i rejestrowymi (KRS, NIP, REGON),
    menu stopki (Ustawienia → Menu, „Stopka”), okrągłymi ikonami social media i dolnym paskiem
    (deklaracja dostępności, mapa strony, cookies). Przycisk „Do góry” w rogu.
--}}
@include('templates.pietrus.partials.styles')
@php
    $footerNavItems ??= collect();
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
@endphp

<x-banner-zone name="footer" />

<footer class="pt-footer pt-scope" aria-label="Stopka strony">
    <div class="pt-wrap pt-footer-grid">
        <div>
            <a href="{{ site_home_url() }}" class="pt-logo" aria-label="{{ $siteSettings->site_name }} — strona główna">
                @if ($siteSettings->logoUrl())
                    <img src="{{ $siteSettings->logoUrl() }}" alt="" class="rounded-xl bg-white p-2">
                @else
                    <span class="pt-logo-mark" aria-hidden="true">{{ mb_substr($siteSettings->site_name, 0, 1) }}</span>
                    <span class="pt-logo-name" style="color:#fff">{{ $siteSettings->site_name }}</span>
                @endif
            </a>
            @if ($siteSettings->tagline)
                <p class="mt-4 max-w-sm leading-relaxed">{{ $siteSettings->tagline }}</p>
            @endif

            @if ($social = $siteSettings->socialLinks())
                <ul class="pt-social" aria-label="Media społecznościowe">
                    @foreach ($social as [$url, $icon, $label])
                        <li><a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ $label }} (otwiera się w nowej karcie)">
                            <i class="{{ $icon }}" aria-hidden="true"></i></a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            <h2>Kontakt</h2>
            <address>
                @if ($siteSettings->contact_address)
                    <span class="flex gap-2"><i class="fa-solid fa-location-dot mt-1" aria-hidden="true"></i>
                        <span>{{ $siteSettings->contact_address }}@if ($siteSettings->contact_city)<br>{{ $siteSettings->contact_city }}@endif</span></span>
                @endif
                @if ($siteSettings->contact_phone)
                    <span class="flex gap-2"><i class="fa-solid fa-phone mt-1" aria-hidden="true"></i>
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $siteSettings->contact_phone) }}">{{ $siteSettings->contact_phone }}</a></span>
                @endif
                @if ($siteSettings->contact_email)
                    <span class="flex gap-2"><i class="fa-regular fa-envelope mt-1" aria-hidden="true"></i>
                        <a href="mailto:{{ $siteSettings->contact_email }}" class="break-all">{{ $siteSettings->contact_email }}</a></span>
                @endif
            </address>
            @if ($siteSettings->hasRegistryData())
                <p class="mt-4 text-sm leading-relaxed">
                    @if ($siteSettings->krs_number)KRS: {{ $siteSettings->krs_number }}<br>@endif
                    @if ($siteSettings->nip_number)NIP: {{ $siteSettings->nip_number }}<br>@endif
                    @if ($siteSettings->regon_number)REGON: {{ $siteSettings->regon_number }}@endif
                </p>
            @endif
        </div>

        <nav aria-label="Na skróty">
            <h2>Na skróty</h2>
            <ul>
                <li><a href="{{ site_home_url() }}">Strona główna</a></li>
                @if ($siteSettings->isModuleEnabled('news'))
                    <li><a href="{{ route('news.index') }}">Aktualności</a></li>
                @endif
                @foreach ($footerNavItems->take(6) as $item)
                    <li><a href="{{ $item->url }}">{{ $item->label }}</a></li>
                @endforeach
                @if ($ptSupportUrl)
                    <li><a href="{{ $ptSupportUrl }}">Wesprzyj nas</a></li>
                @endif
                <li><a href="{{ route('contact.show') }}">Kontakt</a></li>
            </ul>
        </nav>
    </div>

    <div class="pt-footer-bottom">
        <div class="pt-wrap">
            <span>&copy; {{ now()->year }} {{ $siteSettings->site_name }}</span>
            <nav aria-label="Linki stopki">
                <ul>
                    @if ($ptBipHref)
                        <li><a href="{{ $ptBipHref }}" @if ($ptBipExternal) target="_blank" rel="noopener" @endif>Biuletyn Informacji Publicznej{!! $ptBipExternal ? '<span class="sr-only"> (otwiera się w nowej karcie)</span>' : '' !!}</a></li>
                    @endif
                    <li><a href="{{ route('accessibility.show') }}">Deklaracja dostępności</a></li>
                    <li><a href="{{ route('sitemap.page') }}">Mapa strony</a></li>
                    @if ($siteSettings->cookie_banner_enabled ?? true)
                        <li><button type="button" data-cookie-settings>Ustawienia cookies</button></li>
                    @endif
                </ul>
            </nav>
            @if ($siteSettings->show_cms_credit ?? true)
                {{-- Jak w szablonie Kreatywnych: znak weCMS i autor (ustawienie „Pokaż nazwę CMS w stopce”). --}}
                <p class="pt-credit">
                    @include('partials.wecms-mark', ['bg' => '#fff6ef', 'fg' => '#b83a07'])
                    <a href="https://ziemowitgil.pl" target="_blank" rel="noopener">Projekt i wykonanie: Ziemowit Gil<span class="sr-only"> (otwiera się w nowej karcie)</span></a>
                </p>
            @endif
            {{-- Podpis piktogramów dostępności (wymóg licencji CC BY-SA 4.0), w stopce zamiast paska pod nią. --}}
            <p class="pt-pictograms">{!! \App\Support\AccessibilityPictograms::attribution() !!}</p>
        </div>
    </div>

    <button type="button" class="pt-top" x-data="{ show: false }" x-show="show" x-cloak
            @scroll.window="show = window.scrollY > 600"
            @click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); document.getElementById('main-content')?.focus?.()"
            aria-label="Przewiń do góry strony">
        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
    </button>
</footer>
