{{--
    Działanie (moduł „Działania”) w szablonie „pietrus” — własny układ, inny niż podstrony i działania FEER:
    ciemny pas z okruszkami, numerem działania, tytułem i zajawką; pod nim treść na białej karcie wchodzącej na pas
    i z prawej panel „W skrócie” (poddziałania albo działanie nadrzędne, kontakt, wsparcie), na dole „Inne działania”.
    Kontrast: biały na #1f1b18 ≈ 17:1, #e7ddd5 ≈ 13:1, #ff8a4c ≈ 7,4:1.
--}}
@extends('layouts.site')

@section('title', ($project->meta_title ?: $project->title) . ' — ' . $siteSettings->site_name)
@section('meta_description', $project->meta_description ?: ($project->excerpt ? strip_tags($project->excerpt) : meta_excerpt($project->content)))

@php
    $ptParent = $project->parent_id ? $project->parent : null;
    $ptTop = \App\Models\Project::forCurrentSite()->where('is_published', true)->where('is_completed', false)
        ->whereNull('parent_id')->orderBy('order')->orderBy('title')->get();
    $ptIndex = $ptTop->search(fn ($p) => $p->is($ptParent ?? $project));
    $ptOthers = $ptTop->reject(fn ($p) => $p->is($ptParent ?? $project))->values();
    $ptLead = trim(strip_tags((string) $project->excerpt));
    // Zajawka wycięta z początku opisu (np. po przeniesieniu strony) nie jest powtarzana w pasie nad tym samym tekstem.
    $ptPlain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $project->content), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if ($ptLead !== '' && str_starts_with($ptPlain, mb_substr(rtrim($ptLead, '.…'), 0, 120))) {
        $ptLead = '';
    }
    $ptChildren = $project->publishedChildren;
    $ptSiblings = $ptParent ? $ptParent->publishedChildren->reject(fn ($p) => $p->is($project))->values() : collect();
    $ptSupportUrl = (class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null)
        ?? ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show') ? route('support.show') : null);
    $ptImg = $project->image_url;
    $ptContent = \App\Support\ShortcodeParser::render((string) $project->content);
    $ptHasContact = $project->show_coordinator && ($project->coordinator_name || $project->coordinator_email || $project->coordinator_phone);
@endphp

@section('content')
    @include('templates.pietrus.partials.styles')
    <div class="pt-scope">
        <header class="pt-act-hero">
            <div class="pt-wrap">
                <nav aria-label="Jesteś tutaj" class="pt-crumbs">
                    <ol>
                        <li><a href="{{ site_home_url() }}">Strona główna</a></li>
                        <li><a href="{{ site_route('projects.index') }}">Działania</a></li>
                        @if ($ptParent)
                            <li><a href="{{ site_route('projects.show', $ptParent) }}">{{ $ptParent->title }}</a></li>
                        @endif
                        <li aria-current="page">{{ $project->title }}</li>
                    </ol>
                </nav>
                <p class="pt-act-kicker">
                    @if ($ptParent)
                        Część działania „{{ $ptParent->title }}”
                    @elseif ($ptIndex !== false)
                        Działanie {{ str_pad((string) ($ptIndex + 1), 2, '0', STR_PAD_LEFT) }} z {{ str_pad((string) $ptTop->count(), 2, '0', STR_PAD_LEFT) }}
                    @else
                        Działanie
                    @endif
                </p>
                <h1 class="pt-act-h1">{{ $project->title }}</h1>
                @if ($ptLead !== '')<p class="pt-act-lead">{{ $ptLead }}</p>@endif
            </div>
        </header>

        <div class="pt-wrap pt-act-grid">
            <article class="pt-act-main">
                @if ($ptImg)
                    <img src="{{ $ptImg }}" alt="{{ $project->image_alt ?? '' }}" class="pt-act-photo">
                @endif
                @if (trim(strip_tags($ptContent, '<img><iframe>')) !== '')
                    <div class="pt-prose prose max-w-none">{!! $ptContent !!}</div>
                @endif
                @include('partials.attachments-list', ['attachments' => $project->attachments])
            </article>

            <aside class="pt-act-aside" aria-label="W skrócie">
                <p class="pt-act-aside-h">W skrócie</p>
                @if ($ptChildren->isNotEmpty())
                    <div class="pt-act-box">
                        <h2>W ramach działania</h2>
                        <ul>
                            @foreach ($ptChildren as $child)
                                <li><a href="{{ site_route('projects.show', $child) }}">{{ $child->title }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($ptParent)
                    <div class="pt-act-box">
                        <h2>Należy do działania</h2>
                        <ul>
                            <li><a href="{{ site_route('projects.show', $ptParent) }}">{{ $ptParent->title }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></li>
                            @foreach ($ptSiblings as $sib)
                                <li><a href="{{ site_route('projects.show', $sib) }}">{{ $sib->title }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="pt-act-box">
                    <h2>Kontakt</h2>
                    @if ($ptHasContact)
                        <p>
                            @if ($project->coordinator_name)<strong>{{ $project->coordinator_name }}</strong><br>@endif
                            @if ($project->coordinator_email)<a href="mailto:{{ $project->coordinator_email }}">{{ $project->coordinator_email }}</a><br>@endif
                            @if ($project->coordinator_phone)<a href="tel:{{ preg_replace('/\s+/', '', $project->coordinator_phone) }}">{{ $project->coordinator_phone }}</a>@endif
                        </p>
                    @else
                        <p>
                            @if ($siteSettings->contact_email)<a href="mailto:{{ $siteSettings->contact_email }}">{{ $siteSettings->contact_email }}</a><br>@endif
                            @if ($siteSettings->contact_phone)<a href="tel:{{ preg_replace('/\s+/', '', $siteSettings->contact_phone) }}">{{ $siteSettings->contact_phone }}</a>@endif
                        </p>
                    @endif
                </div>
                @if ($ptSupportUrl)
                    <div class="pt-act-box pt-act-support">
                        <h2>Wesprzyj to działanie</h2>
                        <p>Darowizna lub 1,5% podatku{{ $siteSettings->krs_number ? ' (KRS '.$siteSettings->krs_number.')' : '' }}.</p>
                        <a href="{{ $ptSupportUrl }}" class="pt-btn pt-btn-light pt-btn-sm">Wesprzyj nas</a>
                    </div>
                @endif
            </aside>
        </div>

        @if ($ptOthers->isNotEmpty())
            <section class="pt-act-others" aria-labelledby="pt-act-others-h">
                <div class="pt-wrap">
                    <h2 id="pt-act-others-h" class="pt-display">Inne działania</h2>
                    <ul class="pt-act-others-list" role="list">
                        @foreach ($ptOthers as $other)
                            <li><a href="{{ site_route('projects.show', $other) }}">
                                <span class="pt-act-others-num" aria-hidden="true">{{ str_pad((string) ($ptTop->search(fn ($p) => $p->is($other)) + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="pt-act-others-t">{{ $other->title }}</span>
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a></li>
                        @endforeach
                    </ul>
                    <p class="mt-6"><a href="{{ site_route('projects.index') }}" class="pt-btn pt-btn-ghost">Wszystkie działania</a></p>
                </div>
            </section>
        @endif
    </div>
@endsection
