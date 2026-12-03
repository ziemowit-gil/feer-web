{{-- Dział menu przedmiotowego dokumentu BIP (zamiast płaskiej kategorii). --}}
@php
    $bipOptions = \Modules\Bip\Support\SubjectMenu::options();
    $bipCurrent = (int) old('bip_category_id', $document->bip_category_id);
    $bipAllowed = \Modules\Bip\Support\BipRoles::allowedCategoryIds(auth()->user());
@endphp
<div>
    <label for="bip_category_id" class="mb-1 block text-sm font-bold">Dział menu przedmiotowego <span class="text-red-700" aria-hidden="true">*</span><span class="sr-only">(wymagane)</span></label>
    <select id="bip_category_id" name="bip_category_id" required aria-describedby="bip_category_id-hint"
        class="w-full rounded border-gray-500 focus:border-brand-dark focus-visible:ring-2 focus-visible:ring-brand-dark">
        <option value="">— wybierz dział —</option>
        @foreach ($bipOptions as $id => $label)
            @if ($bipAllowed === null || in_array($id, $bipAllowed, true) || $id === $bipCurrent)
                <option value="{{ $id }}" @selected($bipCurrent === $id)>{{ $label }}</option>
            @endif
        @endforeach
    </select>
    <p id="bip_category_id-hint" class="mt-1 text-xs text-muted">Działy wg rozporządzenia w sprawie BIP. Zmienisz je w zakładce „Działy BIP”.</p>
</div>
