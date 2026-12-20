@extends('saas.layout')
@section('title', 'Faktury i KSeF')
@section('content')
    @php
        $modeLabel = ['test' => 'testowe (api-test)', 'demo' => 'przedprodukcyjne (demo)', 'production' => 'produkcyjne'][$mode] ?? $mode;
    @endphp
    <div class="page-head">
        <h1>Faktury i KSeF</h1>
        @if ($ksefEnabled)
            <div class="actions">
                <form method="post" action="{{ route('saas.invoices.sync') }}">
                    @csrf
                    <button class="btn" type="submit">Wyślij do KSeF teraz</button>
                </form>
                @if ($attention > 0)
                    <form method="post" action="{{ route('saas.invoices.sync') }}">
                        @csrf
                        <input type="hidden" name="retry" value="1">
                        <button class="btn secondary" type="submit">Wyślij ponownie odrzucone</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <ul class="summary" aria-label="Ustawienia faktur">
        <li><span class="summary-label">Fakturowanie</span><span class="dot {{ $invoicingEnabled ? ($missing ? 'dot-warn' : 'dot-ok') : 'dot-muted' }}">{{ $invoicingEnabled ? ($missing ? 'Włączone, brak danych sprzedawcy' : 'Włączone') : 'Wyłączone' }}</span></li>
        <li><span class="summary-label">KSeF</span><span class="dot {{ $ksefEnabled ? ($hasCredentials ? 'dot-ok' : 'dot-warn') : 'dot-muted' }}">{{ $ksefEnabled ? 'Środowisko '.$modeLabel.($hasCredentials ? '' : ', brak tokenu') : 'Wysyłka wyłączona' }}</span></li>
        <li><span class="summary-label">Sprzedawca</span><span>{{ ($seller['name'] ?? null) ?: '—' }}@if (filled($seller['nip'] ?? null)), NIP {{ $seller['nip'] }}@endif</span></li>
        <li><span class="summary-label">Czekają na KSeF</span><span>{{ $waiting }}</span></li>
        <li><span class="summary-label">Wymagają uwagi</span><span class="dot {{ $attention ? 'dot-danger' : 'dot-ok' }}">{{ $attention }}</span></li>
    </ul>

    @if ($invoicingEnabled && $missing)
        <div class="alert warn" role="status">Faktury nie powstaną, dopóki nie uzupełnisz w pliku .env: {{ implode(', ', $missing) }}.</div>
    @endif
    @if ($ksefEnabled && ! $hasCredentials)
        <div class="alert warn" role="status">Wysyłka do KSeF jest włączona, ale nie ma tokenu (SEKTORCMS_KSEF_TOKEN) ani certyfikatu (SEKTORCMS_KSEF_CERTIFICATE).</div>
    @endif

    <details class="advanced">
        <summary>Jak to działa</summary>
        <p>Faktura FA(3) powstaje, gdy oznaczysz należność jako opłaconą, albo przyciskiem „Wystaw fakturę” w Płatnościach (wtedy z terminem i rachunkiem do zapłaty). Dane nabywcy pochodzą z karty klienta: nazwa, NIP i adres. Klient bez NIP dostaje fakturę z oznaczeniem „brak identyfikatora”.</p>
        <p>Co 15 minut komenda <code>sektorcms:ksef</code> wysyła nowe faktury i odbiera numery KSeF oraz UPO. Faktura odrzucona przez KSeF nie istnieje w systemie. Popraw dane klienta i użyj „Wyślij ponownie”: numer zostaje ten sam, data wystawienia zmienia się na dzisiejszą.</p>
    </details>

    <nav class="section-nav" aria-label="Filtr faktur">
        @foreach (['' => 'Wszystkie', 'pending' => 'Czekają na wysyłkę', 'sent' => 'Wysłane', 'accepted' => 'W KSeF', 'uwaga' => 'Wymagają uwagi'] as $key => $label)
            <a href="{{ route('saas.invoices.index', array_filter(['stan' => $key])) }}" @if ($filter === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <form method="get" action="{{ route('saas.invoices.index') }}" class="inline-fields" role="search">
        @if ($filter !== '')<input type="hidden" name="stan" value="{{ $filter }}">@endif
        <div class="field">
            <label for="numer">Numer faktury albo numer KSeF</label>
            <input id="numer" name="numer" type="search" value="{{ $search }}">
        </div>
        <button class="btn secondary" type="submit">Szukaj</button>
    </form>

    @if ($invoices->isEmpty())
        <p class="muted">Brak faktur.</p>
    @else
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Faktury</caption>
                <thead>
                    <tr>
                        <th scope="col">Numer</th>
                        <th scope="col">Nabywca</th>
                        <th scope="col">Instalacja</th>
                        <th scope="col" class="num-cell">Brutto</th>
                        <th scope="col">KSeF</th>
                        <th scope="col"><span class="sr-only">Pliki i akcje</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td>{{ $invoice->number }}<br><span class="muted">{{ $invoice->issued_on->format('d.m.Y') }}@if ($invoice->payment), {{ $invoice->payment->number }}@endif</span></td>
                            <td>{{ $invoice->buyerName() }}<br><span class="muted">{{ filled($invoice->buyer['nip'] ?? null) ? 'NIP '.$invoice->buyer['nip'] : 'bez NIP' }}</span></td>
                            <td>@if ($invoice->tenant)<a href="{{ route('saas.tenants.show', $invoice->tenant) }}">{{ $invoice->tenant->name }}</a>@else<span class="muted">—</span>@endif</td>
                            <td class="num-cell">{{ \App\SaaS\Money::format($invoice->amount_gross) }}<br><span class="muted">VAT {{ $invoice->vat_rate === 'zw' ? 'zw.' : ($invoice->vat_rate === '0 KR' ? '0%' : $invoice->vat_rate.'%') }}</span></td>
                            <td>
                                <p class="dot {{ $invoice->dotClass() }}">{{ $invoice->statusLabel() }}</p>
                                @if ($invoice->ksef_number)<span class="muted">{{ $invoice->ksef_number }}</span>@endif
                                @if ($invoice->ksef_error)<p class="error-text">{{ \Illuminate\Support\Str::limit($invoice->ksef_error, 300) }}</p>@endif
                            </td>
                            <td>
                                <div class="stack tight">
                                    @if (filled($invoice->xml))<a href="{{ route('saas.invoices.xml', $invoice) }}">Pobierz XML<span class="sr-only"> {{ $invoice->number }}</span></a>@endif
                                    @if (filled($invoice->upo))<a href="{{ route('saas.invoices.upo', $invoice) }}">Pobierz UPO<span class="sr-only"> {{ $invoice->number }}</span></a>@endif
                                    @if ($ksefEnabled && $invoice->canSend())
                                        <form method="post" action="{{ route('saas.invoices.send', $invoice) }}">
                                            @csrf
                                            <button class="link-btn" type="submit">{{ $invoice->ksef_status === 'pending' ? 'Wyślij teraz' : 'Wyślij ponownie' }}<span class="sr-only"> {{ $invoice->number }}</span></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $invoices->links('saas.partials.pagination') }}</div>
    @endif
@endsection
