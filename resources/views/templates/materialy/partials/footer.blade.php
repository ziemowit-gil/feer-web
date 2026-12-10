{{--
    Stopka szablonu „materialy”: ciemna (ink), z danymi witryny głównej (nazwa, adres, kontakt, linki ze stopki FEER),
    bo podserwis nie ma własnych danych organizacji. Linki względne prowadzą na adres witryny głównej.
    Style: partials/base-css (prefiks mt-).
--}}
@php
    $mtOrg = $siteSettings->parentSite ?? $siteSettings;
    $mtBase = $mtOrg->domain ? 'https://' . $mtOrg->domain : rtrim((string) config('app.url'), '/');
    $mtHref = fn (?string $url) => str_starts_with((string) $url, '/') && ! str_starts_with((string) $url, '//') ? $mtBase . $url : (string) $url;
    $mtLinks = \App\Models\NavItem::query()->where('site_id', $mtOrg->id)->where('location', 'footer')->where('is_active', true)
        ->orderBy('order')->get()->filter(fn ($item) => ! $item->module || $mtOrg->isModuleEnabled($item->module));
    $elPhone = $mtOrg->contact_phone;
    $elEmail = $mtOrg->contact_email;
    $elAddress = $mtOrg->hasOfficeAddress() ? $mtOrg->officeAddressLine() : $mtOrg->registeredAddressLine();
@endphp

@include('templates.materialy.partials.base-css')
<x-banner-zone name="footer" />

<footer class="mt mt-foot" aria-label="Stopka strony">
    <div class="mt-wrap mt-foot-grid">
        <div>
            <h2>{{ $mtOrg->site_name }}</h2>
            @if (filled($elAddress))<address>{{ $elAddress }}</address>@endif
            <p><a href="{{ $mtBase }}/">{{ parse_url($mtBase, PHP_URL_HOST) }}</a></p>
        </div>
        @if ($mtLinks->isNotEmpty())
            <nav aria-labelledby="mt-foot-links-h">
                <h2 id="mt-foot-links-h">Przydatne linki</h2>
                <ul>@foreach ($mtLinks as $item)<li><a href="{{ $mtHref($item->url) }}">{{ $item->label }}</a></li>@endforeach</ul>
            </nav>
        @endif
        @if (filled($elPhone) || filled($elEmail))
            <div>
                <h2>Kontakt</h2>
                @if (filled($elPhone))<p>Tel.: <a href="tel:{{ preg_replace('/\s+/', '', $elPhone) }}">{{ $elPhone }}</a></p>@endif
                @if (filled($elEmail))<p><a href="mailto:{{ $elEmail }}">{{ $elEmail }}</a></p>@endif
            </div>
        @endif
    </div>
    <div class="mt-foot-bar">
        <div class="mt-wrap mt-foot-bar-in">
            <span>&copy; {{ now()->year }} {{ $mtOrg->site_name }}@if ($siteSettings->show_cms_credit ?? true) &middot; Napędzane przez SektorCMS @endif</span>
            @if ($siteSettings->cookie_banner_enabled ?? true)<button type="button" data-cookie-settings>Ustawienia cookies</button>@endif
        </div>
    </div>
    @include('partials.pictograms-credit-inline')
</footer>
