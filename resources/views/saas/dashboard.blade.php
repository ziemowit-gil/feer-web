@extends('saas.layout')
@section('title', 'Pulpit')
@section('content')
    <div class="page-head">
        <h1>Pulpit</h1>
        <div class="actions">
            <a class="btn secondary" href="{{ route('saas.payments.create') }}">Wystaw należność</a>
            <a class="btn" href="{{ route('saas.tenants.create') }}">Załóż instalację</a>
        </div>
    </div>

    <h2 class="sr-only">Podsumowanie</h2>
    <div class="grid" style="margin-bottom:1rem">
        <a class="stat" href="{{ route('saas.tenants.index') }}"><span class="num">{{ $tenantsCount }}</span><span class="label">Instalacje</span></a>
        <a class="stat" href="{{ route('saas.tenants.index', ['stan' => 'trial']) }}"><span class="num">{{ $counts['trial'] }}</span><span class="label">W okresie próbnym</span></a>
        <a class="stat" href="{{ route('saas.tenants.index', ['stan' => 'past_due']) }}"><span class="num">{{ $counts['past_due'] }}</span><span class="label">Z zaległą płatnością</span></a>
        <a class="stat" href="{{ route('saas.tenants.index', ['stan' => 'suspended']) }}"><span class="num">{{ $counts['suspended'] }}</span><span class="label">Wstrzymane</span></a>
        <div class="stat"><span class="num" style="font-size:1.4rem">{{ \App\SaaS\Money::format($mrr) }}</span><span class="label">Przychód miesięczny netto (MRR)</span></div>
        <a class="stat" href="{{ route('saas.payments.index', ['stan' => 'pending']) }}"><span class="num" style="font-size:1.4rem">{{ \App\SaaS\Money::format((int) $pending->sum('amount_gross')) }}</span><span class="label">Do zapłaty brutto ({{ $pending->count() }})</span></a>
        <a class="stat" href="{{ route('saas.customers.index') }}"><span class="num">{{ $customers }}</span><span class="label">Klienci</span></a>
    </div>

    <h2>Wymaga uwagi</h2>
    @if ($invoicesAttention > 0)
        <p class="dot dot-danger"><a href="{{ route('saas.invoices.index', ['stan' => 'uwaga']) }}">Faktury odrzucone przez KSeF albo z błędem wysyłki: {{ $invoicesAttention }}</a></p>
    @endif
    @if ($attention->isEmpty())
        <p class="dot dot-ok">Wszystkie instalacje w porządku.</p>
    @else
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Instalacje z problemami</caption>
                <thead><tr><th scope="col">Instalacja</th><th scope="col">Co się dzieje</th></tr></thead>
                <tbody>
                    @foreach ($attention as $row)
                        <tr>
                            <td><a href="{{ route('saas.tenants.show', $row['tenant']) }}">{{ $row['tenant']->name }}</a><br><span class="muted">{{ $row['tenant']->customer?->name ?? $row['tenant']->slug }}</span></td>
                            <td><ul class="issues">@foreach ($row['issues'] as $issue)<li class="lvl-{{ $issue['level'] }}">{{ $issue['text'] }}</li>@endforeach</ul></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2>Należności do zapłaty</h2>
    @include('saas.payments._table', ['payments' => $pending])

    <h2>Ostatnie zdarzenia</h2>
    @include('saas.partials.activities', ['activities' => $activities])
@endsection
