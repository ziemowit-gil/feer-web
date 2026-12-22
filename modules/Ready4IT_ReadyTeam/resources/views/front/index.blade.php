{{-- Strona zespołu (szablon „ready4it”): grupy, w nich portrety z rolą; opis i LinkedIn po rozwinięciu. --}}
@extends('layouts.site')

@section('title', 'ReadyTeam — ' . $siteSettings->site_name)
@section('meta_description', 'Ludzie, którzy tworzą ' . $siteSettings->site_name . ': ' . $groups->pluck('name')->implode(', ') . '.')

@section('content')
<div class="r4-scope">
    <header class="r4-hero r4-dark r4-contact-head">
        <span class="r4-ring" aria-hidden="true"></span>
        <div class="r4-wrap">
            <h1>ReadyTeam</h1>
            <p class="r4-hero-text">Ludzie, dzięki którym spotkania dochodzą do skutku. Wybierz osobę, żeby poznać ją bliżej.</p>
            @if ($groups->count() > 1)
                <nav class="r4-btns" aria-label="Grupy">
                    @foreach ($groups as $group)<a class="r4-btn r4-btn-quiet r4-btn-sm" href="#grupa-{{ $group->id }}">{{ $group->name }}</a>@endforeach
                </nav>
            @endif
        </div>
    </header>

    <div class="r4-wrap r4-team">
        @forelse ($groups as $group)
            <section id="grupa-{{ $group->id }}" aria-labelledby="grupa-{{ $group->id }}-h">
                <h2 id="grupa-{{ $group->id }}-h" class="r4-title">{{ $group->name }}</h2>
                <ul class="r4-team-grid" role="list">
                    @foreach ($group->members as $member)
                        <li>
                            @if ($photo = $member->photoUrl())
                                <img src="{{ $photo }}" alt="{{ $member->name }}" width="900" height="900" @unless ($loop->parent->first) loading="lazy" @endunless>
                            @else
                                <span class="r4-team-ph" aria-hidden="true">{{ $member->initials() }}</span>
                            @endif
                            <h3>{{ $member->name }}</h3>
                            @if ($member->role)<p class="r4-team-role">{{ $member->role }}</p>@endif
                            @if ($member->bio)
                                <details>
                                    <summary><span>Poznaj bliżej<span class="sr-only">: {{ $member->name }}</span></span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary>
                                    <p>{{ $member->bio }}</p>
                                </details>
                            @endif
                            @if ($member->linkedin_url)
                                <a class="r4-team-in" href="{{ $member->linkedin_url }}" target="_blank" rel="noopener"><i class="fa-brands fa-linkedin" aria-hidden="true"></i> LinkedIn<span class="sr-only">: {{ $member->name }} (otwiera się w nowej karcie)</span></a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="r4-intro">Wkrótce przedstawimy tu zespół.</p>
        @endforelse
    </div>
</div>
@endsection
