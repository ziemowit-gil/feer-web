@extends('layouts.site')

@section('title', $event->title . ' — ' . $siteSettings->site_name)
@section('meta_description', $event->lead)
@if ($event->coverUrl())
    @section('og_image', $event->coverUrl())
@endif

@push('structured_data')
    @include('events._schema')
@endpush

@section('content')
@php
    $r4Start = $event->starts_at->locale('pl');
    $r4Signup = \App\Support\Ready4it::signup($event);
    $r4Href = $r4Signup['url'];
    $r4Meetup = \App\Support\Ready4it::meetup($event);
    $r4Benefits = $event->show_benefits ? array_filter(array_map('trim', explode("\n", (string) $event->benefits))) : [];
    $r4Faqs = $event->faqs->concat($event->globalFaqs->where('is_published', true));
@endphp
<article class="r4-scope">
    <header class="r4-hero is-event r4-dark">
        <div class="r4-wrap r4-hero-grid">
            <div>
                <h1>{{ $event->title }}</h1>
                <p class="r4-hero-text">{{ $event->lead }}</p>
                <div class="r4-btns">
                    @if ($r4Href)
                        <a href="{{ $r4Href }}" class="r4-btn" @if ($r4Signup['external']) target="_blank" rel="noopener" @endif>{{ $r4Signup['label'] }}@if ($r4Signup['external'])<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif</a>
                    @endif
                    <a href="{{ site_route('events.index') }}" class="r4-btn r4-btn-quiet">Wszystkie wydarzenia</a>
                </div>
                @if ($event->isPast())
                    <p class="r4-status is-past" style="color:#fff;margin-top:1.5rem">To wydarzenie już się odbyło</p>
                @endif
            </div>
            <div class="r4-hero-media">
                @if ($event->coverUrl())
                    <img src="{{ $event->coverUrl() }}" alt="" style="aspect-ratio:auto" fetchpriority="high">
                    <span class="r4-ring" aria-hidden="true"></span>
                @else
                    <div class="r4-orbit" aria-hidden="true" style="max-width:27rem">
                        <span class="r4-ring"></span>
                        <span class="r4-datebox"><b>{{ $r4Start->isoFormat('D') }}</b><span>{{ $r4Start->isoFormat('MMM YYYY') }}</span></span>
                    </div>
                @endif
            </div>
        </div>
    </header>

    <div class="r4-wrap r4-ev-body">
        <div>
            @if ($event->description)
                <div class="r4-prose">{!! \App\Support\Ready4it::richText($event->description) !!}</div>
            @endif

            @if ($r4Meetup)
                @include('meetupy::front.program', ['meetup' => $r4Meetup])
            @endif

            @if ($r4Benefits)
                <section class="r4-block"><h2>Co zyskasz?</h2>
                    <ul class="r4-prose" style="margin-top:1.25rem;list-style:disc;padding-left:1.3rem">@foreach ($r4Benefits as $benefit)<li>{{ $benefit }}</li>@endforeach</ul>
                </section>
            @endif

            @if ($event->hasFacilitator())
                <section class="r4-block"><h2>Prowadzenie</h2>
                    <div class="r4-person" style="margin-top:1.25rem;align-items:flex-start">
                        @if ($event->facilitatorPhotoUrl())
                            <img src="{{ $event->facilitatorPhotoUrl() }}" alt="" loading="lazy">
                        @endif
                        <div>
                            @if ($event->facilitator_name)<strong>{{ $event->facilitator_name }}</strong>@endif
                            {{ $event->facilitator_role }}
                            @if ($event->facilitator_bio)<p class="mt-3 whitespace-pre-line leading-relaxed">{{ $event->facilitator_bio }}</p>@endif
                            @foreach (['website' => 'Strona WWW', 'linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'twitter' => 'X'] as $r4Key => $r4Label)
                                @if ($r4Url = $event->{'facilitator_'.$r4Key})
                                    <a href="{{ $r4Url }}" target="_blank" rel="noopener" class="mr-4 mt-2 inline-block">{{ $r4Label }}<span class="sr-only"> (otwiera się w nowej karcie)</span></a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            @if ($r4Faqs->isNotEmpty())
                <section class="r4-block"><h2>Najczęstsze pytania</h2>
                    <div class="r4-faq">
                        @foreach ($r4Faqs as $faq)
                            <details><summary>{{ $faq->question }}<i class="fa-solid fa-plus" aria-hidden="true"></i></summary><div>{{ $faq->answer }}</div></details>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($r4Meetup?->signup_enabled)
                @include('meetupy::front.signup', ['meetup' => $r4Meetup])
            @elseif ($regForm = $event->registrationForm())
                <section id="zapisy-formularz" class="r4-block scroll-mt-24">
                    @include('formularz._embed', ['form' => $regForm, 'title' => 'Formularz zapisów', 'headingTag' => 'h2'])
                </section>
            @endif
        </div>

        <aside class="r4-facts" aria-label="Szczegóły wydarzenia">
            <dl>
                <dt>Termin</dt><dd><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->dateRangeLabel() }}</time></dd>
                <dt>Miejsce</dt><dd>{{ $event->location ?: $event->modeLabel() }}</dd>
                @if ($event->online_url && ! $event->isPast())
                    <dt>Udział online</dt><dd><a href="{{ $event->online_url }}" target="_blank" rel="noopener" class="underline">Link do spotkania<span class="sr-only"> (otwiera się w nowej karcie)</span></a></dd>
                @endif
                @if ($r4Meetup)
                    @if ($r4Meetup->host_name)<dt>Gospodarz</dt><dd>@if ($r4Meetup->host_url)<a href="{{ $r4Meetup->host_url }}" target="_blank" rel="noopener" class="underline">{{ $r4Meetup->host_name }}<span class="sr-only"> (otwiera się w nowej karcie)</span></a>@else{{ $r4Meetup->host_name }}@endif</dd>@endif
                    @if ($r4Meetup->project?->is_published)<dt>Cykl</dt><dd><a href="{{ route('projects.show', $r4Meetup->project) }}" class="underline">{{ $r4Meetup->project->title }}</a>{{ $r4Meetup->edition ? ', edycja '.$r4Meetup->edition : '' }}</dd>@endif
                    @if ($r4Meetup->level)<dt>Poziom</dt><dd>{{ $r4Meetup::LEVELS[$r4Meetup->level] ?? '' }}</dd>@endif
                    @if ($r4Meetup->language !== 'pl')<dt>Język</dt><dd>{{ $r4Meetup::LANGUAGES[$r4Meetup->language] ?? '' }}</dd>@endif
                    @if ($r4Meetup->live_url && ! $event->isPast())<dt>Transmisja</dt><dd><a href="{{ $r4Meetup->live_url }}" class="underline">Oglądaj online</a></dd>@endif
                    @if ($r4Signup['status'] && ! $event->isPast())<dt>Zapisy</dt><dd>{{ $r4Signup['status'] }}</dd>@endif
                @endif
                @if ($event->price_info)<dt>Koszt</dt><dd>{{ $event->price_info }}</dd>@endif
                @if ($event->capacity)<dt>Liczba miejsc</dt><dd>{{ $event->capacity }}@if ($event->capacity_note), {{ $event->capacity_note }}@endif</dd>@endif
                @if ($event->contact_email)<dt>Kontakt</dt><dd><a href="mailto:{{ $event->contact_email }}" class="underline">{{ $event->contact_email }}</a></dd>@endif
            </dl>
            @if ($r4Meetup && ! $event->isPast())
                <p class="mt-4"><a href="{{ route('meetupy.ics', $event) }}" class="font-bold underline underline-offset-4">Dodaj do kalendarza</a></p>
            @endif
            @if ($r4Href)
                <a href="{{ $r4Href }}" class="r4-btn" @if ($r4Signup['external']) target="_blank" rel="noopener" @endif>{{ $r4Signup['label'] }}@if ($r4Signup['external'])<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif</a>
            @endif
        </aside>
    </div>
</article>
@endsection
