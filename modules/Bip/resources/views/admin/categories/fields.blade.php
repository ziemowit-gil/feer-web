@php $inputCls = 'w-full rounded border-gray-500 focus:border-brand-dark focus-visible:ring-2 focus-visible:ring-brand-dark'; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="mb-1 block text-sm font-bold">Nazwa działu <span class="text-red-700" aria-hidden="true">*</span><span class="sr-only">(wymagane)</span></label>
        <input type="text" id="name" name="name" required maxlength="255" value="{{ old('name', $category->name) }}" class="{{ $inputCls }}">
    </div>
    <div>
        <label for="parent_id" class="mb-1 block text-sm font-bold">Dział nadrzędny</label>
        <select id="parent_id" name="parent_id" class="{{ $inputCls }}">
            <option value="">— główny poziom menu —</option>
            @foreach ($options as $id => $label)
                <option value="{{ $id }}" @selected((int) old('parent_id', $category->parent_id) === $id)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="slug" class="mb-1 block text-sm font-bold">Adres (slug)</label>
        <input type="text" id="slug" name="slug" maxlength="255" aria-describedby="slug-hint" value="{{ old('slug', $category->slug) }}" class="{{ $inputCls }}">
        <p id="slug-hint" class="mt-1 text-xs text-muted">Puste = z nazwy. Strona działu: /bip/dzial/adres</p>
    </div>
    <div>
        <label for="order" class="mb-1 block text-sm font-bold">Kolejność</label>
        <input type="number" id="order" name="order" min="0" value="{{ old('order', $category->order ?? 0) }}" class="w-28 rounded border-gray-500 focus-visible:ring-2 focus-visible:ring-brand-dark">
    </div>
    <div class="sm:col-span-2">
        <label for="description" class="mb-1 block text-sm font-bold">Opis</label>
        <textarea id="description" name="description" rows="2" maxlength="2000" class="{{ $inputCls }}">{{ old('description', $category->description) }}</textarea>
    </div>
    <label class="flex items-center gap-2 text-sm font-bold">
        <input type="checkbox" name="is_required" value="1" @checked(old('is_required', $category->is_required)) class="rounded border-gray-500 text-brand-dark focus-visible:ring-2 focus-visible:ring-brand-dark">
        Dział wymagany przepisami (panel ostrzega, gdy jest pusty)
    </label>
</div>
