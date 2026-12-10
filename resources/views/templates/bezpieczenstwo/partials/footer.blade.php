{{--
    Stopka szablonu „bezpieczenstwo”: granatowa, z gradientową kreską (jak pod hero), logo, opisem i social media,
    kontaktem z danymi rejestrowymi, menu stopki i dolnym paskiem (deklaracja dostępności, mapa strony, cookies).
--}}
@include('templates.bezpieczenstwo.partials.styles')
@php
    $footerNavItems ??= collect();
    $bzSupportUrl = (class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null)
        ?? ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show') ? route('support.show') : null);
    try {
        $bzBipHref = ($siteSettings->bip_mode ?? 'internal') === 'external' || \Illuminate\Support\Facades\Route::has('bip') || $siteSettings->bipSite()
            ? $siteSettings->bipHref() : null;
    } catch (\Throwable) {
        $bzBipHref = null;
    }
    $bzBipExternal = filled($bzBipHref) && $siteSettings->bipIsExternal();
@endphp

<x-banner-zone name="footer" />

<footer class="bz-footer bz-scope" aria-label="Stopka strony">
    <div class="bz-footer-line" aria-hidden="true"></div>
    <div class="bz-wrap bz-footer-grid">
        <div>
            <a href="{{ site_home_url() }}" class="bz-logo" style="color:#fff" aria-label="{{ $siteSettings->site_name }} — strona główna">
                @if ($siteSettings->logoUrl())
                    <img src="{{ $siteSettings->logoUrl() }}" alt="" style="background:#fff;padding:.5rem">
                @else
                    <span class="bz-logo-mark" style="background:#fff;color:var(--bz-navy)" aria-hidden="true">{{ mb_substr($siteSettings->site_name, 0, 1) }}</span>
                    <span class="bz-logo-name">{{ $siteSettings->site_name }}</span>
                @endif
            </a>
            @if ($siteSettings->tagline)
                <p class="mt-4 max-w-sm leading-relaxed">{{ $siteSettings->tagline }}</p>
            @endif
            @if ($social = $siteSettings->socialLinks())
                <ul class="bz-social" aria-label="Media społecznościowe">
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
                    <span>{{ $siteSettings->contact_address }}@if ($siteSettings->contact_city)<br>{{ $siteSettings->contact_city }}@endif</span>
                @endif
                @if ($siteSettings->contact_phone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $siteSettings->contact_phone) }}">{{ $siteSettings->contact_phone }}</a>
                @endif
                @if ($siteSettings->contact_email)
                    <a href="mailto:{{ $siteSettings->contact_email }}" class="break-all">{{ $siteSettings->contact_email }}</a>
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
                @if ($siteSettings->isModuleEnabled('news'))
                    <li><a href="{{ route('news.index') }}">Aktualności</a></li>
                @endif
                @foreach ($footerNavItems->take(6) as $item)
                    <li><a href="{{ $item->url }}">{{ $item->label }}</a></li>
                @endforeach
                @if ($bzSupportUrl)
                    <li><a href="{{ $bzSupportUrl }}">Wesprzyj nas</a></li>
                @endif
                <li><a href="{{ route('contact.show') }}">Kontakt</a></li>
            </ul>
        </nav>
    </div>

    <div class="bz-footer-bottom">
        <div class="bz-wrap">
            <span>&copy; {{ now()->year }} {{ $siteSettings->site_name }}
                @if ($siteSettings->show_cms_credit ?? true)
                    &middot; Napędzane przez <strong>SektorCMS</strong> &middot; Projekt i wykonanie <a href="mailto:ziemowit.gil@gmail.com">Ziemowit Gil</a>
                @endif
            </span>
            <nav aria-label="Linki stopki">
                <ul>
                    @if ($bzBipHref)
                        <li><a href="{{ $bzBipHref }}" @if ($bzBipExternal) target="_blank" rel="noopener" @endif>Biuletyn Informacji Publicznej{!! $bzBipExternal ? '<span class="sr-only"> (otwiera się w nowej karcie)</span>' : '' !!}</a></li>
                    @endif
                    <li><a href="{{ route('accessibility.show') }}">Deklaracja dostępności</a></li>
                    <li><a href="{{ route('sitemap.page') }}">Mapa strony</a></li>
                    @if ($siteSettings->cookie_banner_enabled ?? true)
                        <li><button type="button" data-cookie-settings>Ustawienia cookies</button></li>
                    @endif
                </ul>
            </nav>
            <p>{!! \App\Support\AccessibilityPictograms::attribution() !!}</p>
        </div>
    </div>
</footer>
