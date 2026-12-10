{{--
    Układ startowy nowej strony (formularz „najpierw ustawienia, treść w edytorze blokowym”):
    pusta strona, wzorzec edytora blokowego (App\Support\BlockPatterns) albo zapisany szablon stron.
    Po zapisie PageController::applyStartLayout zamienia wybór na bloki i otwiera edytor blokowy.
    Bez skryptu działa sam select; skrypt tylko pokazuje opis wybranej pozycji.
--}}
@php
    $startPatterns = collect(\App\Support\BlockPatterns::all())->groupBy('cat');
    $startTemplates = \App\Models\ContentTemplate::where('type', 'page')->orderBy('name')->get()
        ->filter(fn ($t) => ! empty($t->data['blocks']) || trim((string) ($t->data['content'] ?? '')) !== '');
    // ?uklad=klucz-wzorca albo ?uklad=szablon:ID (link „Nowa strona z tym szablonem” w Szablonach treści).
    $startUklad = (string) request('uklad', '');
    $startSelected = old('start_layout', $startUklad === '' ? '' : (str_starts_with($startUklad, 'szablon:') ? $startUklad : 'wzor:'.$startUklad));
@endphp
<div class="mt-3 rounded-md bg-white p-4" data-start-layout>
    <label for="start_layout" class="block text-sm font-bold text-ink">
        Układ startowy <span class="font-normal text-gray-700">(opcjonalnie)</span>
    </label>
    <p id="start_layout_help" class="mt-0.5 text-xs text-gray-700">
        Gotowy układ bloków z tekstami zastępczymi — w edytorze blokowym podmienisz je na własne. Szablony zapisujesz w edytorze blokowym przyciskiem „Dodaj z szablonu / Zarządzaj szablonami”.
    </p>
    <select id="start_layout" name="start_layout" aria-describedby="start_layout_help start_layout_desc"
        class="mt-2 w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
        <option value="" data-desc="Pusta strona — bloki dodasz sam w edytorze.">Pusta strona</option>
        @foreach (\App\Support\BlockPatterns::CATEGORIES as $cat => $label)
            @if ($startPatterns->has($cat))
                <optgroup label="Wzorce: {{ $label }}">
                    @foreach ($startPatterns[$cat] as $p)
                        <option value="wzor:{{ $p['key'] }}" data-desc="{{ $p['desc'] }}" @selected($startSelected === 'wzor:'.$p['key'])>{{ $p['title'] }}</option>
                    @endforeach
                </optgroup>
            @endif
        @endforeach
        @if ($startTemplates->isNotEmpty())
            <optgroup label="Zapisane szablony stron">
                @foreach ($startTemplates as $t)
                    <option value="szablon:{{ $t->id }}" data-desc="{{ $t->description ?: 'Szablon zapisany w panelu — treść jak w szablonie.' }}" @selected($startSelected === 'szablon:'.$t->id)>{{ $t->name }}</option>
                @endforeach
            </optgroup>
        @endif
    </select>
    <p id="start_layout_desc" class="mt-1 text-xs text-gray-700" aria-live="polite"></p>
    @error('start_layout') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
<script>
    (() => {
        const select = document.getElementById('start_layout');
        const desc = document.getElementById('start_layout_desc');
        if (!select || !desc) return;
        const show = () => { desc.textContent = select.selectedOptions[0]?.dataset.desc || ''; };
        select.addEventListener('change', show);
        show();
    })();
</script>
