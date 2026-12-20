@if ($payments->isEmpty())
    <p class="muted">Brak należności.</p>
@else
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Należności</caption>
            <thead>
                <tr>
                    <th scope="col">Numer</th>
                    @if ($showTenant ?? true)<th scope="col">Instalacja</th>@endif
                    <th scope="col">Okres</th>
                    <th scope="col" class="num-cell">Brutto</th>
                    <th scope="col">Termin</th>
                    <th scope="col">Stan</th>
                    <th scope="col">Faktura</th>
                    <th scope="col"><span class="sr-only">Akcje</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr>
                        <td>{{ $payment->number ?? '—' }}<br><span class="muted">{{ $payment->description }}</span></td>
                        @if ($showTenant ?? true)
                            <td>@if ($payment->tenant)<a href="{{ route('saas.tenants.show', $payment->tenant) }}">{{ $payment->tenant->name }}</a>@else<span class="muted">usunięta</span>@endif</td>
                        @endif
                        <td>{{ $payment->periodLabel() }}</td>
                        <td class="num-cell">{{ \App\SaaS\Money::format($payment->amount_gross) }}<br><span class="muted">netto {{ \App\SaaS\Money::format($payment->amount_net) }}</span></td>
                        <td>{{ $payment->due_on?->format('d.m.Y') ?? '—' }}</td>
                        <td><p class="dot {{ $payment->dotClass() }}">{{ $payment->statusLabel() }}</p>@if ($payment->paid_at)<span class="muted">{{ $payment->paid_at->format('d.m.Y') }}, {{ \App\SaaS\Models\Payment::METHODS[$payment->method] ?? $payment->method }}</span>@endif</td>
                        <td>
                            @if ($payment->invoice)
                                <a href="{{ route('saas.invoices.index', ['numer' => $payment->invoice->number]) }}">{{ $payment->invoice->number }}</a>
                                <p class="dot {{ $payment->invoice->dotClass() }}">{{ $payment->invoice->statusLabel() }}</p>
                            @elseif ($payment->status !== 'cancelled' && \App\SaaS\Ksef\Invoicing::enabled())
                                <form method="post" action="{{ route('saas.payments.invoice', $payment) }}">
                                    @csrf
                                    <button class="link-btn" type="submit">Wystaw fakturę<span class="sr-only"> do {{ $payment->number }}</span></button>
                                </form>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($payment->status === 'pending')
                                <form method="post" action="{{ route('saas.payments.pay', $payment) }}" class="inline-fields">
                                    @csrf
                                    <div class="field">
                                        <label for="method-{{ $payment->id }}" class="sr-only">Sposób zapłaty {{ $payment->number }}</label>
                                        <select id="method-{{ $payment->id }}" name="method">
                                            @foreach (\App\SaaS\Models\Payment::METHODS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                        </select>
                                    </div>
                                    <button class="btn secondary" type="submit">Opłacona<span class="sr-only"> {{ $payment->number }}</span></button>
                                </form>
                                <form method="post" action="{{ route('saas.payments.cancel', $payment) }}" data-confirm="Anulować należność {{ $payment->number }}?">
                                    @csrf
                                    <button class="link-btn danger" type="submit">Anuluj<span class="sr-only"> {{ $payment->number }}</span></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
