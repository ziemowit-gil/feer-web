{{--
    Strona główna szablonu „bezpieczenstwo” (dane: HomeController::bezpieczenstwoHome). Bez nowych pól w ustawieniach:
      • hero — pierwszy slajd, a bez slajdów najnowsza aktualność ze zdjęciem: duże zdjęcie i biała karta,
      • skróty — Aktualności, Wesprzyj nas, Newsletter (Kontakt, gdy któregoś modułu brak),
      • manifest — akapity strony „Misja” / „O nas” dużym krojem, linki z treści zostają podkreślone,
      • aktualności (3, bez tej z hero),
      • „Jak pomagamy” (jak na bezpieczenstwo.org) — ciemny blok: odbiorcy z zakładek paska górnego i do 4 usług
        (podstrony strony „nasze-uslugi”: tytuł, opis meta, ikona),
      • działania (3 aktywne z modułu Działania),
      • kolejne slajdy (od trzeciego) jako bloki zdjęcie + ciemna karta, drugi slajd jako ciemny baner, partnerzy.
    Pusta sekcja się nie pokazuje.
--}}
@extends('layouts.site')

@section('title', $siteSettings->site_name)
@section('meta_description', $siteSettings->meta_description)

@section('content')
@php
    $bzSupportUrl = (class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null)
        ?? ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show') ? route('support.show') : null);
    $bzShortcuts = collect([
        $siteSettings->isModuleEnabled('news') ? ['url' => route('news.index'), 'icon' => 'fa-solid fa-book-open', 'title' => 'Aktualności', 'text' => 'Czytaj i bądź na bieżąco'] : null,
        $bzSupportUrl ? ['url' => $bzSupportUrl, 'icon' => 'fa-solid fa-hand-holding-heart', 'title' => 'Wesprzyj nas', 'text' => 'Przekaż darowiznę albo 1,5% podatku'] : null,
        $siteSettings->isModuleEnabled('newsletter') && \Illuminate\Support\Facades\Route::has('newsletter.show') ? ['url' => route('newsletter.show'), 'icon' => 'fa-solid fa-at', 'title' => 'Newsletter', 'text' => 'Otrzymuj informacje o naszych działaniach'] : null,
        ['url' => route('contact.show'), 'icon' => 'fa-regular fa-envelope', 'title' => 'Kontakt', 'text' => 'Napisz albo zadzwoń do nas'],
    ])->filter()->take(3);
@endphp

