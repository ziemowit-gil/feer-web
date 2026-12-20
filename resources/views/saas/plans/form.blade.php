@extends('saas.layout')
@section('title', $plan->exists ? 'Edycja planu' : 'Nowy plan')
@section('content')
    <div class="page-head"><h1>{{ $plan->exists ? 'Edycja planu: '.$plan->name : 'Nowy plan' }}</h1></div>

    <form method="post" action="{{ $plan->exists ? route('saas.plans.update', $plan) : route('saas.plans.store') }}" class="card">
        @csrf
        @if ($plan->exists) @method('PUT') @endif

        <div class="inline-fields">
            <div class="field">
                <label for="name">Nazwa</label>
                <input id="name" name="name" type="text" value="{{ old('name', $plan->name) }}" required maxlength="150" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<span class="error-text" id="name-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="key">Klucz</label>
                <input id="key" name="key" type="text" value="{{ old('key', $plan->key) }}" required maxlength="40" spellcheck="false" aria-describedby="key-hint @error('key') key-error @enderror" @error('key') aria-invalid="true" @enderror>
                <span id="key-hint" class="hint">Małe litery, cyfry, - i _</span>
                @error('key')<span class="error-text" id="key-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="field">
            <label for="description">Opis</label>
            <textarea id="description" name="description" rows="2" maxlength="2000">{{ old('description', $plan->description) }}</textarea>
        </div>

        <fieldset class="field">
            <legend>Wersja CMS</legend>
            <ul class="checks">
                @foreach (\App\SaaS\Models\Plan::EDITIONS as $key => $label)
                    <li><label><input type="radio" name="edition" value="{{ $key }}" @checked(old('edition', $plan->edition) === $key)>{{ $label }}</label></li>
                @endforeach
            </ul>
            @error('edition')<span class="error-text">{{ $message }}</span>@enderror
        </fieldset>

        <fieldset class="field">
            <legend>Funkcje płatne w planie</legend>
            <p class="hint">Dotyczy wersji płatnej. Nic nie zaznaczone: wszystkie funkcje.</p>
            @php($selectedFeatures = (array) old('features', $plan->features ?? []))
            <ul class="checks">
                @foreach ($features as $key => $label)
                    <li><label><input type="checkbox" name="features[]" value="{{ $key }}" @checked(in_array($key, $selectedFeatures, true))>{{ $label }}</label></li>
                @endforeach
            </ul>
            @error('features.*')<span class="error-text">{{ $message }}</span>@enderror
        </fieldset>

        <div class="inline-fields">
            <div class="field">
                <label for="price_monthly">Cena miesięczna netto (zł)</label>
                <input id="price_monthly" name="price_monthly" type="text" inputmode="decimal" value="{{ old('price_monthly', $plan->exists ? \App\SaaS\Money::input($plan->price_monthly) : '') }}" maxlength="20" @error('price_monthly') aria-invalid="true" aria-describedby="price_monthly-error" @enderror>
                @error('price_monthly')<span class="error-text" id="price_monthly-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="price_yearly">Cena roczna netto (zł)</label>
                <input id="price_yearly" name="price_yearly" type="text" inputmode="decimal" value="{{ old('price_yearly', $plan->exists ? \App\SaaS\Money::input($plan->price_yearly) : '') }}" maxlength="20" @error('price_yearly') aria-invalid="true" aria-describedby="price_yearly-error" @enderror>
                @error('price_yearly')<span class="error-text" id="price_yearly-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="vat_rate">VAT (%)</label>
                <input id="vat_rate" name="vat_rate" type="number" min="0" max="100" value="{{ old('vat_rate', $plan->vat_rate ?? 23) }}" required>
                @error('vat_rate')<span class="error-text">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="trial_days">Okres próbny (dni)</label>
                <input id="trial_days" name="trial_days" type="number" min="0" max="365" value="{{ old('trial_days', $plan->trial_days ?? 0) }}" required>
                @error('trial_days')<span class="error-text">{{ $message }}</span>@enderror
            </div>
        </div>
        <p class="hint">Plan z ceną 0 jest bezpłatny: po okresie próbnym instalacja działa dalej bez należności.</p>

        <div class="inline-fields">
            <div class="field">
                <label for="limit_storage_mb">Limit plików (MB)</label>
                <input id="limit_storage_mb" name="limit_storage_mb" type="number" min="1" value="{{ old('limit_storage_mb', $plan->limit_storage_mb) }}">
            </div>
            <div class="field">
                <label for="limit_users">Limit kont</label>
                <input id="limit_users" name="limit_users" type="number" min="1" value="{{ old('limit_users', $plan->limit_users) }}">
            </div>
            <div class="field">
                <label for="limit_sites">Limit witryn</label>
                <input id="limit_sites" name="limit_sites" type="number" min="1" value="{{ old('limit_sites', $plan->limit_sites) }}">
            </div>
            <div class="field">
                <label for="sort">Kolejność</label>
                <input id="sort" name="sort" type="number" min="-1000" max="1000" value="{{ old('sort', $plan->sort ?? 0) }}">
            </div>
        </div>
        <p class="hint">Puste limity: bez limitu. Przekroczenia widać w „Wymaga uwagi”; instalacja działa dalej.</p>

        <ul class="checks">
            <li><label><input type="checkbox" name="is_active" value="1" @checked(session()->hasOldInput() ? old('is_active') : $plan->is_active)>Plan dostępny przy zakładaniu instalacji</label></li>
            <li><label><input type="checkbox" name="is_public" value="1" @checked(session()->hasOldInput() ? old('is_public') : $plan->is_public)>Plan publiczny (do cennika na stronie)</label></li>
        </ul>

        <div class="actions">
            <button class="btn" type="submit">Zapisz</button>
            <a class="btn secondary" href="{{ route('saas.plans.index') }}">Anuluj</a>
        </div>
    </form>
@endsection
