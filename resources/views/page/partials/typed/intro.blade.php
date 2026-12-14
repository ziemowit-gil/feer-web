{{--
    Typ „Intro”: scena z dwiema połówkami (każda to jeden link), nagłówek na styku, znak w rogu, pod spodem
    opcjonalne banery i pas logotypów. Style są w page/intro.blade.php (strona samodzielna, bez nagłówka witryny).
    Napisy stoją zawsze na jednolitym polu w kolorze połowy, więc kontrast nie zależy od zdjęcia.
--}}
@php
    $intro ??= \App\PageTypes\Types\Intro::viewData($page, $siteSettings->site_name ?? null);
    // Adres w url('…') w atrybucie style: znaki, które mogłyby zamknąć url() albo deklarację, idą jako %XX.
    $cssUrl = fn (string $url) => strtr($url, ["'" => '%27', '"' => '%22', '(' => '%28', ')' => '%29', '\\' => '%5C', ' ' => '%20', ';' => '%3B', '<' => '%3C', '>' => '%3E']);
@endphp
<div class="intro-stage intro-stage--{{ $intro['layout'] }}{{ $intro['bg_image'] ? ' intro-stage--photo' : '' }}" data-page-type="intro"
    @if ($intro['bg_image']) style="--photo: url('{{ $cssUrl($intro['bg_image']) }}');" @endif>
    <header class="intro-head">
        <h1 class="intro-title{{ $intro['logo'] ? '' : ' intro-title--text' }}">
            @if ($intro['logo'])
                <img src="{{ $intro['logo'] }}" alt="{{ $intro['logo_alt'] }}" class="intro-logo">
            @else
                {{ $intro['heading'] }}
            @endif
        </h1>
        {{-- Kreska akcentu tylko pod nagłówkiem tekstem; pod logo jej nie ma. --}}
        @unless ($intro['logo'])<span class="intro-accent" aria-hidden="true"></span>@endunless
        @if ($intro['tagline'])<p class="intro-tagline">{{ $intro['tagline'] }}</p>@endif
    </header>

    <nav class="intro-nav" id="intro-wybor" aria-label="Wybierz część serwisu" tabindex="-1">
        <ul class="intro-halves" role="list">
            @foreach ($intro['halves'] as $half)
                <li>
                    <a href="{{ $half['url'] }}" class="intro-half intro-half--{{ $half['side'] }} intro-half--{{ $half['color'] }}{{ $half['image'] ? ' intro-half--photo' : '' }}"
                        aria-label="{{ $half['button'] }}: {{ $half['label'] }}"
                        style="--bg: {{ $half['bg'] }}; --ink: {{ $half['ink'] }}; --tint: {{ $half['tint'] }};@if ($half['image']) --photo: url('{{ $cssUrl($half['image']) }}');@endif">
                        <span class="intro-half-body">
                            <span class="intro-label">{{ $half['label'] }}</span>
                            <span class="intro-go">
                                @if ($half['side'] === 'left')<i class="fa-solid fa-arrow-left" aria-hidden="true"></i>@endif
                                {{ $half['button'] }}
                                @if ($half['side'] === 'right')<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>@endif
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    @if ($intro['badge'])
        <div class="intro-badge">
            @if ($intro['badge']['url'])
                <a href="{{ $intro['badge']['url'] }}"><img src="{{ $intro['badge']['image'] }}" alt="{{ $intro['badge']['alt'] ?: 'Więcej informacji' }}"></a>
            @else
                <img src="{{ $intro['badge']['image'] }}" alt="{{ $intro['badge']['alt'] }}">
            @endif
        </div>
    @endif

    @if ($siteSettings->cookie_banner_enabled ?? true)
        {{-- Stopki tu nie ma, więc zmiana decyzji o cookies ma własny przycisk (otwiera baner). --}}
        <button type="button" class="intro-cookies" data-cookie-settings>Ustawienia cookies</button>
    @endif
</div>

@if ($intro['banner_zone'])
    <x-banner-zone :name="$intro['banner_zone']" class="intro-banners" />
@endif

@if ($intro['logos'])
    <section class="intro-logos" aria-label="Logotypy">
        <ul role="list">
            @foreach ($intro['logos'] as $logo)
                <li>
                    @if ($logo['url'])
                        <a href="{{ $logo['url'] }}"><img src="{{ $logo['image'] }}" alt="{{ $logo['alt'] ?: 'Logotyp' }}" loading="lazy"></a>
                    @else
                        <img src="{{ $logo['image'] }}" alt="{{ $logo['alt'] }}" loading="lazy">
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