<div class="bz-scope">

    {{-- ── Hero ─────────────────────────────────────────────── --}}
    <section class="bz-hero" aria-labelledby="bz-hero-title">
        <div class="bz-wrap">
            <div class="bz-hero-frame">
                @if ($hero['image'])
                    <img src="{{ $hero['image'] }}" alt="{{ $hero['image_alt'] }}" fetchpriority="high"
                         @if ($hero['focal']) style="object-position: {{ $hero['focal'] }}" @endif>
                @endif
                <div class="bz-hero-card">
                    @if ($hero['eyebrow'])
                        <span class="bz-eyebrow">{{ $hero['eyebrow'] }}</span>
                    @endif
                    <h1 id="bz-hero-title">{{ $hero['title'] }}</h1>
                    @if ($hero['text'])
                        <p>{{ $hero['text'] }}</p>
                    @endif
                    @if ($hero['url'])
                        <a href="{{ $hero['url'] }}" class="bz-btn bz-btn-primary">
                            {{ $hero['label'] }}<span class="sr-only">: {{ $hero['title'] }}</span>
                        </a>
                    @endif
                </div>
            </div>
            <div class="bz-hero-line" aria-hidden="true"></div>

            @if ($bzShortcuts->isNotEmpty())
                <nav aria-label="Na skróty">
                    <ul class="bz-shortcuts" role="list">
                        @foreach ($bzShortcuts as $s)
                            <li>
                                <a href="{{ $s['url'] }}" class="bz-shortcut">
                                    <i class="{{ $s['icon'] }}" aria-hidden="true"></i>
                                    <span><strong>{{ $s['title'] }}</strong><span>{{ $s['text'] }}</span></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
    </section>

    {{-- ── Manifest ─────────────────────────────────────────── --}}
    @if ($manifesto)
        <section class="bz-manifesto" aria-label="Nasza misja">
            <div class="bz-wrap">
                @if ($siteSettings->logoUrl())
                    <img src="{{ $siteSettings->logoUrl() }}" alt="" class="bz-manifesto-mark" loading="lazy">
                @endif
                <div class="bz-manifesto-text">
                    @foreach ($manifesto as $p)
                        <p>{!! $p !!}</p>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ── Aktualności ──────────────────────────────────────── --}}
    @if ($newsItems->isNotEmpty())
        <section class="bz-section" aria-labelledby="bz-news-title">
            <div class="bz-wrap">
                <div class="mb-10">
                    <span class="bz-eyebrow">Aktualności</span>
                    <h2 id="bz-news-title" class="bz-title">Co nowego</h2>
                </div>
                <div class="bz-cards">
                    @foreach ($newsItems as $item)
                        <article class="bz-card">
                            @php $img = $item->imageUrlOrDefault(); @endphp
                            <div class="bz-card-img">
                                @if ($img)
                                    <img src="{{ $img }}" alt="" loading="lazy">
                                @else
                                    <div class="bz-card-ph" aria-hidden="true"><i class="fa-regular fa-newspaper"></i></div>
                                @endif
                            </div>
                            <div class="bz-card-body">
                                @if ($item->published_at)
                                    <time datetime="{{ $item->published_at->toDateString() }}">{{ $item->published_at->translatedFormat('j F Y') }}</time>
                                @endif
                                <h3><a href="{{ route('news.show', $item) }}">{{ $item->title }}</a></h3>
                                @if ($item->excerpt)
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($item->excerpt), 140) }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="bz-center">
                    <a href="{{ route('news.index') }}" class="bz-btn bz-btn-ghost">Wszystkie aktualności</a>
                </div>
            </div>
        </section>
    @endif

    {{-- ── Jak pomagamy ─────────────────────────────────────── --}}
    @if ($services->isNotEmpty())
        <section class="bz-help" aria-labelledby="bz-help-title">
            <div class="bz-wrap bz-help-grid">
                <div>
                    <span class="bz-eyebrow">{{ $servicesPage->title }}</span>
                    <h2 id="bz-help-title" class="bz-title">Jak pomagamy</h2>
                    @if ($servicesPage->meta_description)
                        <p class="bz-intro">{{ $servicesPage->meta_description }}</p>
                    @endif
                    @if ($audiences->isNotEmpty())
                        <ul class="bz-checks" role="list" aria-label="Dla kogo">
                            @foreach ($audiences as $a)
                                <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i><a href="{{ $a['url'] }}">{{ $a['label'] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                    <a href="{{ $servicesPage->publicUrl() }}" class="bz-btn bz-btn-primary">Sprawdź, jak możemy pomóc</a>
                </div>
                <ul class="bz-services" role="list">
                    @foreach ($services as $svc)
                        <li class="bz-service">
                            <span class="bz-service-icon" aria-hidden="true">{{ icon_html(preg_replace('/^fa-(?!solid |regular |brands )/', 'fa-solid fa-', filled($svc['icon']) ? $svc['icon'] : 'fa-shield-halved')) }}</span>
                            <h3><a href="{{ $svc['url'] }}">{{ $svc['title'] }}</a></h3>
                            @if ($svc['text'])
                                <p>{{ $svc['text'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- ── Działania ────────────────────────────────────────── --}}
    @if ($projects->isNotEmpty())
        <section class="bz-section" aria-labelledby="bz-projects-title">
            <div class="bz-wrap">
                <div class="mb-10">
                    <span class="bz-eyebrow">Działania</span>
                    <h2 id="bz-projects-title" class="bz-title">Co robimy</h2>
                </div>
                <div class="bz-cards">
                    @foreach ($projects as $project)
                        <article class="bz-card">
                            <div class="bz-card-img">
                                @if ($project->image_url)
                                    <img src="{{ $project->image_url }}" alt="" loading="lazy">
                                @else
                                    <div class="bz-card-ph" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></div>
                                @endif
                            </div>
                            <div class="bz-card-body">
                                <h3><a href="{{ $project->publicUrl() }}">{{ $project->title }}</a></h3>
                                @if ($project->excerpt)
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($project->excerpt), 160) }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                @if (\Illuminate\Support\Facades\Route::has('projects.index'))
                    <div class="bz-center">
                        <a href="{{ route('projects.index') }}" class="bz-btn bz-btn-ghost">Wszystkie działania</a>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ── Bloki: zdjęcie + karta ───────────────────────────── --}}
    @if ($features->isNotEmpty())
        <section class="bz-statement" aria-labelledby="bz-statement-title">
            <div class="bz-wrap">
                <h2 id="bz-statement-title">{{ $siteSettings->tagline ?: 'Jak pracujemy' }}</h2>
                @foreach ($features as $i => $slide)
                    <article @class(['bz-feature', 'is-rev' => $i % 2 === 1, 'is-text' => ! $slide->image_url])>
                        @if ($slide->image_url)
                            <div class="bz-feature-media">
                                <img src="{{ $slide->image_url }}" alt="{{ $slide->image_alt ?? '' }}" loading="lazy">
                            </div>
                        @endif
                        <div class="bz-feature-card">
                            @if ($slide->title)
                                <h3>{{ $slide->title }}</h3>
                            @endif
                            @if ($slide->text)
                                <p>{{ $slide->text }}</p>
                            @endif
                            @if ($slide->button_url)
                                <a href="{{ $slide->button_url }}" class="bz-more">
                                    {{ $slide->button_label ?: 'Czytaj więcej' }}<span class="sr-only">: {{ $slide->title }}</span>
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ── Ciemny baner ─────────────────────────────────────── --}}
    @if ($band)
        <div class="bz-wrap">
            <section class="bz-band" aria-labelledby="bz-band-title">
                @if ($band->image_url)
                    <img src="{{ $band->image_url }}" alt="" loading="lazy">
                @endif
                <div class="bz-band-body">
                    <h2 id="bz-band-title">{{ $band->title }}</h2>
                    @if ($band->text)
                        <p>{{ $band->text }}</p>
                    @endif
                    @if ($band->button_url)
                        <a href="{{ $band->button_url }}" class="bz-btn bz-btn-pill">
                            {{ $band->button_label ?: 'Sprawdź' }}<span class="sr-only">: {{ $band->title }}</span>
                        </a>
                    @endif
                </div>
            </section>
        </div>
    @endif

    {{-- ── Partnerzy ────────────────────────────────────────── --}}
    @if ($partners->isNotEmpty())
        <section class="bz-section" style="padding-top:0" aria-labelledby="bz-partners-title">
            <div class="bz-wrap text-center">
                <span class="bz-eyebrow">Partnerzy</span>
                <h2 id="bz-partners-title" class="bz-title mb-10">Zaufali nam</h2>
                <ul class="bz-partners">
                    @foreach ($partners as $partner)
                        <li>
                            @if ($partner->url)
                                <a href="{{ $partner->url }}" target="_blank" rel="noopener">
                                    <img src="{{ $partner->logo_url }}" alt="{{ $partner->name }} (otwiera się w nowej karcie)" loading="lazy">
                                </a>
                            @else
                                <img src="{{ $partner->logo_url }}" alt="{{ $partner->name }}" loading="lazy">
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</div>
@endsection
