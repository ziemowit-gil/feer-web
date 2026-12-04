{{-- ═══ DLA UCZESTNIKÓW SZKOLEŃ ═══ --}}
@php
    $tpCategories = \App\Models\NewsCategory::orderBy('order')->orderBy('name')->get(['id', 'name']);
    $tpLinkFields = [
        'icon' => ['label' => 'Ikona', 'ph' => 'Ikona, np. calendar-days'],
        'title' => ['label' => 'Nazwa linku', 'ph' => 'np. Panel kursanta'],
        'url' => ['label' => 'Adres', 'ph' => 'https://… albo /plany-zajec'],
        'note' => ['label' => 'Opis', 'ph' => 'Krótki opis (opcjonalnie)'],
    ];
    $tpLinkCols = 'grid gap-2 sm:grid-cols-[1fr_2fr_2fr_2fr_auto]';
    $tpDocFields = [
        'group' => ['label' => 'Grupa', 'ph' => 'Grupa, np. Regulaminy'],
        'title' => ['label' => 'Tytuł', 'ph' => 'Tytuł dokumentu'],
        'url' => ['label' => 'Adres', 'ph' => 'https://… albo /storage/plik.pdf'],
        'note' => ['label' => 'Opis', 'ph' => 'Opis (opcjonalnie)'],
    ];
    $tpDocCols = 'grid gap-2 sm:grid-cols-[1fr_2fr_2fr_2fr_auto]';
@endphp
<div data-type-fields="training_participants" class="space-y-5 border-t border-gray-100 pt-5 {{ $currentType === 'training_participants' ? '' : 'hidden' }}">
    <p class="text-sm font-bold uppercase tracking-wide text-muted">Dla uczestników szkoleń</p>
    <div>
        <label for="td-tp-lead" class="{{ $lbl }}">Lead (1–2 zdania pod tytułem)</label>
        <textarea id="td-tp-lead" name="type_data[lead]" rows="2" class="{{ $inp }}">{{ $td['lead'] ?? '' }}</textarea>
    </div>

    <div class="{{ $box }}" data-td-repeater>
        <p class="text-xs font-bold uppercase text-muted">Najważniejsze linki (kafelki na górze strony)</p>
        <p class="text-xs text-muted">Ikona to nazwa z Font Awesome bez „fa-”, np. calendar-days, book-open, laptop. Puste pole = strzałka.</p>
        <div data-td-rows class="space-y-2">
            @foreach ($tdRows('links') as $i => $row)
                {!! $recRow('links', $tpLinkFields, 'Usuń link', $i, $row, $tpLinkCols) !!}
            @endforeach
        </div>
        <button type="button" data-td-add class="{{ $addBtn }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj link</button>
        <template data-td-template>{!! $recRow('links', $tpLinkFields, 'Usuń link', null, [], $tpLinkCols) !!}</template>
    </div>

    <div class="{{ $box }}">
        <p class="text-xs font-bold uppercase text-muted">Aktualności</p>
        <div class="grid gap-3 sm:grid-cols-3">
            <div>
                <label for="td-tp-news-heading" class="{{ $lbl }}">Nagłówek sekcji</label>
                <input type="text" id="td-tp-news-heading" name="type_data[news_heading]" value="{{ $td['news_heading'] ?? '' }}" placeholder="Aktualności dla uczestników" class="{{ $inp }}">
            </div>
            <div>
                <label for="td-tp-news-category" class="{{ $lbl }}">Kategoria aktualności</label>
                <select id="td-tp-news-category" name="type_data[news_category_id]" class="{{ $inp }}">
                    <option value="">Wszystkie aktualności</option>
                    @foreach ($tpCategories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) ($td['news_category_id'] ?? '') === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="td-tp-news-limit" class="{{ $lbl }}">Ile pokazać (0 = ukryj sekcję)</label>
                <input type="number" id="td-tp-news-limit" name="type_data[news_limit]" min="0" max="12" value="{{ $td['news_limit'] ?? 4 }}" class="{{ $inp }}">
            </div>
        </div>
        <p class="text-xs text-muted">Pokazują się najnowsze opublikowane aktualności z wybranej kategorii. Dodaj kategorię, np. „Dla kursantów”, i przypisuj do niej komunikaty dla uczestników.</p>
    </div>

    <div class="{{ $box }}" data-td-repeater>
        <p class="text-xs font-bold uppercase text-muted">Dokumenty (grupa, tytuł, adres pliku lub strony, opis)</p>
        <div data-td-rows class="space-y-2">
            @foreach ($tdRows('docs') as $i => $row)
                {!! $recRow('docs', $tpDocFields, 'Usuń dokument', $i, $row, $tpDocCols) !!}
            @endforeach
        </div>
        <button type="button" data-td-add class="{{ $addBtn }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj dokument</button>
        <template data-td-template>{!! $recRow('docs', $tpDocFields, 'Usuń dokument', null, [], $tpDocCols) !!}</template>
    </div>

    <div class="{{ $box }}">
        <p class="text-xs font-bold uppercase text-muted">Kontakt w sprawie szkoleń (kolumna boczna)</p>
        <div class="grid gap-3 sm:grid-cols-3">
            <div><label for="td-tp-contact-name" class="{{ $lbl }}">Osoba lub dział</label><input type="text" id="td-tp-contact-name" name="type_data[contact_name]" value="{{ $td['contact_name'] ?? '' }}" class="{{ $inp }}"></div>
            <div><label for="td-tp-contact-email" class="{{ $lbl }}">E-mail</label><input type="email" id="td-tp-contact-email" name="type_data[contact_email]" value="{{ $td['contact_email'] ?? '' }}" class="{{ $inp }}"></div>
            <div><label for="td-tp-contact-phone" class="{{ $lbl }}">Telefon</label><input type="text" id="td-tp-contact-phone" name="type_data[contact_phone]" value="{{ $td['contact_phone'] ?? '' }}" class="{{ $inp }}"></div>
        </div>
    </div>

    <p class="text-xs text-muted">Treść strony (edytor powyżej) pokazuje się pod aktualnościami. Pliki z zakładki „Pliki” są dodatkowo na dole jako „Pliki do pobrania”.</p>
</div>
