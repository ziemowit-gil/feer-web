{{--
    Lista wydarzeń z kalendarzem miesiąca. $agenda: wydarzenia rosnąco po dacie (Ready4it::agenda()).
    Na starcie widać nadchodzące; zmiana miesiąca pokazuje cały miesiąc, wybór dnia — ten dzień. Bez JS działa sama lista nadchodzących.
--}}
@php
    // Poziom nagłówków: na stronie głównej pod h2, na liście wydarzeń pod h1.
    [$r4H, $r4Hi] = ($headingLevel ?? 3) === 2 ? ['h2', 'h3'] : ['h3', 'h4'];
    $r4Events = $agenda->map(fn ($e) => [
        'from' => $e->starts_at->format('Y-m-d'),
        'to' => ($e->ends_at ?? $e->starts_at)->format('Y-m-d'),
        'past' => $e->isPast(),
        'cycle' => null,
    ])->values();
    $r4Upcoming = $agenda->reject(fn ($e) => $e->isPast());
@endphp
@include('templates.ready4it.partials.agenda-script')
<div class="r4-agenda" x-data="r4Agenda(@js($r4Events))">
    <div>
        <div class="r4-agenda-head">
            <{{ $r4H }} class="r4-agenda-title" aria-live="polite" x-text="heading">Nadchodzące</{{ $r4H }}>
            <button type="button" class="r4-textbtn" x-show="mode !== 'upcoming'" x-cloak @click="reset()">Pokaż nadchodzące</button>
        </div>
        <ul class="r4-events" x-show="!empty">
            @foreach ($agenda->values() as $i => $event)
                @php $r4Start = $event->starts_at->locale('pl'); @endphp
                <li class="r4-event" x-show="shows({{ $i }})" @if ($event->isPast()) style="display:none" @endif>
                    <time class="r4-event-date" datetime="{{ $event->starts_at->toIso8601String() }}">
                        <b>{{ $r4Start->isoFormat('D') }}</b><span>{{ $r4Start->isoFormat('MMM YYYY') }}</span>
                    </time>
                    <div>
                        <{{ $r4Hi }} class="r4-event-title"><a href="{{ site_route('events.show', $event) }}">{{ $event->title }}</a></{{ $r4Hi }}>
                        <p class="r4-event-meta">{{ $r4Start->isoFormat('dddd, HH:mm') }}@if ($event->ends_at && $event->ends_at->isSameDay($event->starts_at))–{{ $event->ends_at->format('H:i') }}@endif · {{ $event->location ?: $event->modeLabel() }}</p>
                        @if ($event->isPast())
                            <p class="r4-status is-past">Zakończone</p>
                        @elseif ($r4Status = \App\Support\Ready4it::signup($event)['status'])
                            <p class="r4-status">{{ $r4Status }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="r4-empty" x-show="empty" @if ($r4Upcoming->isNotEmpty()) style="display:none" @endif>
            <p x-show="mode === 'upcoming'">Kolejne terminy ogłosimy wkrótce. W kalendarzu zobaczysz poprzednie spotkania, a o nowych najszybciej powiadomimy w mediach społecznościowych.</p>
            <p x-show="mode !== 'upcoming'" x-cloak>W tym terminie nic nie planujemy. Wybierz dzień zaznaczony w kalendarzu.</p>
        </div>
    </div>

    @include('templates.ready4it.partials.calendar')
</div>
