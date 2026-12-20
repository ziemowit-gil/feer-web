@extends('saas.layout')
@section('title', 'Plany i cennik')
@section('content')
    <div class="page-head">
        <h1>Plany i cennik</h1>
        <div class="actions"><a class="btn" href="{{ route('saas.plans.create') }}">Dodaj plan</a></div>
    </div>
    <p class="muted">Plan wyznacza wersję CMS w instalacji (bezpłatna albo płatna z wybranymi funkcjami), cenę, okres próbny i limity. Ceny netto.</p>

    @if ($plans->isEmpty())
        <p class="muted">Brak planów.</p>
    @else
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Plany</caption>
                <thead><tr><th scope="col">Plan</th><th scope="col">Wersja</th><th scope="col">Cena</th><th scope="col">Próba</th><th scope="col">Limity</th><th scope="col" class="num-cell">Instalacje</th><th scope="col">Stan</th></tr></thead>
                <tbody>
                    @foreach ($plans as $plan)
                        <tr>
                            <td><a href="{{ route('saas.plans.edit', $plan) }}">{{ $plan->name }}</a><br><span class="muted">{{ $plan->key }}</span></td>
                            <td>{{ $plan->editionLabel() }}@if ($plan->featureList())<br><span class="muted">{{ count($plan->featureList()) }} wybranych funkcji</span>@endif</td>
                            <td>{{ $plan->priceSummary() }}</td>
                            <td>{{ $plan->trial_days ? $plan->trial_days.' dni' : 'bez próby' }}</td>
                            <td>{{ $plan->limitsSummary() }}</td>
                            <td class="num-cell">{{ $plan->tenants_count }}</td>
                            <td>
                                <span class="dot {{ $plan->is_active ? 'dot-ok' : 'dot-muted' }}">{{ $plan->is_active ? 'Dostępny' : 'Wyłączony' }}</span>
                                @if ($plan->is_active && ! $plan->is_public)<br><span class="muted">tylko z panelu</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
