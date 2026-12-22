{{-- Stopka szablonu „ready4it”: znak i social media, dane fundacji, projekty, dokumenty (menu stopki), dolny pasek. --}}
@include('templates.ready4it.partials.styles')
@php
    $footerNavItems ??= collect();
    $r4Projects = $siteSettings->isModuleEnabled('projects') ? \App\Support\Ready4it::projects(6) : collect();
    try {
        $r4BipHref = ($siteSettings->bip_mode ?? 'internal') === 'external' || $siteSettings->bipSite() ? $siteSettings->bipHref() : null;
    } catch (\Throwable) {
        $r4BipHref = null;
    }
@endphp

<x-banner-zone name="footer" />

<footer class="r4-footer r4-scope r4-dark" aria-label="Stopka strony">
    <div class="r4-wrap r4-footer-grid">
        <div>
            <a href="{{ site_home_url() }}" class="r4-logo" aria-label="{{ $siteSettings->site_name }} — strona główna">
                @if ($siteSettings->logoUrl())
                    <img src="{{ $siteSettings->logoUrl() }}" alt="">
                @else
                    @include('templates.ready4it.partials.wordmark')
                @endif
            </a>
            @if ($siteSettings->tagline)
                <p class="mt-4 max-w-sm leading-relaxed">{{ $siteSettings->tagline }}</p>
            @endif
            @include('templates.ready4it.partials.social')
        </div>

        <div>
            <h2>{{ $siteSettings->site_name }}</h2>
            <address>
                @if ($siteSettings->contact_address){{ $siteSettings->contact_address }}<br>@endif
                @if ($siteSettings->contact_city){{ $siteSettings->contact_city }}<br>@endif
                @if ($siteSettings->contact_phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $siteSettings->contact_phone) }}">{{ $siteSettings->contact_phone }}</a><br>@endif
                @if ($siteSettings->contact_email)<a href="mailto:{{ $siteSettings->contact_email }}">{{ $siteSettings->contact_email }}</a>@endif
            </address>
            @if ($siteSettings->hasRegistryData())
                <p class="mt-4 leading-relaxed">
                    @if ($siteSettings->krs_number)KRS: {{ $siteSettings->krs_number }}<br>@endif
                    @if ($siteSettings->nip_number)NIP: {{ $siteSettings->nip_number }}<br>@endif
                    @if ($siteSettings->regon_number)REGON: {{ $siteSettings->regon_number }}@endif
                </p>
            @endif
        </div>

        @if ($r4Projects->isNotEmpty())
            <nav aria-label="Projekty">
                <h2>Projekty</h2>
                <ul>
                    @foreach ($r4Projects as $project)
                        <li><a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <nav aria-label="Dokumenty i informacje">
            <h2>Dokumenty</h2>
            <ul>
                @foreach ($footerNavItems as $item)
                    <li><a href="{{ site_href($item->url) }}">{{ $item->label }}</a></li>
                @endforeach
                @if ($r4BipHref)
                    <li><a href="{{ $r4BipHref }}">Biuletyn Informacji Publicznej</a></li>
                @endif
                <li><a href="{{ route('accessibility.show') }}">Deklaracja dostępności</a></li>
            </ul>
        </nav>
    </div>

    <div class="r4-wrap r4-footer-bottom">
        <span>&copy; {{ now()->year }} {{ $siteSettings->site_name }}
            @if ($siteSettings->show_cms_credit ?? true)
                &middot; Napędzane przez <strong>SektorCMS</strong> &middot; Projekt i wykonanie <a href="mailto:ziemowit.gil@gmail.com">Ziemowit Gil</a>
            @endif
        </span>
        <ul>
            <li><a href="{{ route('sitemap.page') }}">Mapa strony</a></li>
            @if ($siteSettings->cookie_banner_enabled ?? true)
                <li><button type="button" data-cookie-settings>Ustawienia cookies</button></li>
            @endif
        </ul>
        <p>{!! \App\Support\AccessibilityPictograms::attribution() !!}</p>
    </div>
</footer>
