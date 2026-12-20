@extends('saas.layout')
@section('title', 'Operacje')
@section('content')
    <div class="page-head"><h1>Operacje</h1></div>
    <p class="muted">Operacje na wszystkich {{ $tenantsCount }} instalacjach (bez archiwum). Harmonogram robi to samo automatycznie: przegląd rozliczeń codziennie rano, sprawdzenie instalacji i domen co godzinę.</p>

    @if (session('results'))
        <h2>Wynik migracji</h2>
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Wynik migracji w instalacjach</caption>
                <thead><tr><th scope="col">Instalacja</th><th scope="col">Wynik</th><th scope="col">Szczegóły</th></tr></thead>
                <tbody>
                    @foreach (session('results') as $row)
                        <tr>
                            <td>{{ $row['slug'] }}</td>
                            <td><span class="dot {{ $row['ok'] ? 'dot-ok' : 'dot-danger' }}">{{ $row['ok'] ? 'Gotowe' : 'Błąd' }}</span></td>
                            <td><pre class="output">{{ $row['text'] }}</pre></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="grid">
        <section class="card" aria-labelledby="op-migracje">
            <h2 id="op-migracje">Migracje</h2>
            <p>Po wdrożeniu nowej wersji CMS uruchamia migracje w bazie każdej instalacji.</p>
            <form method="post" action="{{ route('saas.operations.migrate') }}" data-confirm="Uruchomić migracje we wszystkich instalacjach?">
                @csrf
                <button class="btn" type="submit">Uruchom migracje</button>
            </form>
        </section>
        <section class="card" aria-labelledby="op-sprawdz">
            <h2 id="op-sprawdz">Sprawdzenie</h2>
            <p>Połączenie z bazą, niewykonane migracje, zużycie plików i kont, własne domeny.</p>
            <form method="post" action="{{ route('saas.operations.inspect') }}">
                @csrf
                <button class="btn secondary" type="submit">Sprawdź wszystkie</button>
            </form>
        </section>
        <section class="card" aria-labelledby="op-rozliczenia">
            <h2 id="op-rozliczenia">Rozliczenia</h2>
            <p>Koniec okresu próbnego, należności za kolejny okres, zaległości i wstrzymanie po {{ config('sektorcms.billing.grace_days', 14) }} dniach zwłoki.</p>
            <form method="post" action="{{ route('saas.operations.billing') }}">
                @csrf
                <button class="btn secondary" type="submit">Przejrzyj rozliczenia</button>
            </form>
        </section>
    </div>

    <h2>Ostatnie uruchomienia</h2>
    @include('saas.partials.activities', ['activities' => $lastRuns, 'hideTenant' => true])

    <h2>Z konsoli</h2>
    <ul class="plain-list">
        <li><code>php artisan sektorcms:each "migrate --force"</code>: migracje we wszystkich instalacjach</li>
        <li><code>php artisan sektorcms:billing</code>: przegląd rozliczeń</li>
        <li><code>php artisan sektorcms:inspect</code>: sprawdzenie instalacji i domen</li>
        <li><code>php artisan sektorcms:tenants</code>: lista instalacji</li>
    </ul>
@endsection
