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
    $r4Href = $event->isPast() ? null : $event->registrationHref();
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
                        <a href="{{ $r4Href }}" class="r4-btn" @if ($event->registrationIsExternal()) target="_blank" rel="noopener" @endif>{{ $event->registration_cta_label ?: 'Zapisz się' }}@if ($event->registrationIsExternal())<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif</a>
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

            @if ($regForm = $event->registrationForm())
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
                @if ($event->price_info)<dt>Koszt</dt><dd>{{ $event->price_info }}</dd>@endif
                @if ($event->capacity)<dt>Liczba miejsc</dt><dd>{{ $event->capacity }}@if ($event->capacity_note), {{ $event->capacity_note }}@endif</dd>@endif
                @if ($event->contact_email)<dt>Kontakt</dt><dd><a href="mailto:{{ $event->contact_email }}" class="underline">{{ $event->contact_email }}</a></dd>@endif
            </dl>
            @if ($r4Href)
                <a href="{{ $r4Href }}" class="r4-btn" @if ($event->registrationIsExternal()) target="_blank" rel="noopener" @endif>{{ $event->registration_cta_label ?: 'Zapisz się' }}@if ($event->registrationIsExternal())<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif</a>
            @endif
        </aside>
    </div>
</article>
@endsection
