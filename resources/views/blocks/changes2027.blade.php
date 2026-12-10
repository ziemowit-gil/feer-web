{{-- Blok „Nowości i zmiany 2027” (App\Support\Blocks\Types\ChangesBlock): prosty landing ze zmianami w ofercie i dokumentach.
     Bez kafli i paneli: wstęp, zdanie z liczbami, filtry, lista w kolumnach (Zmiana | Co się zmienia | Dlaczego | Od kiedy),
     kwartały i zakończenie. Filtry Alpine (bez JS widać wszystko), typ i odbiorcy zawsze tekstem, ikony aria-hidden. --}}
@php
    use App\Models\OfferDocumentChange;
    use App\Support\Blocks\Types\ChangesBlock;

    $lvl = (int) $a['level'];
    $h = 'h'.$lvl;
    $h2 = 'h'.min(6, $lvl + 1);
    $h3 = 'h'.min(6, $lvl + 2);
    $listId = $uid.'-lista';
    // Wyróżnione zmiany na górze listy (zamiast osobnej sekcji).
    $items = collect($items)->sortBy(fn ($i) => $i['highlighted'] ? 0 : 1, SORT_REGULAR)->values();
    $counts = [
        'all' => $items->count(),
        'offer' => $items->where('scope', 'offer')->count(),
        'document' => $items->where('scope', 'document')->count(),
    ];
    $filters = ['all' => 'Wszystkie', 'offer' => 'Oferta szkoleniowa', 'document' => 'Dokumenty'];
    $audiences = ['all' => 'Wszyscy', 'institutions' => 'Instytucje i firmy', 'individuals' => 'Osoby prywatne'];
    $audienceText = ['all' => 'instytucje, firmy i osoby prywatne', 'institutions' => 'instytucje i firmy', 'individuals' => 'osoby prywatne'];
    $visibleCount = $items->filter(fn ($i) => ($a['filter'] === 'all' || $i['scope'] === $a['filter'])
        && ($a['audience'] === 'all' || in_array($i['audience'], ['all', $a['audience']], true)))->count();
    $quarters = $a['show_timeline'] ? $items->filter(fn ($i) => $i['quarter'])->groupBy('quarter')->sortKeys() : collect();
    $n = fn (int $c) => $c.' '.ChangesBlock::plural($c, 'zmiana', 'zmiany', 'zmian');
    $pos = fn (int $c) => $c.' '.ChangesBlock::plural($c, 'pozycję', 'pozycje', 'pozycji');
