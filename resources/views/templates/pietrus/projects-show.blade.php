{{--
    Działanie (moduł „Działania”) w szablonie „pietrus” — w tym samym układzie co podstrony: kremowy pas z okruszkami,
    tytułem i zajawką, menu boczne z wszystkimi działaniami (poddziałania bieżącej gałęzi rozwinięte) i ramką
    „Chcesz pomóc?”, a w treści zdjęcie, opis, poddziałania, załączniki i kontakt do koordynatora.
--}}
@extends('layouts.site')

@section('title', ($project->meta_title ?: $project->title) . ' — ' . $siteSettings->site_name)
@section('meta_description', $project->meta_description ?: ($project->excerpt ? strip_tags($project->excerpt) : meta_excerpt($project->content)))

@php
    $ptRoot = $project->parent_id ? $project->parent : $project;
    $ptItems = \App\Models\Project::forCurrentSite()->where('is_published', true)->where('is_completed', false)
        ->whereNull('parent_id')->with('publishedChildren')->orderBy('order')->orderBy('title')->get();
    $ptLead = trim(strip_tags((string) $project->excerpt));
    // Zajawka wycięta z początku opisu (np. po przeniesieniu strony) nie jest powtarzana w pasie nad tym samym tekstem.
    $ptPlain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $project->content), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if ($ptLead !== '' && str_starts_with($ptPlain, mb_substr(rtrim($ptLead, '.…'), 0, 120))) {
        $ptLead = '';
    }
    $ptChildren = $project->publishedChildren;
    $ptSupportUrl = (class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null)
        ?? ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show') ? route('support.show') : null);
    $ptImg = $project->image_url;
    $ptContent = \App\Support\ShortcodeParser::render((string) $project->content);
@endphp

@section('content')
    @include('templates.pietrus.partials.styles')
    <div class="pt-scope">
        <header class="pt-page-head">
            <div class="pt-wrap">
                <nav aria-label="Jesteś tutaj" class="pt-crumbs">
                    <ol>
                        <li><a href="{{ site_home_url() }}">Strona główna</a></li>
                        <li><a href="{{ site_route('projects.index') }}">Działania</a></li>
                        @if ($project->parent_id && $project->parent)
                            <li><a href="{{ site_route('projects.show', $project->parent) }}">{{ $project->parent->title }}</a></li>
                        @endif
                        <li aria-current="page">{{ $project->title }}</li>
                    </ol>
                </nav>
                <span class="pt-eyebrow">{{ $project->parent_id && $project->parent ? $project->parent->title : 'Działania' }}</span>
                <h1 class="pt-page-title">{{ $project->title }}</h1>
                @if ($ptLead !== '')<p class="pt-lead max-w-3xl">{{ $ptLead }}</p>@endif
            </div>
        </header>

        <div class="pt-wrap pt-page-grid has-nav">
            <aside class="pt-side" x-data="{ open: false }">
                <nav aria-labelledby="pt-side-title">
                    <button type="button" class="pt-side-toggle" @click="open = !open" :aria-expanded="open" aria-controls="pt-side-list">
                        <span id="pt-side-title">Działania</span>
                        <i class="fa-solid fa-chevron-down" :class="open && 'rotate-180'" aria-hidden="true"></i>
                    </button>
                    <p class="pt-side-head" aria-hidden="true"><a href="{{ site_route('projects.index') }}" tabindex="-1">Działania</a></p>
                    <ul id="pt-side-list" class="pt-side-list" :class="open && 'is-open'">
                        <li class="lg:hidden"><a href="{{ site_route('projects.index') }}">Wszystkie działania</a></li>
                        @foreach ($ptItems as $item)
                            @php $isCurrent = $item->is($project); $inTrail = $isCurrent || $item->is($ptRoot); @endphp
                            <li>
                                <a href="{{ site_route('projects.show', $item) }}" @if ($isCurrent) aria-current="page" @endif @class(['is-trail' => $inTrail && ! $isCurrent])>
                                    <span>{{ $item->nav_title ?: $item->title }}</span>
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                                @if ($inTrail && $item->publishedChildren->isNotEmpty())
                                    <ul class="pt-side-sub">
                                        @foreach ($item->publishedChildren as $kid)
                                            <li><a href="{{ site_route('projects.show', $kid) }}" @if ($kid->is($project)) aria-current="page" @endif><span>{{ $kid->nav_title ?: $kid->title }}</span></a></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>

                @if ($ptSupportUrl)
                    <div class="pt-side-cta">
                        <p class="pt-display">Chcesz pomóc?</p>
                        <p>Wesprzyj nasze działania darowizną lub 1,5% podatku{{ $siteSettings->krs_number ? ' (KRS '.$siteSettings->krs_number.')' : '' }}.</p>
                        <a href="{{ $ptSupportUrl }}" class="pt-btn pt-btn-light pt-btn-sm">Wesprzyj nas</a>
                    </div>
                @endif
            </aside>

            <article class="pt-page-main">
                @if ($ptImg)
                    <img src="{{ $ptImg }}" alt="{{ $project->image_alt ?? '' }}" class="pt-news-photo">
                @endif

                @if (trim(strip_tags($ptContent, '<img><iframe>')) !== '')
                    <div class="pt-prose prose max-w-none">{!! $ptContent !!}</div>
                @endif

                @if ($ptChildren->isNotEmpty())
                    <section class="pt-proj-children" aria-labelledby="pt-proj-children-h">
                        <h2 id="pt-proj-children-h" class="pt-display">W ramach tego działania</h2>
                        <div class="pt-cards">
                            @foreach ($ptChildren as $child)
                                <article class="pt-card">
                                    <div class="pt-card-body">
                                        <h3 class="pt-card-title"><a href="{{ site_route('projects.show', $child) }}">{{ $child->title }}</a></h3>
                                        @if ($child->excerpt)<p>{{ \Illuminate\Support\Str::limit(strip_tags($child->excerpt), 140) }}</p>@endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @include('partials.attachments-list', ['attachments' => $project->attachments])

                @if ($project->show_coordinator && ($project->coordinator_name || $project->coordinator_email || $project->coordinator_phone))
                    <section class="pt-proj-contact" aria-labelledby="pt-proj-contact-h">
                        <h2 id="pt-proj-contact-h" class="pt-display">Kontakt w sprawie działania</h2>
                        <p>
                            @if ($project->coordinator_name)<strong>{{ $project->coordinator_name }}</strong><br>@endif
                            @if ($project->coordinator_email)<a href="mailto:{{ $project->coordinator_email }}">{{ $project->coordinator_email }}</a><br>@endif
                            @if ($project->coordinator_phone)<a href="tel:{{ preg_replace('/\s+/', '', $project->coordinator_phone) }}">{{ $project->coordinator_phone }}</a>@endif
                        </p>
                    </section>
                @endif
            </article>
        </div>
    </div>
@endsection
