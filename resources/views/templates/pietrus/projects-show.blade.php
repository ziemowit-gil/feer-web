{{--
    Działanie (moduł „Działania”) w szablonie „pietrus” — prosty widok: kremowy pas z okruszkami i tytułem,
    jedna kolumna treści (zdjęcie, opis, załączniki), pod nią poddziałania, kontakt i pozostałe działania jako zwykłe linki.
--}}
@extends('layouts.site')

@section('title', ($project->meta_title ?: $project->title) . ' — ' . $siteSettings->site_name)
@section('meta_description', $project->meta_description ?: ($project->excerpt ? strip_tags($project->excerpt) : meta_excerpt($project->content)))

@php
    $ptParent = $project->parent_id ? $project->parent : null;
    $ptChildren = $project->publishedChildren;
    $ptOthers = \App\Models\Project::forCurrentSite()->where('is_published', true)->where('is_completed', false)
        ->whereNull('parent_id')->orderBy('order')->orderBy('title')->get()
        ->reject(fn ($p) => $p->is($ptParent ?? $project))->values();
    $ptContent = \App\Support\ShortcodeParser::render((string) $project->content);
    $ptHasContact = $project->show_coordinator && ($project->coordinator_name || $project->coordinator_email || $project->coordinator_phone);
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
                        @if ($ptParent)
                            <li><a href="{{ site_route('projects.show', $ptParent) }}">{{ $ptParent->title }}</a></li>
                        @endif
                        <li aria-current="page">{{ $project->title }}</li>
                    </ol>
                </nav>
                <h1 class="pt-page-title">{{ $project->title }}</h1>
            </div>
        </header>

        <div class="pt-wrap pt-section pt-sa-body" style="padding-top:2.5rem">
            <article>
                @if ($project->image_url)
                    <img src="{{ $project->image_url }}" alt="{{ $project->image_alt ?? '' }}" class="pt-sa-photo">
                @endif
                @if (trim(strip_tags($ptContent, '<img><iframe>')) !== '')
                    <div class="pt-prose prose max-w-none">{!! $ptContent !!}</div>
                @endif
                @include('partials.attachments-list', ['attachments' => $project->attachments])
            </article>

            @if ($ptChildren->isNotEmpty())
                <section class="pt-sa-links" aria-labelledby="pt-sa-sub-h">
                    <h2 id="pt-sa-sub-h">W ramach działania</h2>
                    <ul>
                        @foreach ($ptChildren as $child)
                            <li><a href="{{ site_route('projects.show', $child) }}">{{ $child->title }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($ptHasContact)
                <section class="pt-sa-links" aria-labelledby="pt-sa-contact-h">
                    <h2 id="pt-sa-contact-h">Kontakt</h2>
                    <p>
                        @if ($project->coordinator_name)<strong>{{ $project->coordinator_name }}</strong><br>@endif
                        @if ($project->coordinator_email)<a href="mailto:{{ $project->coordinator_email }}">{{ $project->coordinator_email }}</a><br>@endif
                        @if ($project->coordinator_phone)<a href="tel:{{ preg_replace('/\s+/', '', $project->coordinator_phone) }}">{{ $project->coordinator_phone }}</a>@endif
                    </p>
                </section>
            @endif

            @if ($ptOthers->isNotEmpty())
                <section class="pt-sa-links" aria-labelledby="pt-sa-others-h">
                    <h2 id="pt-sa-others-h">Inne działania</h2>
                    <ul>
                        @foreach ($ptOthers as $other)
                            <li><a href="{{ site_route('projects.show', $other) }}">{{ $other->title }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
@endsection
