@extends('layouts.site')

@section('content')
<div class="r4-scope">
    <section class="r4-hero r4-dark" aria-labelledby="r4-hero-title">
        <div class="r4-wrap r4-hero-grid">
            <div>
                <h1 id="r4-hero-title">{{ $slide?->title ?: $siteSettings->site_name }}</h1>
                @if ($heroText = $slide?->text ?: $siteSettings->tagline)
                    <p class="r4-hero-text">{{ $heroText }}</p>
                @endif
                @if ($slide?->button_url || $slide?->button2_url)
                    <div class="r4-btns">
                        @if ($slide->button_url)
                            <a href="{{ site_href($slide->button_url) }}" class="r4-btn">{{ $slide->button_label ?: 'Zobacz więcej' }}</a>
                        @endif
                        @if ($slide->button2_url)
                            <a href="{{ site_href($slide->button2_url) }}" class="r4-btn r4-btn-quiet">{{ $slide->button2_label ?: 'Zobacz więcej' }}</a>
                        @endif
                    </div>
                @endif
                @include('templates.ready4it.partials.social')
            </div>
            <div class="r4-hero-media">
                @if ($slide?->image_url)
                    <img src="{{ $slide->image_url }}" alt="{{ $slide->image_alt }}" fetchpriority="high">
                    <span class="r4-ring" aria-hidden="true"></span>
                @else
                    <div class="r4-orbit" aria-hidden="true">
                        <span class="r4-ring"></span><span class="r4-ring"></span>
                        @include('templates.ready4it.partials.wordmark')
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if ($nextEvent)
        <a href="{{ site_route('events.show', $nextEvent) }}" class="r4-next">
            <span class="r4-wrap r4-next-row">
                <time datetime="{{ $nextEvent->starts_at->toIso8601String() }}">{{ $nextEvent->starts_at->locale('pl')->isoFormat('D MMMM, HH:mm') }}</time>
                <span><strong>{{ $nextEvent->title }}</strong><br>{{ $nextEvent->location ?: $nextEvent->modeLabel() }}</span>
                <span class="r4-next-go">Najbliższe spotkanie <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
            </span>
        </a>
    @endif

    @if ($projects->isNotEmpty())
        <section id="projekty" class="r4-section" aria-labelledby="r4-projects-title">
            <div class="r4-wrap">
                <h2 id="r4-projects-title" class="r4-title">Nasze projekty</h2>
                <div class="r4-projects">
                    @foreach ($projects as $project)
                        @php $r4Pal = \App\Support\Color::button(\App\Support\Color::isValid($project->accent_color) ? $project->accent_color : ['#13214d', '#ff6a1f', '#3b1a8f', '#c8ffe9'][$loop->index % 4]); @endphp
                        <article class="r4-project" style="background: {{ $r4Pal['bg'] }}; color: {{ $r4Pal['text'] }}">
                            <span class="r4-ring r4-ring-mono" aria-hidden="true"></span>
                            @if ($project->image_url)
                                <img class="r4-project-img" src="{{ $project->image_url }}" alt="{{ $project->image_alt }}" loading="lazy">
                            @endif
                            <div class="r4-project-body">
                                <h3><a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></h3>
                                @if ($project->excerpt)<p>{{ $project->excerpt }}</p>@endif
                                <span class="r4-more" aria-hidden="true">Poznaj projekt <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($showAgenda)
        <section id="wydarzenia" class="r4-section r4-soft" aria-labelledby="r4-agenda-title">
            <div class="r4-wrap">
                <h2 id="r4-agenda-title" class="r4-title">Najbliższe spotkania</h2>
                @include('templates.ready4it.partials.agenda')
            </div>
        </section>
    @endif

    @if ($joinPages->isNotEmpty())
        <section class="r4-section r4-join-sec r4-dark" aria-labelledby="r4-join-title">
            <div class="r4-wrap">
                <h2 id="r4-join-title" class="r4-title">{{ $joinPage->title }}</h2>
                @if ($joinPage->meta_description)<p class="r4-intro">{{ $joinPage->meta_description }}</p>@endif
                <div class="r4-join">
                    @foreach ($joinPages as $child)
                        <a href="{{ $child->publicUrl() }}"><strong>{{ $child->title }}</strong><span>{{ $child->meta_description }}</span><i class="fa-solid fa-arrow-right text-xl" aria-hidden="true"></i></a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($partners->isNotEmpty())
        <section class="r4-section" aria-labelledby="r4-partners-title">
            <div class="r4-wrap">
                <h2 id="r4-partners-title" class="r4-title">Partnerzy</h2>
                <ul class="r4-partners">
                    @foreach ($partners as $partner)
                        <li>
                            @if ($partner->url)
                                <a href="{{ $partner->url }}" target="_blank" rel="noopener">
                            @else
                                <span>
                            @endif
                                @if ($partner->logo_url)
                                    <img src="{{ $partner->logo_url }}" alt="{{ $partner->name }}" loading="lazy">
                                @else
                                    <span>{{ $partner->name }}</span>
                                @endif
                            @if ($partner->url)
                                <span class="sr-only">(otwiera się w nowej karcie)</span></a>
                            @else
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($newsletterForm)
        <div class="r4-news r4-soft"><div class="r4-wrap"><x-newsletter-widget :form="$newsletterForm" source="widget_home" /></div></div>
    @endif

    <section class="r4-contact r4-section" aria-labelledby="r4-contact-title">
        <div class="r4-wrap">
            <div>
                <h2 id="r4-contact-title" class="r4-title">Masz pomysł? Porozmawiajmy</h2>
                <p class="r4-intro">Napisz, jeśli chcesz zrobić coś razem, wesprzeć fundację albo dowiedzieć się więcej o naszych projektach.</p>
                <div class="r4-btns">
                    <a href="{{ route('contact.show') }}" class="r4-btn r4-btn-night">Napisz do nas</a>
                    @if ($siteSettings->contact_email)
                        <a href="mailto:{{ $siteSettings->contact_email }}" class="r4-btn">{{ $siteSettings->contact_email }}</a>
                    @endif
                </div>
            </div>
            @if ($contactPerson)
                <div class="r4-person">
                    @if ($photo = $contactPerson->photoUrl())
                        <img src="{{ $photo }}" alt="" loading="lazy">
                    @else
                        <span class="r4-person-ph" aria-hidden="true">{{ collect(explode(' ', $contactPerson->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
                    @endif
                    <div>
                        <strong>{{ $contactPerson->name }}</strong>
                        @if ($role = $contactPerson->personPage?->person_role){{ $role }}<br>@endif
                        @if ($contactPerson->email)<a href="mailto:{{ $contactPerson->email }}">{{ $contactPerson->email }}</a>@endif
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
