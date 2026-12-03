{{--
    Strona główna szablonu „pietrus”.
    Treść pochodzi z istniejących modułów, bez nowych pól w ustawieniach:
      • hero — pierwszy slajd (Slider: tytuł, tekst, zdjęcie, dwa przyciski); bez slajdów: nazwa i opis witryny,
      • misja — pierwszy akapit strony „Nasza misja” (slug zawiera „misja”), duży pas zaraz pod hero,
      • „Jak pomagamy” — kolejne slajdy jako naprzemienne bloki zdjęcie + tekst (np. „Wsparcie dla dzieci”, „…dla rodziców”),
      • aktualności — trzy najnowsze wpisy,
      • wsparcie — KRS do 1,5% podatku, numer konta i przycisk „Wesprzyj nas” (moduł „Wsparcie”),
      • partnerzy — logotypy z modułu Partnerzy.
    Pusta sekcja się nie pokazuje.
--}}
@extends('layouts.site')

@section('title', $siteSettings->site_name)
@section('meta_description', $siteSettings->meta_description)

@section('content')
@php
    $ptSlides = $slides->values();
    $hero = $ptSlides->first();
    $pillars = $ptSlides->slice(1)->values();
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
    $ptAboutUrl = \App\Models\Page::forCurrentSite()->where('type', 'about')->where('is_published', true)->value('slug');
    $ptAboutUrl = $ptAboutUrl ? url($ptAboutUrl) : null;
    // Misja: akapity opublikowanej strony „Nasza misja” (do 5) jako slajdy — edytuje się ją w Stronach, bez nowego pola.
    $ptMissionPage = \App\Models\Page::forCurrentSite()->where('is_published', true)
        ->where(fn ($q) => $q->where('slug', 'nasza-misja')->orWhere('slug', 'misja')->orWhere('slug', 'like', '%-misja'))
        ->orderByRaw("slug = 'nasza-misja' desc")->first();
    $ptMission = [];
    if ($ptMissionPage) {
        preg_match_all('#<p[^>]*>(.*?)</p>#si', (string) $ptMissionPage->content, $ptM);
        $ptMission = collect($ptM[1] ?: [(string) $ptMissionPage->content])
            ->map(fn ($p) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($p), ENT_QUOTES | ENT_HTML5, 'UTF-8'))))
            ->filter(fn ($p) => mb_strlen($p) >= 40)
            ->take(5)->map(fn ($p) => \Illuminate\Support\Str::limit($p, 600))->values()->all();
    }
    // Zespół do pasa misji: osoby (zdjęcie + imię) ze strony z kartami .pt-person (np. „Nasi specjaliści”) — bez nowego pola.
    $ptTeamPage = \App\Models\Page::forCurrentSite()->where('is_published', true)->where('content', 'like', '%pt-person%')
        ->orderByRaw("slug = 'nasi-specjalisci' desc")->first();
    $ptTeam = [];
    $ptTeamCount = 0;
    if ($ptTeamPage) {
        $ptTeamCount = substr_count((string) $ptTeamPage->content, 'class="pt-person"');
        // Osoba: zdjęcie, imię (h2) i rola; zdjęcie użyte kilka razy to zastępcze z WordPressa — wtedy inicjały.
        preg_match_all('#<article class="pt-person"><img src="([^"]+)"[^>]*>\s*<div>\s*<h2>(.*?)</h2>(?:\s*<p class="pt-person-role">(.*?)</p>)?#su', (string) $ptTeamPage->content, $ptTm, PREG_SET_ORDER);
        $ptSrcCount = array_count_values(array_column($ptTm, 1));
        $ptDecode = fn ($s) => trim(html_entity_decode(strip_tags((string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $ptTeam = array_slice(array_map(function ($m) use ($ptSrcCount, $ptDecode) {
            $name = $ptDecode($m[2]);
            $bare = trim(preg_replace('/^(mgr|dr|lic\.|inż\.)\s+/iu', '', $name));
            $initials = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', $bare), 0, 2))));
            return ['src' => ($ptSrcCount[$m[1]] ?? 0) > 1 ? null : $m[1], 'name' => $name, 'role' => $ptDecode($m[3] ?? ''), 'initials' => $initials];
        }, $ptTm), 0, 4);
    }
@endphp

<div class="pt-scope">

    {{-- ── Hero ─────────────────────────────────────────────── --}}
    <section class="pt-hero" aria-labelledby="pt-hero-title">
        <div class="pt-wrap pt-hero-grid">
            <div>
                @if ($siteSettings->tagline && $hero?->title)
                    <span class="pt-eyebrow">{{ $siteSettings->site_name }}</span>
                @endif
                <h1 id="pt-hero-title">{{ $hero?->title ?: $siteSettings->site_name }}</h1>
                @if ($hero?->text || $siteSettings->tagline)
                    <p class="pt-lead max-w-xl">{{ $hero?->text ?: $siteSettings->tagline }}</p>
                @endif

                <div class="pt-hero-actions">
                    @if ($hero?->button_url && $hero?->button_label)
                        <a href="{{ $hero->button_url }}" class="pt-btn pt-btn-primary">
                            {{ $hero->button_label }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    @elseif ($ptSupportUrl)
                        <a href="{{ $ptSupportUrl }}" class="pt-btn pt-btn-primary">
                            <i class="fa-solid fa-heart" aria-hidden="true"></i> Wesprzyj nas
                        </a>
                    @endif
                    @if ($hero?->button2_url && $hero?->button2_label)
                        <a href="{{ $hero->button2_url }}" class="pt-btn pt-btn-ghost">{{ $hero->button2_label }}</a>
                    @elseif ($ptAboutUrl)
                        <a href="{{ $ptAboutUrl }}" class="pt-btn pt-btn-ghost">Poznaj nas</a>
                    @endif
                </div>
            </div>

            <div class="pt-hero-media">
                <svg class="pt-hero-dots" viewBox="0 0 120 120" aria-hidden="true" focusable="false">
                    <defs><pattern id="pt-dots" width="12" height="12" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="2" fill="currentColor"/></pattern></defs>
                    <rect width="120" height="120" fill="url(#pt-dots)"/>
                </svg>
                <span class="pt-hero-blob b1" aria-hidden="true"></span>
                <span class="pt-hero-blob b2" aria-hidden="true"></span>
                <div class="pt-hero-photo">
                    @if ($hero?->image_url)
                        <img src="{{ $hero->image_url }}" alt="{{ $hero->image_alt ?? '' }}" fetchpriority="high">
                    @elseif ($siteSettings->logoUrl())
                        <img src="{{ $siteSettings->logoUrl() }}" alt="" style="object-fit:contain;padding:18%">
                    @endif
                </div>
                @if ($siteSettings->krs_number)
                    <div class="pt-hero-badge">
                        <span class="i" aria-hidden="true"><i class="fa-solid fa-hand-holding-heart"></i></span>
                        <span><strong>Przekaż 1,5% podatku</strong><small>KRS {{ $siteSettings->krs_number }}</small></span>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ── Misja ────────────────────────────────────────────── --}}
    @if ($ptMission)
        <section class="pt-mission" aria-labelledby="pt-mission-title">
            <div class="pt-wrap pt-mission-grid">
                <div class="pt-mission-side">
                    <h2 id="pt-mission-title" class="pt-mission-label">
                        <i class="fa-solid fa-heart" aria-hidden="true"></i> Nasza misja
                    </h2>
                    @if ($ptTeamPage)
                        {{-- „Poznaj misję i zespół”: lista do 4 osób (zdjęcie albo inicjały, imię, rola) i dwa odnośniki. --}}
                        <div class="pt-mission-team">
                            <p class="pt-team-title">Nasz zespół</p>
                            @if ($ptTeam !== [])
                                <ul class="pt-team-list" role="list">
                                    @foreach ($ptTeam as $ptP)
                                        <li>
                                            @if ($ptP['src'])
                                                <img src="{{ $ptP['src'] }}" alt="" loading="lazy" width="48" height="48">
                                            @else
                                                <span class="pt-team-initials" aria-hidden="true">{{ $ptP['initials'] }}</span>
                                            @endif
                                            <span><strong>{{ $ptP['name'] }}</strong>@if ($ptP['role'] !== '')<small>{{ $ptP['role'] }}</small>@endif</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            <ul class="pt-team-links" role="list">
                                <li><a href="{{ $ptTeamPage->publicUrl() }}">Poznaj cały zespół{{ $ptTeamCount > count($ptTeam) ? ' (+'.($ptTeamCount - count($ptTeam)).')' : '' }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></li>
                                <li><a href="{{ $ptMissionPage->publicUrl() }}">Poznaj naszą misję <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></li>
                            </ul>
                        </div>
                    @endif
                </div>
                {{-- Slider bez automatycznego przewijania (WCAG 2.2.2): strzałki i kropki; wszystkie slajdy w jednej komórce
                     siatki, więc wysokość = najdłuższy akapit i nic nie skacze. Bez JS widać pierwszy slajd. --}}
                @php $ptN = count($ptMission); @endphp
                <div @if ($ptN > 1) x-data="{ i: 0, n: {{ $ptN }}, go(k) { this.i = (k + this.n) % this.n } }" role="region" aria-roledescription="karuzela" aria-label="Nasza misja" @endif>
                    <div class="pt-mission-slides" @if ($ptN > 1) aria-live="polite" @endif>
                        @foreach ($ptMission as $k => $ptText)
                            <p class="pt-mission-text pt-mission-slide {{ $k === 0 ? 'is-on' : '' }}"
                               @if ($ptN > 1) :class="{ 'is-on': i === {{ $k }} }" :aria-hidden="(i !== {{ $k }}).toString()" @if ($k > 0) aria-hidden="true" @endif
                               role="group" aria-roledescription="slajd" aria-label="{{ $k + 1 }} z {{ $ptN }}" @endif>{{ $ptText }}</p>
                        @endforeach
                    </div>
                    <div class="pt-mission-foot">
                        {{-- „Poznaj fundację” prowadzi do strony nadrzędnej misji (np. „O Fundacji”); misja i zespół mają linki obok. --}}
                        <a href="{{ ($ptMissionPage->parent_id ? \App\Models\Page::where('is_published', true)->find($ptMissionPage->parent_id) : null)?->publicUrl() ?? $ptMissionPage->publicUrl() }}" class="pt-btn pt-btn-light">
                            Poznaj fundację <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                        @if ($ptN > 1)
                            <div class="pt-mission-nav">
                                <button type="button" class="pt-mission-arrow" @click="go(i - 1)" aria-label="Poprzedni slajd misji"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></button>
                                <ul class="pt-mission-dots" role="list">
                                    @foreach ($ptMission as $k => $ptText)
                                        <li><button type="button" @click="go({{ $k }})" :aria-current="(i === {{ $k }}).toString()" aria-current="{{ $k === 0 ? 'true' : 'false' }}"><span class="sr-only">Slajd {{ $k + 1 }} z {{ $ptN }}</span></button></li>
                                    @endforeach
                                </ul>
                                <button type="button" class="pt-mission-arrow" @click="go(i + 1)" aria-label="Następny slajd misji"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ── Jak pomagamy ─────────────────────────────────────── --}}
    @if ($pillars->isNotEmpty())
        <section class="pt-section" aria-labelledby="pt-help-title">
            <div class="pt-wrap">
                <div class="mb-12 max-w-2xl">
                    <span class="pt-eyebrow">Nasze działania</span>
                    <h2 id="pt-help-title" class="pt-title">Jak pomagamy</h2>
                </div>
                <div>
                    @foreach ($pillars as $i => $slide)
                        <article class="pt-pillar">
                            <div class="pt-pillar-media">
                                @if ($slide->image_url)
                                    <img src="{{ $slide->image_url }}" alt="{{ $slide->image_alt ?? '' }}" loading="lazy">
                                @else
                                    <div class="ph" aria-hidden="true"><i class="fa-solid fa-hands-holding-child"></i></div>
                                @endif
                            </div>
                            <div>
                                <span class="pt-pillar-num" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                @if ($slide->title)
                                    <h3 class="pt-title" style="font-size:clamp(1.5rem,2.6vw,2.1rem)">{{ $slide->title }}</h3>
                                @endif
                                @if ($slide->text)
                                    <p class="pt-lead mt-4">{{ $slide->text }}</p>
                                @endif
                                @if ($slide->button_url)
                                    <a href="{{ $slide->button_url }}" class="pt-btn pt-btn-ghost mt-6">
                                        {{ $slide->button_label ?: 'Czytaj więcej' }}<span class="sr-only">: {{ $slide->title }}</span>
                                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ── Aktualności ──────────────────────────────────────── --}}
    @if ($newsItems->isNotEmpty())
        <section class="pt-section" style="background:var(--pt-cream)" aria-labelledby="pt-news-title">
            <div class="pt-wrap">
                <div class="pt-section-head">
                    <div>
                        <span class="pt-eyebrow">Co u nas słychać</span>
                        <h2 id="pt-news-title" class="pt-title">Aktualności</h2>
                    </div>
                    <a href="{{ route('news.index') }}" class="pt-link">Wszystkie aktualności <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="pt-cards">
                    @foreach ($newsItems as $item)
                        <article class="pt-card">
                            @php $img = $item->imageUrlOrDefault(); @endphp
                            <div @class(['pt-card-img', 'is-empty' => ! $img])>
                                @if ($img)
                                    <img src="{{ $img }}" alt="" loading="lazy">
                                @else
                                    <div class="pt-card-ph" aria-hidden="true"><i class="fa-regular fa-newspaper"></i></div>
                                @endif
                            </div>
                            <div class="pt-card-body">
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
            </div>
        </section>
    @endif

    {{-- ── Wsparcie: 1,5% i darowizny ───────────────────────── --}}
    @if ($siteSettings->krs_number || $siteSettings->bank_account_number || $ptSupportUrl)
        <section class="pt-section" aria-labelledby="pt-support-title">
            <div class="pt-wrap">
                <div class="pt-support">
                    <div>
                        <span class="pt-eyebrow">Każda pomoc ma znaczenie</span>
                        <h2 id="pt-support-title" class="pt-title">Wesprzyj naszą fundację</h2>
                        <p class="mt-4 max-w-xl">
                            Przekaż 1,5% podatku albo darowiznę. Dzięki Twojemu wsparciu możemy prowadzić zajęcia, terapię
                            i pomagać całym rodzinom.
                        </p>
                        @if ($ptSupportUrl)
                            <a href="{{ $ptSupportUrl }}" class="pt-btn pt-btn-light mt-6">
                                <i class="fa-solid fa-heart" aria-hidden="true" style="color:var(--pt-accent)"></i> Wesprzyj nas
                            </a>
                        @endif
                    </div>
                    @if ($siteSettings->krs_number || $siteSettings->bank_account_number)
                        <dl class="pt-krs">
                            @if ($siteSettings->krs_number)
                                <dt>Numer KRS do 1,5%</dt>
                                <dd>{{ $siteSettings->krs_number }}</dd>
                            @endif
                            @if ($siteSettings->bank_account_number)
                                <dt>Numer konta</dt>
                                <dd class="small">{{ $siteSettings->bank_account_number }}</dd>
                            @endif
                        </dl>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ── Partnerzy ────────────────────────────────────────── --}}
    @if ($partners->isNotEmpty())
        <section class="pt-section" style="padding-top:0" aria-labelledby="pt-partners-title">
            <div class="pt-wrap text-center">
                <span class="pt-eyebrow">Razem możemy więcej</span>
                <h2 id="pt-partners-title" class="pt-title mb-10">Partnerzy i darczyńcy</h2>
                <ul class="pt-partners">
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
