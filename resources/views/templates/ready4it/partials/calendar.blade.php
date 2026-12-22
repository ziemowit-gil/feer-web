{{-- Kalendarz miesiąca; działa wewnątrz x-data r4Agenda. Dni z wydarzeniami są przyciskami. --}}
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
