@extends('saas.layout')
@section('title', 'Płatności')
@section('content')
    <div class="page-head">
        <h1>Płatności</h1>
        <div class="actions"><a class="btn" href="{{ route('saas.payments.create') }}">Wystaw należność</a></div>
    </div>

    @php($current = (string) request('stan'))
    <nav class="section-nav" aria-label="Filtr płatności">
        @foreach (['' => 'Wszystkie', 'pending' => 'Do zapłaty', 'po-terminie' => 'Po terminie', 'paid' => 'Opłacone', 'cancelled' => 'Anulowane'] as $key => $label)
            <a href="{{ route('saas.payments.index', array_filter(['stan' => $key, 'instalacja' => request('instalacja')])) }}" @if ($current === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <p>Do zapłaty razem: <strong>{{ \App\SaaS\Money::format($pendingTotal) }}</strong> brutto.</p>

    @include('saas.payments._table', ['payments' => $payments])
    <div class="pagination">{{ $payments->links('saas.partials.pagination') }}</div>
@endsection
