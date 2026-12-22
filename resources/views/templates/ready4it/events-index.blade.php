{{--
    Wydarzenia w szablonie „ready4it”: najbliższe spotkanie na granacie, niżej terminy z kalendarzem w panelu po lewej
    i filtrem cykli (projekt z modułu Meetupy), na końcu spotkania z ostatnich miesięcy. $agenda: Ready4it::agenda().
--}}
@extends('layouts.site')

@section('title', 'Wydarzenia — ' . $siteSettings->site_name)
@section('meta_description', 'Nadchodzące meetupy, warsztaty i konferencje: ' . $siteSettings->site_name . '.')

@php
    $agenda = $agenda->values();
    $r4Meet = $agenda->mapWithKeys(fn ($e) => [$e->id => \App\Support\Ready4it::meetup($e)]);
    $r4Cycle = fn ($e) => ($pr = $r4Meet[$e->id]?->project) && $pr->is_published ? $pr : null;
    $r4Cycles = $agenda->map($r4Cycle)->filter()->unique('id')->values();
    $r4Next = $agenda->first(fn ($e) => ! $e->isPast());
    $r4Past = $agenda->filter(fn ($e) => $e->isPast())->reverse()->take(6);
    $r4Data = $agenda->map(fn ($e) => [
        'from' => $e->starts_at->format('Y-m-d'), 'to' => ($e->ends_at ?? $e->starts_at)->format('Y-m-d'),
        'past' => $e->isPast(), 'cycle' => $r4Cycle($e)?->id,
    ]);
    $r4When = fn ($e) => $e->starts_at->locale('pl')->isoFormat('dddd, HH:mm').($e->ends_at?->isSameDay($e->starts_at) ? '–'.$e->ends_at->format('H:i') : '');
@endphp