@endphp
<section class="not-prose content-changes" aria-labelledby="{{ $uid }}-title"
    x-data="{ filter: @js($a['filter']), audience: @js($a['audience']),
        rows: @js($items->map(fn ($i) => [$i['scope'], $i['audience']])->values()),
        visible(s, au) { return (this.filter === 'all' || this.filter === s) && (this.audience === 'all' || au === 'all' || au === this.audience); },
        get count() { return this.rows.filter(r => this.visible(r[0], r[1])).length; },
        label(c) { return c === 1 ? 'pozycję' : (c % 10 >= 2 && c % 10 <= 4 && (c % 100 < 10 || c % 100 >= 20) ? 'pozycje' : 'pozycji'); } }">

    <{{ $h }} id="{{ $uid }}-title" class="content-changes-title">{{ $a['title'] }}</{{ $h }}>
    @if ($a['lead'] !== '')
        @foreach (preg_split('/\n{2,}/', $a['lead']) as $para)
            <p class="content-changes-lead">{!! nl2br(e($para), false) !!}</p>
        @endforeach
    @endif

    @if ($a['show_tiles'] && $counts['all'] > 0)
        <p class="content-changes-summary">
            W 2027 roku: <strong>{{ $n($counts['offer']) }}</strong> w ofercie szkoleniowej
            i <strong>{{ $n($counts['document']) }}</strong> w dokumentach.
        </p>
    @endif

    @if ($a['cta_label'] !== '' && $a['cta_url'] !== '')
        <p class="content-changes-actions"><a href="{{ $a['cta_url'] }}" class="content-changes-btn">{{ $a['cta_label'] }}</a></p>
    @endif

    <div id="{{ $listId }}" class="content-changes-list-wrap" tabindex="-1">
        <{{ $h2 }} class="content-changes-subtitle">Lista zmian</{{ $h2 }}>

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
            <p class="content-changes-status" role="status" aria-live="polite" x-text="'Pokazujemy ' + count + ' ' + label(count) + '.'">Pokazujemy {{ $pos($visibleCount) }}.</p>

            <div class="content-changes-head" aria-hidden="true">
                <span>Zmiana</span><span>Co się zmienia</span><span>Dlaczego</span><span>Od kiedy</span>
            </div>
            <ul class="content-changes-list" role="list">
                @foreach ($items as $item)
                    @php $type = OfferDocumentChange::TYPES[$item['type']]; @endphp
                    <li id="{{ $uid }}-{{ $item['id'] }}" class="content-changes-row"
                        x-show="visible(@js($item['scope']), @js($item['audience']))">
                        <div class="content-changes-cell">
                            <{{ $h3 }} class="content-changes-row-title">{{ $item['title'] }}</{{ $h3 }}>
                            <p class="content-changes-meta">
                                @if ($item['highlighted'])<strong>Ważne.</strong> @endif{{ $type['label'] }} · {{ $item['scope'] === 'document' ? 'dokument' : 'oferta szkoleniowa' }}<br>
                                Dotyczy: {{ $audienceText[$item['audience']] }}
                            </p>
                        </div>
                        <div class="content-changes-cell">
                            <p class="content-changes-label">Co się zmienia</p>
                            @foreach (preg_split('/\n{2,}/', $item['what']) as $para)
                                <p class="content-changes-text">{!! nl2br(e($para), false) !!}</p>
                            @endforeach
                            @if ($item['scope'] === 'offer' && ($item['before'] !== '' || $item['after'] !== ''))
                                <dl class="content-changes-compare">
                                    <dt>Było w 2026:</dt>
                                    <dd>{{ $item['before'] !== '' ? $item['before'] : 'nie było' }}</dd>
                                    <dt>Jest w 2027:</dt>
                                    <dd>{{ $item['after'] !== '' ? $item['after'] : 'wycofane' }}</dd>
                                </dl>
                            @endif
                        </div>
                        <div class="content-changes-cell">
                            <p class="content-changes-label">Dlaczego</p>
                            @if ($item['why'] !== '')
                                @foreach (preg_split('/\n{2,}/', $item['why']) as $para)
                                    <p class="content-changes-text">{!! nl2br(e($para), false) !!}</p>
                                @endforeach
                            @else
                                <p class="content-changes-text">—</p>
                            @endif
                        </div>
                        <div class="content-changes-cell">
                            <p class="content-changes-label">Od kiedy</p>
                            <p class="content-changes-text">
                                @if ($item['date'])
                                    Obowiązuje od <time datetime="{{ $item['date'] }}">{{ $item['date_label'] }}</time>
                                @elseif ($item['quarter'])
                                    Obowiązuje od: {{ OfferDocumentChange::QUARTERS[$item['quarter']] }}
                                @else
                                    Termin podamy wkrótce
                                @endif
                            </p>
                            @if ($item['doc_url'])
                                @php $meta = implode(', ', array_filter([$item['doc_format'], $item['doc_size']])); @endphp
                                <p class="content-changes-text">
                                    <a href="{{ $item['doc_url'] }}" class="content-changes-link"><i class="fa-solid fa-download" aria-hidden="true"></i> Pobierz {{ $item['title'] }}@if ($meta !== '') ({{ $meta }})@endif</a>
                                </p>
                            @endif
                            @if ($item['page_url'])
                                <p class="content-changes-text"><a href="{{ $item['page_url'] }}" class="content-changes-link">Więcej: {{ $item['page_title'] }}</a></p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($quarters->isNotEmpty())
        <{{ $h2 }} class="content-changes-subtitle">Kiedy co wchodzi</{{ $h2 }}>
        <dl class="content-changes-quarters">
            @foreach ($quarters as $q => $group)
                <dt>{{ OfferDocumentChange::QUARTERS[$q] }}</dt>
                <dd>
                    @foreach ($group as $item)
                        <a href="#{{ $uid }}-{{ $item['id'] }}" class="content-changes-link" x-on:click="filter = 'all'; audience = 'all'">{{ $item['title'] }}</a>@if (! $loop->last), @endif
                    @endforeach
                </dd>
            @endforeach
        </dl>
    @endif

    @if ($a['closing_title'] !== '')
        <{{ $h2 }} class="content-changes-subtitle">{{ $a['closing_title'] }}</{{ $h2 }}>
    @endif
    @if ($a['closing_text'] !== '' || ($a['closing_label'] !== '' && $a['closing_url'] !== ''))
        <p class="content-changes-text">
            {{ $a['closing_text'] }}
            @if ($a['closing_label'] !== '' && $a['closing_url'] !== '')
                <a href="{{ $a['closing_url'] }}" class="content-changes-link">{{ $a['closing_label'] }}</a>
            @endif
        </p>
    @endif
</section>
