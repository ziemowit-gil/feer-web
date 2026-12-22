@extends('layouts.site')

@section('title', 'Projekty — ' . $siteSettings->site_name)
@section('meta_description', 'Projekty: ' . $projects->pluck('title')->implode(', ') . '.')

@section('content')
<div class="r4-scope r4-wrap r4-section">
    <h1 class="r4-title r4-title-xl">Projekty</h1>
    @forelse ($projects as $project)
        <article class="r4-strip">
            <div class="r4-strip-art" style="background: {{ \App\Support\Color::isValid($project->accent_color) ? $project->accent_color : '#13214d' }}">
                @if ($project->image_url)
                    <img src="{{ $project->image_url }}" alt="{{ $project->image_alt }}" @unless ($loop->first) loading="lazy" @endunless>
                @else
                    <span class="r4-ring" aria-hidden="true"></span>
                @endif
            </div>
            <div>
                <h2><a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></h2>
                @if ($teaser = $project->teaser(320))<p>{{ $teaser }}</p>@endif
                <span class="r4-more" aria-hidden="true">Poznaj projekt <i class="fa-solid fa-arrow-right"></i></span>
            </div>
        </article>
    @empty
        <p class="r4-intro">Nie ma jeszcze opublikowanych projektów.</p>
    @endforelse
    @if ($hasArchive)
        <p class="mt-12"><a class="r4-btn r4-btn-night" href="{{ route('projects.archive') }}">Zakończone projekty</a></p>
    @endif
</div>
@endsection