@section('content')
<div class="r4-scope">
    <header class="r4-hero r4-dark r4-evs-head">
        <div class="r4-wrap r4-hero-grid">
            <div>
                <h1>Wydarzenia</h1>
                @if ($r4Next)
                    @php $r4Sign = \App\Support\Ready4it::signup($r4Next); $r4Url = site_route('events.show', $r4Next); @endphp
                    <section class="r4-evs-next" aria-labelledby="r4-next-h">
                        <p class="r4-evs-when"><time datetime="{{ $r4Next->starts_at->toIso8601String() }}">{{ $r4Next->starts_at->locale('pl')->isoFormat('D MMMM, HH:mm') }}</time></p>
                        <h2 id="r4-next-h"><span class="sr-only">Najbliższe: </span>{{ $r4Next->title }}</h2>
                        <p class="r4-hero-text">{{ $r4Next->lead }}</p>
                        <p class="r4-evs-place">{{ $r4Next->location ?: $r4Next->modeLabel() }}</p>
                        @if ($r4Sign['status'])<p class="r4-status">{{ $r4Sign['status'] }}</p>@endif
                        <div class="r4-btns">
                            @if ($r4Sign['url'])
                                <a class="r4-btn" href="{{ str_starts_with($r4Sign['url'], '#') ? $r4Url.$r4Sign['url'] : $r4Sign['url'] }}" @if ($r4Sign['external']) target="_blank" rel="noopener" @endif>{{ $r4Sign['label'] }}@if ($r4Sign['external'])<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif</a>
                            @endif
                            <a class="r4-btn {{ $r4Sign['url'] ? 'r4-btn-quiet' : '' }}" href="{{ $r4Url }}">Program i szczegóły</a>
                        </div>
                    </section>
                @else
                    <p class="r4-hero-text">Kolejny termin ogłosimy wkrótce. Zobacz, co działo się ostatnio{{ $siteSettings->isModuleEnabled('newsletter') && \Illuminate\Support\Facades\Route::has('newsletter.show') ? ', albo zapisz się na newsletter' : '' }}.</p>
                    @if ($siteSettings->isModuleEnabled('newsletter') && \Illuminate\Support\Facades\Route::has('newsletter.show'))
                        <div class="r4-btns"><a class="r4-btn" href="{{ route('newsletter.show') }}">Zapisz się na newsletter</a></div>
                    @endif
                @endif
            </div>
            <div class="r4-hero-media">
                @if ($r4Next?->coverUrl())
                    <img src="{{ $r4Next->coverUrl() }}" alt="" style="aspect-ratio:auto" fetchpriority="high">
                    <span class="r4-ring" aria-hidden="true"></span>
                @else
                    <div class="r4-orbit" aria-hidden="true" style="max-width:29rem">
                        <span class="r4-ring"></span>
                        @if ($r4Next)
                            <span class="r4-datebox"><b>{{ $r4Next->starts_at->format('j') }}</b><span>{{ $r4Next->starts_at->locale('pl')->isoFormat('MMM YYYY') }}</span></span>
                        @else
                            @include('templates.ready4it.partials.wordmark')
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </header>

    @if ($agenda->isNotEmpty())
        @include('templates.ready4it.partials.agenda-script')
        <section class="r4-wrap r4-evs" aria-labelledby="r4-terms-h" x-data="r4Agenda(@js($r4Data))">
            <div class="r4-evs-side">
                @include('templates.ready4it.partials.calendar')
            </div>
            <div>
                <div class="r4-agenda-head">
                    <h2 id="r4-terms-h" class="r4-title" aria-live="polite" x-text="heading">Nadchodzące</h2>
                    <button type="button" class="r4-textbtn" x-show="mode !== 'upcoming'" x-cloak @click="reset()">Pokaż nadchodzące</button>
                </div>
                @if ($r4Cycles->count() > 1)
                    <div class="r4-evs-filter" role="group" aria-label="Pokaż cykl" x-cloak>
                        <button type="button" @click="cycle = null" :aria-pressed="(cycle === null).toString()">Wszystkie</button>
                        @foreach ($r4Cycles as $cycle)
                            <button type="button" @click="cycle = {{ $cycle->id }}" :aria-pressed="(cycle === {{ $cycle->id }}).toString()">{{ $cycle->title }}</button>
                        @endforeach
                    </div>
                @endif
                <ul class="r4-evs-list" role="list" x-show="!empty">
                    @foreach ($agenda as $i => $event)
                        @php $r4Status = \App\Support\Ready4it::signup($event)['status']; @endphp
                        <li x-show="shows({{ $i }})" @if ($event->isPast()) style="display:none" @endif>
                            <time datetime="{{ $event->starts_at->toIso8601String() }}"><b>{{ $event->starts_at->format('j') }}</b><span>{{ $event->starts_at->locale('pl')->isoFormat('MMM YYYY') }}</span></time>
                            <div>
                                <h3><a href="{{ site_route('events.show', $event) }}">{{ $event->title }}</a></h3>
                                <p>{{ $event->lead }}</p>
                                <p class="r4-evs-meta">{{ $r4When($event) }} · {{ $event->location ?: $event->modeLabel() }}</p>
                                @if ($event->isPast())<p class="r4-status is-past">Zakończone</p>@elseif ($r4Status)<p class="r4-status">{{ $r4Status }}</p>@endif
                            </div>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </li>
                    @endforeach
                </ul>
                <p class="r4-evs-none" x-show="empty" @if ($r4Next) style="display:none" @endif>
                    <span x-show="mode === 'upcoming'">Nie ma teraz ogłoszonych terminów. W kalendarzu zaznaczyliśmy spotkania, które już były.</span>
                    <span x-show="mode !== 'upcoming'" x-cloak>W tym terminie nic nie ma. Wybierz dzień zaznaczony w kalendarzu.</span>
                </p>
            </div>
        </section>
    @endif

    @if ($r4Past->isNotEmpty())
        <section class="r4-section r4-soft" aria-labelledby="r4-past-h">
            <div class="r4-wrap">
                <h2 id="r4-past-h" class="r4-title">Za nami</h2>
                <ul class="r4-evs-past" role="list">
                    @foreach ($r4Past as $event)
                        @php $r4M = $r4Meet[$event->id]; @endphp
                        <li>
                            <div class="r4-evs-cover">
                                @if ($event->coverUrl())
                                    <img src="{{ $event->coverUrl() }}" alt="" loading="lazy">
                                @else
                                    <span class="r4-ring" aria-hidden="true"></span><b aria-hidden="true">{{ $event->starts_at->format('j.m') }}</b>
                                @endif
                            </div>
                            <h3><a href="{{ site_route('events.show', $event) }}">{{ $event->title }}</a></h3>
                            <p>{{ $event->starts_at->locale('pl')->isoFormat('D MMMM YYYY') }}{{ $r4M?->host_name ? ' · '.$r4M->host_name : '' }}</p>
                            @if ($r4M?->recording_url || $r4M?->materials_url)
                                <p>Dostępne: {{ collect([$r4M->recording_url ? 'nagranie' : null, $r4M->materials_url ? 'materiały' : null])->filter()->implode(' i ') }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</div>
@endsection
