@extends('saas.layout')
@section('title', $customer->name)
@section('content')
    <div class="page-head">
        <h1>{{ $customer->name }}</h1>
        <div class="actions">
            <a class="btn" href="{{ route('saas.tenants.create', ['klient' => $customer->id]) }}">Załóż instalację</a>
            <a class="btn secondary" href="{{ route('saas.customers.edit', $customer) }}">Edytuj</a>
        </div>
    </div>

    <section class="card" aria-labelledby="dane-h">
        <h2 id="dane-h">Dane klienta</h2>
        <dl class="details">
            <dt>NIP</dt><dd>{{ $customer->tax_id ?? '—' }}</dd>
            <dt>Osoba kontaktowa</dt><dd>{{ $customer->contact_person ?? '—' }}</dd>
            <dt>E-mail</dt><dd>@if ($customer->email)<a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a>@else — @endif</dd>
            <dt>Telefon</dt><dd>{{ $customer->phone ?? '—' }}</dd>
            <dt>Adres</dt><dd>{!! $customer->address ? nl2br(e($customer->address)) : '—' !!}</dd>
            @if ($customer->notes)<dt>Notatki</dt><dd>{!! nl2br(e($customer->notes)) !!}</dd>@endif
        </dl>
    </section>

    <h2>Instalacje</h2>
    @if ($tenants->isEmpty())
        <p class="muted">Klient nie ma jeszcze instalacji.</p>
    @else
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Instalacje klienta</caption>
                <thead><tr><th scope="col">Instalacja</th><th scope="col">Plan</th><th scope="col">Stan</th><th scope="col">Do kiedy</th></tr></thead>
                <tbody>
                    @foreach ($tenants as $tenant)
                        <tr>
                            <td><a href="{{ route('saas.tenants.show', $tenant) }}">{{ $tenant->name }}</a><br><span class="muted">{{ $tenant->displayAddress() }}</span></td>
                            <td>{{ $tenant->plan?->name ?? 'bez planu' }}</td>
                            <td><span class="dot {{ $tenant->dotClass() }}">{{ $tenant->statusLabel() }}</span></td>
                            <td>{{ $tenant->coveredUntil()?->format('d.m.Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2>Należności</h2>
    @include('saas.payments._table', ['payments' => $payments])

    @if ($tenants->isEmpty())
        <form method="post" action="{{ route('saas.customers.destroy', $customer) }}" data-confirm="Usunąć klienta {{ $customer->name }}?">
            @csrf
            @method('DELETE')
            <button class="link-btn danger" type="submit">Usuń klienta</button>
        </form>
    @endif
@endsection
