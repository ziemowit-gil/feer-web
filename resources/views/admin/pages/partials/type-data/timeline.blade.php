{{-- ═══ OŚ CZASU: historia w kolejnych wpisach ═══ --}}
@php
    $tlOrder = ($td['tl_order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
    // Wiersz wpisu osi: rok, tytuł, opis, zdjęcie z opisem, link z napisem.
    $tlRow = function ($i, array $row = []) use ($inp, $rmBtn) {
        $n = 'type_data[tl_items]['.$i.']';
        $f = fn (string $key, string $ph, string $label, string $extra = '') => '<input type="text" name="'.$n.'['.$key.']" value="'.e($row[$key] ?? '').'" placeholder="'.e($ph).'" aria-label="'.e($label).'" class="'.$inp.'" '.$extra.'>';

        return '<div data-td-row class="space-y-2 rounded-md bg-white p-3">'
            .'<div class="grid gap-2 sm:grid-cols-[8rem_1fr_auto]">'.$f('year', 'Rok, np. 2015', 'Rok albo data').$f('title', 'Tytuł wydarzenia', 'Tytuł wydarzenia')
            .'<button type="button" data-td-remove class="'.$rmBtn.'" aria-label="Usuń wpis"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></div>'
            .'<textarea rows="2" name="'.$n.'[text]" placeholder="Co się wtedy wydarzyło" aria-label="Opis wydarzenia" class="'.$inp.'">'.e($row['text'] ?? '').'</textarea>'
            .'<div class="grid gap-2 sm:grid-cols-2">'.$f('image', 'Zdjęcie: /storage/… albo https://…', 'Zdjęcie', 'data-library-url').$f('image_alt', 'Tekst alternatywny zdjęcia (puste = ozdoba)', 'Tekst alternatywny zdjęcia').'</div>'
            .'<div class="grid gap-2 sm:grid-cols-2">'.$f('url', 'Link (opcjonalnie): /adres albo https://…', 'Link').$f('link_label', 'Napis linku, np. Zobacz relację', 'Napis linku').'</div>'
            .'</div>';
    };
@endphp
<div data-type-fields="timeline" class="space-y-5 border-t border-gray-100 pt-5 {{ $currentType === 'timeline' ? '' : 'hidden' }}">
    <p class="text-sm font-bold uppercase tracking-wide text-muted">Oś czasu</p>
    <p class="text-sm text-ink">Historia w kolejnych wpisach. Treść strony (edytor) stoi nad osią jako wstęp. Wpisy z tym samym rokiem trafiają pod jeden rok.</p>
    <div>
        <label for="td-tl-lead" class="{{ $lbl }}">Lead (1–2 zdania pod tytułem)</label>
        <textarea id="td-tl-lead" name="type_data[lead]" rows="2" class="{{ $inp }}">{{ $td['lead'] ?? '' }}</textarea>
    </div>
    <fieldset>
        <legend class="{{ $lbl }}">Kolejność na stronie</legend>
        <div class="flex flex-wrap gap-x-6 gap-y-2">
            <label class="flex items-center gap-2 text-sm"><input type="radio" name="type_data[tl_order]" value="asc" @checked($tlOrder === 'asc') class="border-gray-500 text-brand-dark focus:ring-brand-dark"> Jak na liście poniżej</label>
            <label class="flex items-center gap-2 text-sm"><input type="radio" name="type_data[tl_order]" value="desc" @checked($tlOrder === 'desc') class="border-gray-500 text-brand-dark focus:ring-brand-dark"> Odwrotnie (ostatni wpis na górze)</label>
        </div>
    </fieldset>
    <div class="{{ $box }}" data-td-repeater>
        <p class="text-xs font-bold uppercase text-muted">Wpisy osi czasu</p>
        <div data-td-rows class="space-y-3">
            @foreach ($tdRows('tl_items') as $i => $row)
                {!! $tlRow($i, $row) !!}
            @endforeach
        </div>
        <button type="button" data-td-add class="{{ $addBtn }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj wpis</button>
        <template data-td-template>{!! $tlRow('__INDEX__') !!}</template>
    </div>
</div>
