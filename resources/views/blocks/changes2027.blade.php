{{-- Blok „Nowości i zmiany 2027” (App\Support\Blocks\Types\ChangesBlock): landing ze zmianami w ofercie i dokumentach.
     Lista z modułu OfferDocumentChange, filtry Alpine (bez JS widać wszystkie pozycje), typ zmiany tekstem i ikoną. --}}
@php
    use App\Models\OfferDocumentChange;
    use App\Support\Blocks\Types\ChangesBlock;

    $lvl = (int) $a['level'];
    $h = 'h'.$lvl;
    $h2 = 'h'.min(6, $lvl + 1);
    $h3 = 'h'.min(6, $lvl + 2);
    $listId = $uid.'-lista';
    $items = collect($items);
    $counts = [
        'all' => $items->count(),
        'offer' => $items->where('scope', 'offer')->count(),
        'document' => $items->where('scope', 'document')->count(),
    ];
    $newCount = $items->where('type', 'new')->count();
    $highlights = $a['show_highlights'] ? $items->where('highlighted', true)->values() : collect();
    $filters = ['all' => 'Wszystkie', 'offer' => 'Oferta szkoleniowa 2027', 'document' => 'Zmiany w dokumentach'];
    $audiences = ['all' => 'Wszystkich', 'institutions' => 'Instytucje i firmy', 'individuals' => 'Osoby prywatne'];
    $audienceCounts = [
        'all' => $counts['all'],
        'institutions' => $items->whereIn('audience', ['all', 'institutions'])->count(),
        'individuals' => $items->whereIn('audience', ['all', 'individuals'])->count(),
    ];
    $matches = fn (array $i) => ($a['filter'] === 'all' || $i['scope'] === $a['filter'])
        && ($a['audience'] === 'all' || in_array($i['audience'], ['all', $a['audience']], true));
    $visibleCount = $items->filter($matches)->count();
    $audienceText = ['all' => 'Instytucji, firm i osób prywatnych', 'institutions' => 'Instytucji i firm', 'individuals' => 'Osób prywatnych'];
    $quarters = $a['show_timeline'] ? $items->filter(fn ($i) => $i['quarter'])->groupBy('quarter')->sortKeys() : collect();
    $n = fn (int $c) => $c.' '.ChangesBlock::plural($c, 'zmiana', 'zmiany', 'zmian');
    $pos = fn (int $c) => $c.' '.ChangesBlock::plural($c, 'pozycję', 'pozycje', 'pozycji');
