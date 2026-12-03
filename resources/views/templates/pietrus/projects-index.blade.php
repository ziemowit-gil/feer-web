{{--
    Lista działań (moduł „Działania”) w szablonie „pietrus” — prosty widok: kremowy pas z tytułem, potem siatka
    kart (zdjęcie, tytuł, krótki opis). Cała karta to jeden link; poddziałania są na stronie działania.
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
                <h1 class="pt-page-title">Działania</h1>
            </div>
        </header>

        <div class="pt-wrap pt-section" style="padding-top:2.5rem">
            @if ($projects->isEmpty())
                <p class="pt-lead">Nie ma jeszcze opisanych działań.</p>
            @else
                <ul class="pt-sa-grid" role="list">
                    @foreach ($projects as $project)
                        <li>
                            <a href="{{ site_route('projects.show', $project) }}" class="pt-sa-card">
                                @if ($project->image_url)
                                    <img src="{{ $project->image_url }}" alt="" loading="lazy" class="pt-sa-img">
                                @endif
                                <h2 class="pt-sa-title">{{ $project->title }}</h2>
                                @if ($project->excerpt)
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($project->excerpt), 160) }}</p>
                                @endif
                                <span class="pt-sa-more">Więcej <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($hasArchive)
                <p class="mt-10"><a href="{{ site_route('projects.archive') }}" class="pt-btn pt-btn-ghost">Działania zakończone</a></p>
            @endif
        </div>
    </div>
@endsection
