@extends('saas.layout')
@section('title', 'Domeny')
@section('content')
    <div class="page-head"><h1>Domeny</h1></div>
    <p class="muted">Własne domeny instalacji. Domena staje się głównym adresem, gdy odpowiada przez HTTPS. Do tego czasu instalacja działa pod {{ config('sektorcms.central_domain') }}/nazwa. Harmonogram sprawdza domeny co godzinę.</p>

    @if ($tenants->isEmpty())
        <p class="muted">Żadna instalacja nie ma jeszcze własnej domeny.</p>
    @else
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Domeny instalacji</caption>
                <thead><tr><th scope="col">Domena</th><th scope="col">Instalacja</th><th scope="col">Stan</th><th scope="col">Sprawdzono</th><th scope="col"><span class="sr-only">Akcje</span></th></tr></thead>
                <tbody>
                    @foreach ($tenants as $tenant)
                        @php([$domainLabel, $domainDot] = $tenant->domainState())
                        <tr>
                            <td>{{ $tenant->domain }}</td>
                            <td><a href="{{ route('saas.tenants.show', $tenant) }}">{{ $tenant->name }}</a></td>
                            <td><span class="dot {{ $domainDot }}">{{ $domainLabel }}</span></td>
                            <td>{{ $tenant->domain_checked_at?->format('d.m.Y H:i') ?? '—' }}</td>
                            <td>
                                <form method="post" action="{{ route('saas.tenants.verify-domain', $tenant) }}">
                                    @csrf
                                    <button class="link-btn" type="submit">Sprawdź<span class="sr-only"> {{ $tenant->domain }}</span></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2>Jak dopiąć domenę</h2>
    <ol>
        <li>Wpisz domenę w edycji instalacji.</li>
        <li>W DNS domeny ustaw rekord A (i AAAA) na adres serwera SektorCMS{{ $centralAddresses ? ': '.implode(', ', $centralAddresses) : '' }}. Dla subdomeny, np. www, wystarczy CNAME na {{ config('sektorcms.central_domain') }}.</li>
        <li>Dodaj domenę na serwerze i włącz dla niej certyfikat HTTPS.</li>
        <li>Kliknij „Sprawdź”. Od tej chwili linki prowadzą pod domenę, a stary adres przekierowuje na nią.</li>
    </ol>
@endsection
