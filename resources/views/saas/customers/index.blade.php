@extends('saas.layout')
@section('title', 'Klienci')
@section('content')
    <div class="page-head">
        <h1>Klienci <span class="count">({{ $customers->total() }})</span></h1>
        <div class="actions"><a class="btn" href="{{ route('saas.customers.create') }}">Dodaj klienta</a></div>
    </div>

    <form method="get" class="filter-bar" role="search" aria-label="Szukaj klientów">
        <div class="field field-wide">
            <label for="q">Szukaj</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" aria-describedby="q-hint">
            <span id="q-hint" class="hint">Nazwa, e-mail albo NIP</span>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn secondary">Szukaj</button>
            @if (request()->filled('q'))<a href="{{ route('saas.customers.index') }}">Wyczyść</a>@endif
        </div>
    </form>

    @if ($customers->isEmpty())
        <p class="muted">Brak klientów.</p>
    @else
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Klienci</caption>
                <thead><tr><th scope="col">Klient</th><th scope="col">NIP</th><th scope="col">E-mail</th><th scope="col" class="num-cell">Instalacje</th></tr></thead>
                <tbody>
                    @foreach ($customers as $customer)
                        <tr>
                            <td><a href="{{ route('saas.customers.show', $customer) }}">{{ $customer->name }}</a>@if ($customer->contact_person)<br><span class="muted">{{ $customer->contact_person }}</span>@endif</td>
                            <td>{{ $customer->tax_id ?? '—' }}</td>
                            <td>{{ $customer->email ?? '—' }}</td>
                            <td class="num-cell">{{ $customer->tenants_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $customers->links('saas.partials.pagination') }}</div>
    @endif
@endsection
