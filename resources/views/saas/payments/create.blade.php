@extends('saas.layout')
@section('title', 'Nowa należność')
@section('content')
    <div class="page-head"><h1>Nowa należność</h1></div>

    @if (! $selected)
        <form method="get" action="{{ route('saas.payments.create') }}" class="card">
            <div class="field">
                <label for="instalacja">Instalacja</label>
                <select id="instalacja" name="instalacja" required>
                    <option value="">— wybierz —</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}">{{ $tenant->name }} ({{ $tenant->slug }})</option>
                    @endforeach
                </select>
            </div>
            <div class="actions"><button class="btn" type="submit">Dalej</button></div>
        </form>
    @else
        <form method="post" action="{{ route('saas.payments.store') }}" class="card">
            @csrf
            <input type="hidden" name="tenant_id" value="{{ $selected->id }}">
            <p>Instalacja: <strong>{{ $selected->name }}</strong> (<a href="{{ route('saas.payments.create') }}">zmień</a>)@if ($selected->plan), plan {{ $selected->plan->name }}@endif</p>

            <div class="field">
                <label for="description">Za co</label>
                <input id="description" name="description" type="text" value="{{ old('description', 'Abonament SektorCMS'.($selected->plan ? ': '.$selected->plan->name : '')) }}" required maxlength="190" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>
                @error('description')<span class="error-text" id="description-error">{{ $message }}</span>@enderror
            </div>
            <div class="inline-fields">
                <div class="field">
                    <label for="period_from">Okres od</label>
                    <input id="period_from" name="period_from" type="date" value="{{ old('period_from') }}">
                </div>
                <div class="field">
                    <label for="period_to">Okres do</label>
                    <input id="period_to" name="period_to" type="date" value="{{ old('period_to') }}">
                    @error('period_to')<span class="error-text">{{ $message }}</span>@enderror
                </div>
            </div>
            <div class="inline-fields">
                <div class="field">
                    <label for="amount_net">Kwota netto (zł)</label>
                    <input id="amount_net" name="amount_net" type="text" inputmode="decimal" value="{{ old('amount_net', $defaultNet) }}" required maxlength="20" @error('amount_net') aria-invalid="true" aria-describedby="amount_net-error" @enderror>
                    @error('amount_net')<span class="error-text" id="amount_net-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="vat_rate">VAT (%)</label>
                    <input id="vat_rate" name="vat_rate" type="number" min="0" max="100" value="{{ old('vat_rate', $defaultVat) }}" required>
                </div>
                <div class="field">
                    <label for="due_on">Termin płatności</label>
                    <input id="due_on" name="due_on" type="date" value="{{ old('due_on', today()->addDays((int) config('sektorcms.billing.payment_due_days', 14))->format('Y-m-d')) }}">
                </div>
            </div>
            <div class="field">
                <label for="notes">Notatki</label>
                <textarea id="notes" name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
            </div>
            <div class="actions">
                <button class="btn" type="submit">Wystaw należność</button>
                <a class="btn secondary" href="{{ route('saas.tenants.show', $selected) }}">Anuluj</a>
            </div>
        </form>
    @endif
@endsection
