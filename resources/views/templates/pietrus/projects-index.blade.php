{{--
    Lista działań (moduł „Działania”) w szablonie „pietrus”: kremowy pas z tytułem i karty jak w aktualnościach
    (zdjęcie albo kolorowe pole z ikoną, nazwa, zajawka, liczba poddziałań). Zakończone działania są w archiwum.
--}}
@extends('layouts.site')

@section('title', 'Działania — ' . $siteSettings->site_name)
@section('meta_description', 'Działania: ' . $siteSettings->site_name)

@section('content')
    @include('templates.pietrus.partials.styles')
    <div class="pt-scope">
        <header class="pt-page-head">
            <div class="pt-wrap">
                <nav aria-label="Jesteś tutaj" class="pt-crumbs">
                    <ol>
                        <li><a href="{{ site_home_url() }}">Strona główna</a></li>
                        <li aria-current="page">Działania</li>
                    </ol>
                </nav>
                <span class="pt-eyebrow">Jak pomagamy</span>
                <h1 class="pt-page-title">Działania</h1>
            </div>
        </header>

        <div class="pt-wrap pt-section" style="padding-top:2.5rem">
            @if ($projects->isEmpty())
                <p class="pt-lead">Nie ma jeszcze opisanych działań.</p>
            @else
                <div class="pt-cards">
                    @foreach ($projects as $project)
                        <article class="pt-card">
                            @php $img = $project->image_url; @endphp
                            <div @class(['pt-card-img', 'is-empty' => ! $img])>
                                @if ($img)
                                    <img src="{{ $img }}" alt="" loading="lazy">
                                @else
                                    <div class="pt-card-ph" aria-hidden="true"><i class="fa-solid fa-hands-holding-child"></i></div>
                                @endif
                            </div>
                            <div class="pt-card-body">
                                <h2 class="pt-card-title"><a href="{{ site_route('projects.show', $project) }}">{{ $project->title }}</a></h2>
                                @if ($project->excerpt)
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($project->excerpt), 160) }}</p>
                                @endif
                                @if ($project->publishedChildren->isNotEmpty())
                                    <p class="pt-card-sub">{{ $project->publishedChildren->pluck('title')->implode(' · ') }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            @if ($hasArchive)
                <p class="mt-10"><a href="{{ site_route('projects.archive') }}" class="pt-btn pt-btn-ghost">Działania zakończone</a></p>
            @endif
        </div>
    </div>
@endsection
