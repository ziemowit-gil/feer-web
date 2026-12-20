@extends('saas.layout')
@section('title', $customer->exists ? 'Edycja klienta' : 'Nowy klient')
@section('content')
    <div class="page-head"><h1>{{ $customer->exists ? 'Edycja: '.$customer->name : 'Nowy klient' }}</h1></div>

    <form method="post" action="{{ $customer->exists ? route('saas.customers.update', $customer) : route('saas.customers.store') }}" class="card">
        @csrf
        @if ($customer->exists) @method('PUT') @endif

        <div class="field">
            <label for="name">Nazwa (do faktury)</label>
            <input id="name" name="name" type="text" value="{{ old('name', $customer->name) }}" required maxlength="150" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name')<span class="error-text" id="name-error">{{ $message }}</span>@enderror
        </div>
        <div class="inline-fields">
            <div class="field">
                <label for="tax_id">NIP</label>
                <input id="tax_id" name="tax_id" type="text" inputmode="numeric" value="{{ old('tax_id', $customer->tax_id) }}" maxlength="20" aria-describedby="tax_id-hint">
                <span id="tax_id-hint" class="hint">Potrzebny do faktury w KSeF.</span>
                @error('tax_id')<span class="error-text">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="contact_person">Osoba kontaktowa</label>
                <input id="contact_person" name="contact_person" type="text" value="{{ old('contact_person', $customer->contact_person) }}" maxlength="150">
            </div>
        </div>
        <div class="inline-fields">
            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email', $customer->email) }}" maxlength="190" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<span class="error-text" id="email-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="phone">Telefon</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $customer->phone) }}" maxlength="40">
            </div>
        </div>
        <div class="field">
            <label for="address">Adres</label>
            <textarea id="address" name="address" rows="2" maxlength="500" aria-describedby="address-hint">{{ old('address', $customer->address) }}</textarea>
            <span id="address-hint" class="hint">Pierwszy wiersz: ulica i numer. Drugi: kod pocztowy i miejscowość.</span>
        </div>
        <div class="field">
            <label for="notes">Notatki</label>
            <textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $customer->notes) }}</textarea>
        </div>
        <div class="actions">
            <button class="btn" type="submit">Zapisz</button>
            <a class="btn secondary" href="{{ $customer->exists ? route('saas.customers.show', $customer) : route('saas.customers.index') }}">Anuluj</a>
        </div>
    </form>
@endsection
