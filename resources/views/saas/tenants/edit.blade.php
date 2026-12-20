@extends('saas.layout')
@section('title', 'Edycja: '.$tenant->name)
@section('content')
    <div class="page-head"><h1>Edycja: {{ $tenant->name }}</h1></div>

    <form method="post" action="{{ route('saas.tenants.update', $tenant) }}" class="card">
        @csrf
        @method('PUT')
        @include('saas.tenants._fields', ['isNew' => false])

        <div class="inline-fields">
            <div class="field">
                <label for="trial_ends_at">Okres próbny do</label>
                <input id="trial_ends_at" name="trial_ends_at" type="date" value="{{ old('trial_ends_at', $tenant->trial_ends_at?->format('Y-m-d')) }}">
                @error('trial_ends_at')<span class="error-text">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="paid_until">Opłacona do</label>
                <input id="paid_until" name="paid_until" type="date" value="{{ old('paid_until', $tenant->paid_until?->format('Y-m-d')) }}">
                @error('paid_until')<span class="error-text">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="field">
            <label for="notes">Notatki (widać je tylko w panelu SektorCMS)</label>
            <textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $tenant->notes) }}</textarea>
        </div>

        @include('saas.tenants._database', ['isNew' => false])

        <div class="actions">
            <button class="btn" type="submit">Zapisz</button>
            <a class="btn secondary" href="{{ route('saas.tenants.show', $tenant) }}">Anuluj</a>
        </div>
    </form>
@endsection
