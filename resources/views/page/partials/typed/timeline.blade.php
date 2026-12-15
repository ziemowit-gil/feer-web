{{--
    Typ „Oś czasu”: tytuł i lead, wstęp (treść strony), potem lista lat z wpisami (tytuł, opis, zdjęcie, link).
    Wpisy z tym samym rokiem stoją pod jednym rokiem. Płasko: pionowa linia i znaczniki w kolorze marki,
    style w tym pliku (bez builda). Lista to <ol>, rok to nagłówek, więc czytnik ekranu przechodzi po latach.
--}}
@php
    $td = $page->typeData();
    $items = array_values(array_filter($td['tl_items'] ?? [], fn ($r) => filled($r['title'] ?? null) || filled($r['text'] ?? null) || filled($r['image'] ?? null)));
    if (($td['tl_order'] ?? 'asc') === 'desc') {
        $items = array_reverse($items);
    }
    // Kolejne wpisy z tym samym rokiem → jedna grupa.
    $groups = [];
    foreach ($items as $item) {
        $year = trim((string) ($item['year'] ?? ''));
        $last = count($groups) - 1;
        if ($last >= 0 && $groups[$last]['year'] === $year) {
            $groups[$last]['items'][] = $item;
        } else {
            $groups[] = ['year' => $year, 'items' => [$item]];
        }
    }
@endphp
@once
    <style>
        .tl-list { list-style: none; margin: 2.5rem 0 0; padding: 0; }
        .tl-group { position: relative; padding: 0 0 2.5rem 2.5rem; border-left: .25rem solid var(--color-brand-light, #e8f0ff); margin-left: .5rem; }
        .tl-group:last-child { padding-bottom: 0; }
        .tl-group::before { content: ""; position: absolute; left: -.75rem; top: .35rem; width: 1.25rem; height: 1.25rem; background: var(--color-brand-dark, #1752bf); }
        .tl-year { margin: 0; font-size: 1.875rem; line-height: 1.2; font-weight: 800; color: var(--color-brand-dark, #1752bf); }
        .tl-items { list-style: none; margin: 1rem 0 0; padding: 0; }
        .tl-item + .tl-item { margin-top: 2rem; }
        .tl-title { margin: 0; font-size: 1.25rem; line-height: 1.3; font-weight: 700; color: #1d1d1a; }
        .tl-text { margin: .5rem 0 0; max-width: 42rem; font-size: 1.0625rem; line-height: 1.65; color: #1d1d1a; }
        .tl-img { display: block; margin-top: 1rem; width: 100%; max-width: 36rem; height: auto; }
        .tl-link { display: inline-flex; align-items: center; gap: .5rem; min-height: 2.75rem; margin-top: .5rem; font-weight: 700; color: var(--color-brand-dark, #1752bf); text-decoration: underline; text-underline-offset: 4px; }
        .tl-link:hover { color: #1d1d1a; }
        .tl-link:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 3px; }
        @media (max-width: 40rem) { .tl-group { padding-left: 1.5rem; } .tl-year { font-size: 1.5rem; } }
        @media print { .tl-group { break-inside: avoid; } }
    </style>
@endonce
<section class="mx-auto max-w-4xl px-4 py-12" data-page-type="timeline">
    @include('page.partials.typed._head')

    @if (filled($page->content))
        <div class="prose max-w-none text-ink">{!! $page->content !!}</div>
    @endif

    @if ($groups)
        <ol class="tl-list">
            @foreach ($groups as $group)
                <li class="tl-group">
                    @if ($group['year'] !== '')<h2 class="tl-year">{{ $group['year'] }}</h2>@endif
                    <ul class="tl-items" role="list">
                        @foreach ($group['items'] as $item)
                            <li class="tl-item">
                                @if (filled($item['title'] ?? null))
                                    @if ($group['year'] !== '')<h3 class="tl-title">{{ $item['title'] }}</h3>@else<h2 class="tl-title">{{ $item['title'] }}</h2>@endif
                                @endif
                                @if (filled($item['text'] ?? null))<p class="tl-text">{!! nl2br(e($item['text'])) !!}</p>@endif
                                @if (filled($item['image'] ?? null))
                                    <img src="{{ $item['image'] }}" alt="{{ $item['image_alt'] ?? '' }}" class="tl-img" loading="lazy">
                                @endif
                                @if (filled($item['url'] ?? null))
                                    <a href="{{ $item['url'] }}" class="tl-link">{{ filled($item['link_label'] ?? null) ? $item['link_label'] : 'Dowiedz się więcej' }}@if (filled($item['title'] ?? null) && blank($item['link_label'] ?? null))<span class="sr-only">: {{ $item['title'] }}</span>@endif <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i></a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ol>
    @else
        <p class="mt-8 text-lg text-ink">Oś czasu nie ma jeszcze wpisów.</p>
    @endif
</section>
