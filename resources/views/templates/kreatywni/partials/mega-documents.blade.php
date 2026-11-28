{{--
    Blok „Dokumenty” w rozwijanym menu pozycji „O nas” (szablon „kreatywni”, KreatywniMegaMenu::withDocuments): karta
    z dokumentami z modułu „Dokumenty – Kreatywni” — tylko już dodane (plik, strona albo adres; „w przygotowaniu” są na
    stronie „O nas”), ikona typu, nazwa jako link, typ i rozmiar pliku — oraz „Wszystkie dokumenty”. Płasko, bez tła.
    Zmienne: $item (documents, documentsUrl, documentsMore), $kcMegaIndex (numer pozycji menu — do unikalnych id).
--}}
@php
    $kcMdIcon = fn (array $d) => match (true) {
        $d['kind'] === 'pending' => 'fa-hourglass-half',
        $d['kind'] === 'page' => 'fa-file-lines',
        $d['kind'] === 'link' => 'fa-arrow-up-right-from-square',
        str_starts_with((string) $d['meta'], 'PDF') => 'fa-file-pdf',
        (bool) preg_match('/^(DOC|DOCX|ODT|RTF)\b/', (string) $d['meta']) => 'fa-file-word',
        (bool) preg_match('/^(XLS|XLSX|ODS)\b/', (string) $d['meta']) => 'fa-file-excel',
        default => 'fa-file-arrow-down',
    };
    $kcMdId = 'kc-mega-docs-'.($kcMegaIndex ?? 0);
@endphp
@once
    <style>
        /* Płasko, bez tła: kolumna jak pozostałe grupy menu, oddzielona cienką linią. */
        @media (min-width: 1024px) {
            .kc-mega-in.has-docs { grid-template-columns: 17rem minmax(0, 1fr) 18rem; }
            .kc-mega-docs { padding-left: 1.75rem; border-left: 1px solid var(--kc-line); }
        }
        .kc-mega-docs { align-self: start; }
        .kc-mega-docs-title { display: inline-flex; align-items: center; gap: .5rem; min-height: 2.5rem; margin: 0 0 .35rem; padding-bottom: .25rem; border-bottom: 3px solid var(--kc-lime); font-size: 1rem; font-weight: 800; color: var(--kc-forest); }
        .kc-mega-docs-title i { color: var(--kc-green); font-size: .95rem; }
        .kc-mega-docs ul { margin: 0; padding: 0; list-style: none; }
        .kc-mega-docs li a { display: flex; gap: .6rem; align-items: flex-start; min-height: 2.5rem; padding: .4rem 0; color: var(--kc-ink); font-size: .95rem; font-weight: 600; line-height: 1.35; text-decoration: none; }
        .kc-mega-docs li a > i { flex: none; width: 1.1rem; margin-top: .15rem; color: var(--kc-green); text-align: center; }
        .kc-mega-docs li a:hover, .kc-mega-docs li a:focus-visible { color: var(--kc-forest); }
        .kc-mega-docs li a:hover .kc-mega-docs-name, .kc-mega-docs li a:focus-visible .kc-mega-docs-name { text-decoration: underline; text-decoration-color: var(--kc-lime); text-decoration-thickness: 2px; text-underline-offset: 4px; }
        .kc-mega-docs-meta { display: block; margin-top: .1rem; font-size: .8rem; font-weight: 600; color: var(--kc-muted); }
        .kc-mega-docs-all { display: inline-flex; align-items: center; gap: .4rem; min-height: 2.5rem; margin-top: .25rem; font-size: .95rem; font-weight: 700; color: var(--kc-forest); text-decoration: underline; text-decoration-color: var(--kc-lime); text-decoration-thickness: 2px; text-underline-offset: 4px; }
        .kc-mega-docs-all:hover { text-decoration-color: var(--kc-forest); }
    </style>
@endonce
<div class="kc-mega-docs">
    <p id="{{ $kcMdId }}" class="kc-mega-docs-title"><i class="fa-solid fa-folder-open" aria-hidden="true"></i>Dokumenty</p>
    <ul aria-labelledby="{{ $kcMdId }}">
        @foreach ($item->documents as $doc)
            <li>
                <a href="{{ $doc['href'] }}"@if ($doc['kind'] === 'link' && preg_match('#^https?://#i', (string) $doc['url'])) target="_blank" rel="noopener"@endif>
                    <i class="fa-solid {{ $kcMdIcon($doc) }}" aria-hidden="true"></i>
                    <span>
                        <span class="kc-mega-docs-name">{{ $doc['title'] }}</span>
                        @if ($doc['meta'])<span class="kc-mega-docs-meta">{{ $doc['meta'] }}</span>@endif
                        @if ($doc['kind'] === 'pending')<span class="kc-mega-docs-meta">w przygotowaniu</span>@endif
                        @if ($doc['kind'] === 'link' && preg_match('#^https?://#i', (string) $doc['url']))<span class="kc-sr"> (otwiera się w nowej karcie)</span>@endif
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
    <a href="{{ $item->documentsUrl }}" class="kc-mega-docs-all">{{ $item->documentsMore > 0 ? 'Wszystkie dokumenty (+'.$item->documentsMore.')' : 'Wszystkie dokumenty' }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
</div>
