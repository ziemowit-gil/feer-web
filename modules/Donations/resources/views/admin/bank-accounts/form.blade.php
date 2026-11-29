@extends('admin.layout')
@section('title', $account->exists ? 'Rachunek: ' . $account->tr('label', 'pl') : 'Nowy rachunek')
@section('content')
    @include('donations::admin.partials.nav')
    @php $inp = 'w-full rounded border-gray-300 focus:border-brand-dark focus:ring-brand-dark'; $lbl = 'mb-1 block text-sm font-bold text-ink'; @endphp
    <form method="POST" action="{{ $account->exists ? route('admin.donations_module.rachunki.update', $account) : route('admin.donations_module.rachunki.store') }}" class="max-w-3xl space-y-4 rounded-md bg-white p-6">
        @csrf @if ($account->exists) @method('PUT') @endif
        @include('donations::admin.partials.tr-field', ['name' => 'label', 'label' => 'Nazwa rachunku (np. „Darowizny w złotych”)', 'value' => $account->label, 'required' => true, 'max' => 120])
        <div class="grid gap-4 sm:grid-cols-3">
            <div><label for="currency" class="{{ $lbl }}">Waluta</label><select id="currency" name="currency" class="{{ $inp }}">@foreach (config('donations.currencies') as $c)<option @selected(old('currency', $account->currency) === $c)>{{ $c }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label for="iban" class="{{ $lbl }}">Numer rachunku / IBAN</label><input id="iban" name="iban" required value="{{ old('iban', $account->exists ? $account->formattedIban() : '') }}" class="{{ $inp }} font-mono" aria-describedby="iban-h"><p id="iban-h" class="mt-1 text-xs text-muted">26 cyfr dla rachunku polskiego albo pełny IBAN. Sprawdzamy sumę kontrolną.</p></div>
            <div><label for="swift" class="{{ $lbl }}">SWIFT/BIC</label><input id="swift" name="swift" value="{{ old('swift', $account->swift) }}" class="{{ $inp }} font-mono"></div>
            <div class="sm:col-span-2"><label for="bank_name" class="{{ $lbl }}">Bank</label><input id="bank_name" name="bank_name" value="{{ old('bank_name', $account->bank_name) }}" class="{{ $inp }}"></div>
            <div class="sm:col-span-2"><label for="recipient" class="{{ $lbl }}">Odbiorca</label><input id="recipient" name="recipient" required value="{{ old('recipient', $account->recipient) }}" class="{{ $inp }}"></div>
            <div><label for="recipient_nip" class="{{ $lbl }}">NIP odbiorcy (do kodu QR)</label><input id="recipient_nip" name="recipient_nip" inputmode="numeric" value="{{ old('recipient_nip', $account->recipient_nip) }}" class="{{ $inp }}"></div>
        </div>
        @include('donations::admin.partials.tr-field', ['name' => 'transfer_title', 'label' => 'Tytuł przelewu', 'value' => $account->transfer_title, 'help' => 'Puste = tekst domyślny „Darowizna na cele statutowe”.'])
        <div class="flex flex-wrap items-end gap-6 text-sm">
            <label class="inline-flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark" @checked(old('is_active', $account->is_active))> Aktywny</label>
            <div><label for="sort" class="{{ $lbl }}">Kolejność</label><input id="sort" type="number" min="0" max="99" name="sort" value="{{ old('sort', $account->sort) }}" class="{{ $inp }} w-20"></div>
        </div>
        <div class="flex flex-wrap gap-2 border-t border-gray-200 pt-4">
            <button class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink" type="submit">Zapisz</button>
            <a href="{{ route('admin.donations_module.rachunki.index') }}" class="rounded-md bg-gray-100 px-5 py-2 text-sm font-bold text-gray-700 hover:bg-brand-light">Anuluj</a>
        </div>
    </form>
    @if ($account->exists)
        <form method="POST" action="{{ route('admin.donations_module.rachunki.destroy', $account) }}" class="mt-4" onsubmit="return confirm('Usunąć rachunek?')">@csrf @method('DELETE')<button class="text-sm font-bold text-red-800 underline" type="submit">Usuń rachunek</button></form>
    @endif
@endsection
