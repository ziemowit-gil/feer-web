{{-- Blok „Nowości i zmiany 2027” (App\Support\Blocks\Types\ChangesBlock): wstęp, filtry i lista w kolumnach
     (Zmiana | Co się zmienia | Dlaczego | Od kiedy). Bez powtórzeń: tytuł daje strona, liczby są tylko w filtrach,
     termin tylko w kolumnie „Od kiedy”. Filtry Alpine (bez JS widać wszystko), liczba pozycji dla czytników w role=status. --}}
@php
    use App\Models\OfferDocumentChange;
    use App\Support\Blocks\Types\ChangesBlock;

    $h = 'h'.(int) $a['level'];
    $items = collect($items)->sortBy(fn ($i) => $i['highlighted'] ? 0 : 1, SORT_REGULAR)->values();
    $counts = [
        'all' => $items->count(),
        'offer' => $items->where('scope', 'offer')->count(),
        'document' => $items->where('scope', 'document')->count(),
    ];
    $filters = ['all' => 'Wszystkie', 'offer' => 'Oferta szkoleniowa', 'document' => 'Dokumenty'];
    $audiences = ['all' => 'Wszyscy', 'institutions' => 'Instytucje i firmy', 'individuals' => 'Osoby prywatne'];
    $audienceText = ['all' => 'dla wszystkich', 'institutions' => 'dla instytucji i firm', 'individuals' => 'dla osób prywatnych'];
    $visibleCount = $items->filter(fn ($i) => ($a['filter'] === 'all' || $i['scope'] === $a['filter'])
        && ($a['audience'] === 'all' || in_array($i['audience'], ['all', $a['audience']], true)))->count();
    $pos = fn (int $c) => $c.' '.ChangesBlock::plural($c, 'pozycję', 'pozycje', 'pozycji');
@endphp
<div class="not-prose content-changes"
    x-data="{ filter: @js($a['filter']), audience: @js($a['audience']),
        rows: @js($items->map(fn ($i) => [$i['scope'], $i['audience']])->values()),
        visible(s, au) { return (this.filter === 'all' || this.filter === s) && (this.audience === 'all' || au === 'all' || au === this.audience); },
        get count() { return this.rows.filter(r => this.visible(r[0], r[1])).length; },
        label(c) { return c === 1 ? 'pozycję' : (c % 10 >= 2 && c % 10 <= 4 && (c % 100 < 10 || c % 100 >= 20) ? 'pozycje' : 'pozycji'); } }">

    @if ($a['lead'] !== '')
        @foreach (preg_split('/\n{2,}/', $a['lead']) as $para)
            <p class="content-changes-lead">{!! nl2br(e($para), false) !!}</p>
        @endforeach
    @endif

    @if ($counts['all'] === 0)
        <p class="content-changes-text">Listę zmian na 2027 rok opublikujemy wkrótce.</p>
    @else
        <div class="content-changes-filter-row">
            <span class="content-changes-filter-label" id="{{ $uid }}-f1">Czego dotyczy:</span>
            <div class="content-changes-filters" role="group" aria-labelledby="{{ $uid }}-f1">
                @foreach ($filters as $key => $label)
                    <button type="button" class="content-changes-filter" x-on:click="filter = @js($key)"
                        x-bind:aria-pressed="(filter === @js($key)).toString()" aria-pressed="{{ $a['filter'] === $key ? 'true' : 'false' }}">{{ $label }} ({{ $counts[$key] }})</button>
                @endforeach
            </div>
        </div>
        <div class="content-changes-filter-row">
            <span class="content-changes-filter-label" id="{{ $uid }}-f2">Kogo dotyczy:</span>
            <div class="content-changes-filters" role="group" aria-labelledby="{{ $uid }}-f2">
                @foreach ($audiences as $key => $label)
                    <button type="button" class="content-changes-filter" x-on:click="audience = @js($key)"
                        x-bind:aria-pressed="(audience === @js($key)).toString()" aria-pressed="{{ $a['audience'] === $key ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
        </div>
        <p class="sr-only" role="status" aria-live="polite" x-text="'Pokazujemy ' + count + ' ' + label(count) + '.'">Pokazujemy {{ $pos($visibleCount) }}.</p>

        <div class="content-changes-head" aria-hidden="true">
            <span>Zmiana</span><span>Co się zmienia</span><span>Dlaczego</span><span>Od kiedy</span>
        </div>
        <ul class="content-changes-list" role="list">
            @foreach ($items as $item)
                <li id="{{ $uid }}-{{ $item['id'] }}" class="content-changes-row"
                    x-show="visible(@js($item['scope']), @js($item['audience']))">
                    <div>
                        <{{ $h }} class="content-changes-row-title">{{ $item['title'] }}</{{ $h }}>
                        <p class="content-changes-meta">@if ($item['highlighted'])<strong>Ważne:</strong> @endif{{ $item['scope'] === 'document' ? 'Dokument' : 'Oferta' }} {{ $audienceText[$item['audience']] }}</p>
                    </div>
                    <div>
                        <p class="content-changes-label">Co się zmienia</p>
                        @foreach (preg_split('/\n{2,}/', $item['what']) as $para)
                            <p class="content-changes-text">{!! nl2br(e($para), false) !!}</p>
                        @endforeach
                        @if ($item['scope'] === 'offer' && ($item['before'] !== '' || $item['after'] !== ''))
                            <p class="content-changes-text">Było: {{ $item['before'] !== '' ? $item['before'] : 'nie było' }}<br>Jest: {{ $item['after'] !== '' ? $item['after'] : 'wycofane' }}</p>
                        @endif
                    </div>
                    <div>
                        <p class="content-changes-label">Dlaczego</p>
                        @foreach (preg_split('/\n{2,}/', $item['why'] !== '' ? $item['why'] : '—') as $para)
                            <p class="content-changes-text">{!! nl2br(e($para), false) !!}</p>
                        @endforeach
                    </div>
                    <div>
                        <p class="content-changes-label">Od kiedy</p>
                        <p class="content-changes-text">
                            @if ($item['date'])
                                <time datetime="{{ $item['date'] }}">{{ $item['date_label'] }}</time>
                            @elseif ($item['quarter'])
                                {{ OfferDocumentChange::QUARTERS[$item['quarter']] }}
                            @else
                                Termin podamy wkrótce
                            @endif
                        </p>
                        @if ($item['doc_url'])
                            @php $meta = implode(', ', array_filter([$item['doc_format'], $item['doc_size']])); @endphp
                            <p class="content-changes-text"><a href="{{ $item['doc_url'] }}" class="content-changes-link">Pobierz<span class="sr-only"> {{ $item['title'] }}</span>@if ($meta !== '') ({{ $meta }})@endif</a></p>
                        @endif
                        @if ($item['page_url'])
                            <p class="content-changes-text"><a href="{{ $item['page_url'] }}" class="content-changes-link">Więcej<span class="sr-only">: {{ $item['page_title'] }}</span></a></p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($a['closing_text'] !== '' || ($a['closing_label'] !== '' && $a['closing_url'] !== ''))
        <p class="content-changes-closing">
            {{ $a['closing_text'] }}
            @if ($a['closing_label'] !== '' && $a['closing_url'] !== '')
                <a href="{{ $a['closing_url'] }}" class="content-changes-link">{{ $a['closing_label'] }}</a>
            @endif
        </p>
    @endif
</div>