@endphp
<section class="not-prose content-changes" aria-labelledby="{{ $uid }}-title"
    x-data="{ filter: @js($a['filter']), audience: @js($a['audience']),
        rows: @js($items->map(fn ($i) => [$i['scope'], $i['audience']])->values()),
        visible(s, au) { return (this.filter === 'all' || this.filter === s) && (this.audience === 'all' || au === 'all' || au === this.audience); },
        get count() { return this.rows.filter(r => this.visible(r[0], r[1])).length; },
        label(c) { return c === 1 ? 'pozycję' : (c % 10 >= 2 && c % 10 <= 4 && (c % 100 < 10 || c % 100 >= 20) ? 'pozycje' : 'pozycji'); },
        show(f) { this.filter = f; document.getElementById(@js($listId))?.scrollIntoView({ behavior: 'smooth', block: 'start' }); } }">

    <header class="content-changes-hero">
        <p class="content-changes-eyebrow"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Nowości 2027</p>
        <{{ $h }} id="{{ $uid }}-title" class="content-changes-title">{{ $a['title'] }}</{{ $h }}>
        @if ($a['lead'] !== '')
            @foreach (preg_split('/\n{2,}/', $a['lead']) as $para)
                <p class="content-changes-lead">{!! nl2br(e($para), false) !!}</p>
            @endforeach
        @endif
        @if ($a['cta_label'] !== '')
            <p class="content-changes-actions">
                <a href="{{ $a['cta_url'] !== '' ? $a['cta_url'] : '#'.$listId }}" class="content-changes-btn">
                    {{ $a['cta_label'] }} <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                </a>
            </p>
        @endif
    </header>

    @if ($a['show_tiles'] && $counts['all'] > 0)
        <ul class="content-changes-tiles" role="list">
            <li class="content-changes-tile is-offer">
                <p class="content-changes-tile-num">{{ $counts['offer'] }}</p>
                <p class="content-changes-tile-label">{{ ChangesBlock::plural($counts['offer'], 'zmiana', 'zmiany', 'zmian') }} w ofercie szkoleniowej</p>
                <a href="#{{ $listId }}" class="content-changes-tile-link" x-on:click.prevent="show('offer')">Zobacz ofertę 2027<span class="sr-only"> ({{ $n($counts['offer']) }})</span> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </li>
            <li class="content-changes-tile is-document">
                <p class="content-changes-tile-num">{{ $counts['document'] }}</p>
                <p class="content-changes-tile-label">{{ ChangesBlock::plural($counts['document'], 'zmiana', 'zmiany', 'zmian') }} w dokumentach</p>
                <a href="#{{ $listId }}" class="content-changes-tile-link" x-on:click.prevent="show('document')">Zobacz dokumenty<span class="sr-only"> ({{ $n($counts['document']) }})</span> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </li>
            <li class="content-changes-tile is-new">
                <p class="content-changes-tile-num">{{ $newCount }}</p>
                <p class="content-changes-tile-label">{{ ChangesBlock::plural($newCount, 'całkiem nowa rzecz', 'całkiem nowe rzeczy', 'całkiem nowych rzeczy') }}</p>
                <a href="#{{ $listId }}" class="content-changes-tile-link" x-on:click.prevent="audience = 'all'; show('all')">Wszystkie zmiany<span class="sr-only"> ({{ $n($counts['all']) }})</span> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </li>
        </ul>
    @endif

    @if ($highlights->isNotEmpty())
        <div class="content-changes-highlights">
            <{{ $h2 }} class="content-changes-subtitle">Najważniejsze zmiany</{{ $h2 }}>
            <ul class="content-changes-highlight-list" role="list">
                @foreach ($highlights as $item)
                    <li>
                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                        <a href="#{{ $uid }}-{{ $item['id'] }}" x-on:click="filter = 'all'; audience = 'all'">{{ $item['title'] }}</a>
                        @if ($item['date'])
                            <span class="content-changes-muted">od <time datetime="{{ $item['date'] }}">{{ $item['date_label'] }}</time></span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div id="{{ $listId }}" class="content-changes-list-wrap" tabindex="-1">
        <{{ $h2 }} class="content-changes-subtitle">Lista zmian</{{ $h2 }}>

        @if ($counts['all'] === 0)
            <p class="content-changes-empty">Listę zmian na 2027 rok opublikujemy wkrótce.</p>
        @else
            <div class="content-changes-filter-row">
                <p class="content-changes-filter-label" id="{{ $uid }}-f1">Czego dotyczy</p>
                <div class="content-changes-filters" role="group" aria-labelledby="{{ $uid }}-f1">
                    @foreach ($filters as $key => $label)
                        <button type="button" class="content-changes-filter" x-on:click="filter = @js($key)"
                            x-bind:aria-pressed="(filter === @js($key)).toString()" aria-pressed="{{ $a['filter'] === $key ? 'true' : 'false' }}">
                            {{ $label }} <span class="content-changes-filter-count">({{ $counts[$key] }})</span>
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="content-changes-filter-row">
                <p class="content-changes-filter-label" id="{{ $uid }}-f2">Kogo dotyczy</p>
                <div class="content-changes-filters" role="group" aria-labelledby="{{ $uid }}-f2">
                    @foreach ($audiences as $key => $label)
                        <button type="button" class="content-changes-filter" x-on:click="audience = @js($key)"
                            x-bind:aria-pressed="(audience === @js($key)).toString()" aria-pressed="{{ $a['audience'] === $key ? 'true' : 'false' }}">
                            @if ($key !== 'all')<i class="fa-solid {{ $key === 'institutions' ? 'fa-building' : 'fa-user' }}" aria-hidden="true"></i> @endif{{ $label }} <span class="content-changes-filter-count">({{ $audienceCounts[$key] }})</span>
                        </button>
                    @endforeach
                </div>
            </div>
            <p class="content-changes-status" aria-live="polite" x-text="'Pokazujemy ' + count + ' ' + label(count) + '.'">Pokazujemy {{ $pos($visibleCount) }}.</p>

            <ul class="content-changes-list" role="list">
                @foreach ($items as $item)
                    @php $type = OfferDocumentChange::TYPES[$item['type']]; @endphp
                    <li id="{{ $uid }}-{{ $item['id'] }}" class="content-changes-card is-{{ $item['type'] }}"
                        x-show="visible(@js($item['scope']), @js($item['audience']))">
                        <p class="content-changes-meta">
                            <span class="content-changes-type"><i class="fa-solid {{ $type['icon'] }}" aria-hidden="true"></i> {{ $type['label'] }}</span>
                            <span class="content-changes-scope">{{ $item['scope'] === 'document' ? 'Dokument' : 'Oferta szkoleniowa' }}</span>
                            <span class="content-changes-audience"><i class="fa-solid {{ ['institutions' => 'fa-building', 'individuals' => 'fa-user'][$item['audience']] ?? 'fa-users' }}" aria-hidden="true"></i> Dotyczy: {{ $audienceText[$item['audience']] }}</span>
                        </p>
                        <{{ $h3 }} class="content-changes-card-title">{{ $item['title'] }}</{{ $h3 }}>

                        <p class="content-changes-label">Jaka zmiana</p>
                        @foreach (preg_split('/\n{2,}/', $item['what']) as $para)
                            <p class="content-changes-text">{!! nl2br(e($para), false) !!}</p>
                        @endforeach

                        @if ($item['scope'] === 'offer' && ($item['before'] !== '' || $item['after'] !== ''))
                            <dl class="content-changes-compare">
                                <div class="content-changes-was">
                                    <dt>Było w 2026</dt>
                                    <dd>{{ $item['before'] !== '' ? $item['before'] : 'Nie było' }}</dd>
                                </div>
                                <i class="fa-solid fa-arrow-right content-changes-compare-arrow" aria-hidden="true"></i>
                                <div class="content-changes-is">
                                    <dt>Jest w 2027</dt>
                                    <dd>{{ $item['after'] !== '' ? $item['after'] : 'Wycofane' }}</dd>
                                </div>
                            </dl>
                        @endif

                        @if ($item['why'] !== '')
                            <p class="content-changes-label">Dlaczego</p>
                            @foreach (preg_split('/\n{2,}/', $item['why']) as $para)
                                <p class="content-changes-text">{!! nl2br(e($para), false) !!}</p>
                            @endforeach
                        @endif

                        @if ($item['date'] || $item['quarter'])
                            <p class="content-changes-date">
                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                Obowiązuje od
                                @if ($item['date'])
                                    <time datetime="{{ $item['date'] }}">{{ $item['date_label'] }}</time>
                                @else
                                    {{ OfferDocumentChange::QUARTERS[$item['quarter']] }}
                                @endif
                            </p>
                        @endif

                        @if ($item['doc_url'] || $item['page_url'])
                            <p class="content-changes-card-actions">
                                @if ($item['doc_url'])
                                    @php $meta = implode(', ', array_filter([$item['doc_format'], $item['doc_size']])); @endphp
                                    <a href="{{ $item['doc_url'] }}" class="content-changes-btn">
                                        <i class="fa-solid fa-download" aria-hidden="true"></i>
                                        Pobierz {{ $item['title'] }}@if ($meta !== '') ({{ $meta }})@endif
                                    </a>
                                @endif
                                @if ($item['page_url'])
                                    <a href="{{ $item['page_url'] }}" class="content-changes-more">Więcej: {{ $item['page_title'] }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                                @endif
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($quarters->isNotEmpty())
        <div class="content-changes-timeline">
            <{{ $h2 }} class="content-changes-subtitle">Kiedy co wchodzi</{{ $h2 }}>
            <ol class="content-changes-quarters">
                @foreach ($quarters as $q => $group)
                    <li>
                        <p class="content-changes-quarter">{{ OfferDocumentChange::QUARTERS[$q] }}</p>
                        <ul role="list">
                            @foreach ($group as $item)
                                <li><a href="#{{ $uid }}-{{ $item['id'] }}" x-on:click="filter = 'all'; audience = 'all'">{{ $item['title'] }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    @if ($a['closing_title'] !== '' || $a['closing_label'] !== '')
        <div class="content-changes-closing">
            @if ($a['closing_title'] !== '')
                <{{ $h2 }} class="content-changes-subtitle">{{ $a['closing_title'] }}</{{ $h2 }}>
            @endif
            @if ($a['closing_text'] !== '')
                <p class="content-changes-text">{{ $a['closing_text'] }}</p>
            @endif
            @if ($a['closing_label'] !== '' && $a['closing_url'] !== '')
                <p><a href="{{ $a['closing_url'] }}" class="content-changes-btn is-light">{{ $a['closing_label'] }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></p>
            @endif
        </div>
    @endif
</section>
