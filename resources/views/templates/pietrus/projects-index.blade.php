{{--
    Lista działań (moduł „Działania”) w szablonie „pietrus” — własny układ, inny niż lista FEER i podstrony:
    kremowy pas z tytułem, potem duże wiersze naprzemiennie (panel z numerem i ikoną albo zdjęciem po jednej stronie,
    opis po drugiej), poddziałania jako lista linków, przycisk „Poznaj działanie”. Na telefonie panel nad opisem.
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
                @if ($projects->isNotEmpty())
                    <p class="pt-lead max-w-3xl">{{ $projects->count() }} {{ trans_choice('obszar|obszary|obszarów', $projects->count()) }} naszej pracy z dziećmi, rodzicami i specjalistami.</p>
                @endif
            </div>
        </header>

        <div class="pt-wrap pt-section" style="padding-top:3rem">
            @if ($projects->isEmpty())
                <p class="pt-lead">Nie ma jeszcze opisanych działań.</p>
            @else
                <ol class="pt-acts" role="list">
                    @foreach ($projects as $project)
                        @php $img = $project->image_url; $num = str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT); @endphp
                        <li class="pt-act pt-act-{{ $loop->iteration % 3 }}">
                            <div class="pt-act-panel" aria-hidden="true">
                                @if ($img)
                                    <img src="{{ $img }}" alt="" loading="lazy">
                                @endif
                                <span class="pt-act-num">{{ $num }}</span>
                            </div>
                            <div class="pt-act-body">
                                <h2 class="pt-act-title"><a href="{{ site_route('projects.show', $project) }}">{{ $project->title }}</a></h2>
                                @if ($project->excerpt)
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($project->excerpt), 260) }}</p>
                                @endif
                                @if ($project->publishedChildren->isNotEmpty())
                                    <ul class="pt-act-subs" aria-label="W ramach działania {{ $project->title }}">
                                        @foreach ($project->publishedChildren as $child)
                                            <li><a href="{{ site_route('projects.show', $child) }}">{{ $child->title }}</a></li>
                                        @endforeach
                                    </ul>
                                @endif
                                <a href="{{ site_route('projects.show', $project) }}" class="pt-btn pt-btn-primary pt-act-more" aria-hidden="true" tabindex="-1">Poznaj działanie <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif

            @if ($hasArchive)
                <p class="mt-10"><a href="{{ site_route('projects.archive') }}" class="pt-btn pt-btn-ghost">Działania zakończone</a></p>
            @endif
        </div>
    </div>
@endsection
