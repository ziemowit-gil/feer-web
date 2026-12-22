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
    ])->values();
    $r4Upcoming = $agenda->reject(fn ($e) => $e->isPast());
@endphp
@once
<script>
    window.r4Agenda = function (events) {
        const pad = n => String(n).padStart(2, '0');
        const key = d => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        const now = new Date();
        const start = (events.find(e => !e.past) || { from: key(now) }).from;
        return {
            events, today: key(now), year: +start.slice(0, 4), month: +start.slice(5, 7) - 1, mode: 'upcoming', day: null,
            get monthKey() { return this.year + '-' + pad(this.month + 1); },
            get monthLabel() {
                return ['styczeń', 'luty', 'marzec', 'kwiecień', 'maj', 'czerwiec', 'lipiec', 'sierpień', 'wrzesień', 'październik', 'listopad', 'grudzień'][this.month] + ' ' + this.year;
            },
            get heading() {
                if (this.mode === 'day') return new Date(this.day + 'T12:00').toLocaleDateString('pl-PL', { day: 'numeric', month: 'long', year: 'numeric' });
                return this.mode === 'month' ? this.monthLabel : 'Nadchodzące';
            },
            get weeks() {
                const first = new Date(this.year, this.month, 1), lead = (first.getDay() + 6) % 7, count = new Date(this.year, this.month + 1, 0).getDate();
                const cells = [...Array(lead).fill(null), ...Array.from({ length: count }, (_, i) => i + 1)];
                while (cells.length % 7) cells.push(null);
                return Array.from({ length: cells.length / 7 }, (_, w) => cells.slice(w * 7, w * 7 + 7)
                    .map(n => { const k = n && this.monthKey + '-' + pad(n); return { n, k, count: k ? this.on(k) : 0 }; }));
            },
            on(k) { return this.events.filter(e => e.from <= k && k <= e.to).length; },
            shows(i) {
                const e = this.events[i];
                if (this.mode === 'day') return e.from <= this.day && this.day <= e.to;
                return this.mode === 'month' ? e.from.slice(0, 7) <= this.monthKey && this.monthKey <= e.to.slice(0, 7) : !e.past;
            },
            get empty() { return !this.events.some((e, i) => this.shows(i)); },
            move(step) { const d = new Date(this.year, this.month + step, 1); this.year = d.getFullYear(); this.month = d.getMonth(); this.mode = 'month'; this.day = null; },
            pick(k) { this.day = k; this.mode = 'day'; },
            reset() { this.mode = 'upcoming'; this.day = null; },
        };
    };
</script>
@endonce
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

    <div class="r4-cal" x-cloak>
        <div class="r4-cal-head">
            <button type="button" class="r4-cal-nav" @click="move(-1)" aria-label="Poprzedni miesiąc"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></button>
            <strong x-text="monthLabel" aria-live="polite"></strong>
            <button type="button" class="r4-cal-nav" @click="move(1)" aria-label="Następny miesiąc"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
        </div>
        <table>
            <caption class="sr-only">Kalendarz wydarzeń. Dni z wydarzeniami są przyciskami.</caption>
            <thead><tr>
                @foreach (['poniedziałek' => 'pn', 'wtorek' => 'wt', 'środa' => 'śr', 'czwartek' => 'cz', 'piątek' => 'pt', 'sobota' => 'sb', 'niedziela' => 'nd'] as $r4Full => $r4Short)
                    <th scope="col"><abbr title="{{ $r4Full }}" style="text-decoration:none">{{ $r4Short }}</abbr></th>
                @endforeach
            </tr></thead>
            <tbody>
                <template x-for="(week, w) in weeks" :key="monthKey + w">
                    <tr>
                        <template x-for="(cell, c) in week" :key="monthKey + w + '-' + c">
                            <td>
                                <template x-if="cell.count">
                                    <button type="button" class="r4-day" @click="pick(cell.k)" :aria-pressed="(day === cell.k).toString()"
                                            :aria-label="cell.n + ', liczba wydarzeń: ' + cell.count" x-text="cell.n"></button>
                                </template>
                                <template x-if="cell.n && !cell.count">
                                    <span class="r4-day" :class="cell.k === today && 'is-today'" :aria-current="cell.k === today ? 'date' : null" x-text="cell.n"></span>
                                </template>
                            </td>
                        </template>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>
