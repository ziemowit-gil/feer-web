@extends('saas.layout')
@section('title', 'Instalacje')
@section('content')
    @php($filtered = request()->hasAny(['q', 'stan', 'plan']))
    <div class="page-head">
        <h1>Instalacje <span class="count">({{ $tenants->total() }})</span></h1>
        <div class="actions"><a class="btn" href="{{ route('saas.tenants.create') }}">Załóż instalację</a></div>
    </div>

    <form method="get" class="filter-bar" role="search" aria-label="Filtruj instalacje">
        <div class="field field-wide">
            <label for="q">Szukaj</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" aria-describedby="q-hint">
            <span id="q-hint" class="hint">Nazwa, adres albo domena</span>
        </div>
        <div class="field">
            <label for="stan">Stan</label>
            <select id="stan" name="stan">
                <option value="">Wszystkie poza archiwum</option>
                @foreach (\App\Multitenancy\Tenant::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected(request('stan') === $key)>{{ $label }}</option>
                @endforeach
                <option value="archiwum" @selected(request('stan') === 'archiwum')>W archiwum</option>
            </select>
        </div>
        <div class="field">
            <label for="plan">Plan</label>
            <select id="plan" name="plan">
                <option value="">Wszystkie</option>
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected((int) request('plan') === $plan->id)>{{ $plan->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn secondary">Filtruj</button>
            @if ($filtered)<a href="{{ route('saas.tenants.index') }}">Wyczyść</a>@endif
        </div>
    </form>

    @if ($tenants->isEmpty())
        <p class="muted">{{ $filtered ? 'Brak instalacji dla tych filtrów.' : 'Nie ma jeszcze żadnej instalacji.' }}</p>
    @else
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Instalacje</caption>
                <thead><tr><th scope="col">Instalacja</th><th scope="col">Klient</th><th scope="col">Plan</th><th scope="col">Stan</th><th scope="col">Do kiedy</th></tr></thead>
                <tbody>
                    @foreach ($tenants as $tenant)
                        <tr>
                            <td><a href="{{ route('saas.tenants.show', $tenant) }}">{{ $tenant->name }}</a><br><span class="muted">{{ $tenant->displayAddress() }}</span></td>
                            <td>{{ $tenant->customer?->name ?? '—' }}</td>
                            <td>{{ $tenant->plan?->name ?? 'bez planu' }}@if ($tenant->plan?->isPaid())<br><span class="muted">{{ \App\SaaS\Models\Plan::CYCLES[$tenant->billing_cycle] ?? '' }}</span>@endif</td>
                            <td><span class="dot {{ $tenant->dotClass() }}">{{ $tenant->statusLabel() }}</span></td>
                            <td>{{ $tenant->coveredUntil()?->format('d.m.Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $tenants->links('saas.partials.pagination') }}</div>
    @endif
@endsection
