@extends('admin.layout')
@section('title', 'Wpłata ' . $payment->session_id)
@section('content')
    @include('donations::admin.partials.nav')
    @php $M = fn ($v) => \Modules\Donations\Services\Money::format((int) $v, $payment->currency); @endphp
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-md bg-white p-5 lg:col-span-2" aria-labelledby="p-det">
            <h2 id="p-det" class="mb-3 text-lg font-bold">Szczegóły wpłaty</h2>
            <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                @foreach ([
                    'Kwota' => $M($payment->amount) . ' ' . ($payment->frequency === 'monthly' ? '(miesięcznie)' : '(jednorazowo)'),
                    'Status' => \Modules\Donations\Models\Payment::STATUSES[$payment->status] ?? $payment->status,
                    'Kampania' => $payment->campaign?->tr('title', 'pl') ?? '—',
                    'Rodzaj' => ['initial' => 'pierwsza wpłata', 'renewal' => 'obciążenie cykliczne', 'card_update' => 'zmiana karty'][$payment->kind] ?? $payment->kind,
                    'Bramka / metoda' => config('donations.gateways.' . $payment->gateway . '.label', $payment->gateway) . ($payment->method ? ' / ' . $payment->method : ''),
                    'ID u operatora' => $payment->external_id ?: '—',
                    'Utworzona' => $payment->created_at->format('d.m.Y H:i:s'),
                    'Opłacona' => $payment->paid_at?->format('d.m.Y H:i:s') ?? '—',
                    'E-mail' => $payment->snapshot('email'),
                    'Imię i nazwisko' => trim($payment->snapshot('first_name') . ' ' . $payment->snapshot('last_name')) ?: '—',
                    'Firma' => $payment->snapshot('company') ?: '—',
                    'Adres do potwierdzenia' => $payment->snapshot('address') ?: '—',
                    'Anonimowo' => $payment->is_anonymous ? 'tak' : 'nie',
                    'Zgody' => collect($payment->consents ?? [])->only(['terms', 'ticker', 'marketing'])->filter()->keys()->map(fn ($k) => ['terms' => 'regulamin', 'ticker' => 'lista wpłat', 'marketing' => 'informacje'][$k])->implode(', ') ?: '—',
                    'Adres wysyłki cegiełki' => $payment->shipping ? implode(', ', array_filter((array) $payment->shipping)) : '—',
                    'Potwierdzenie e-mail' => $payment->receipt_sent_at?->format('d.m.Y H:i') ?? 'nie wysłano',
                    'Webhook wychodzący' => $payment->webhook_sent_at?->format('d.m.Y H:i') ?? '—',
                    'Błąd' => $payment->failure_reason ?: '—',
                ] as $k => $v)
                    <div><dt class="text-xs font-bold uppercase text-muted">{{ $k }}</dt><dd>{{ $v }}</dd></div>
                @endforeach
            </dl>
            @if ($payment->subscription)
                <p class="mt-4 text-sm">Wpłata cykliczna: {{ \Modules\Donations\Models\Subscription::STATUSES[$payment->subscription->status] }}, następne obciążenie {{ $payment->subscription->next_charge_at?->format('d.m.Y') ?? '—' }}. <a class="font-bold text-brand-dark underline" href="{{ route('admin.donations_module.subscriptions.index') }}">Wpłaty cykliczne</a></p>
            @endif
        </section>
        <div class="space-y-6">
            @if ($payment->status === 'completed')
                <section class="rounded-md bg-white p-5"><h2 class="mb-2 text-lg font-bold">Potwierdzenie</h2>
                    <a href="{{ route('admin.donations_module.payments.pdf', $payment) }}" class="inline-flex items-center gap-2 rounded bg-gray-100 px-4 py-2 text-sm font-bold hover:bg-brand-light"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> Pobierz PDF</a></section>
            @endif
            @if (\Modules\Donations\Services\ModuleAccess::can(auth()->user(), 'payments.status'))
            <section class="rounded-md bg-white p-5" aria-labelledby="p-status">
                <h2 id="p-status" class="mb-2 text-lg font-bold">Zmień status ręcznie</h2>
                <form method="POST" action="{{ route('admin.donations_module.payments.status', $payment) }}" class="space-y-3 text-sm">
                    @csrf
                    <div><label for="st" class="mb-1 block font-bold">Nowy status</label>
                        <select id="st" name="status" class="w-full rounded border-gray-300">@foreach (['completed' => 'Opłacona', 'refunded' => 'Zwrócona', 'cancelled' => 'Anulowana', 'failed' => 'Nieudana'] as $k => $v)<option value="{{ $k }}" @disabled(! $payment->canTransitionTo($k))>{{ $v }}</option>@endforeach</select></div>
                    <div><label for="note" class="mb-1 block font-bold">Powód (do historii)</label><input id="note" name="note" required maxlength="300" class="w-full rounded border-gray-300"></div>
                    <button class="rounded bg-brand-dark px-4 py-2 font-bold text-white hover:bg-ink" type="submit">Zapisz status</button>
                    <p class="text-xs text-muted">Zwrot pieniędzy wykonaj w panelu operatora. Tu zapisujesz tylko stan w CMS.</p>
                </form>
            </section>
            @endif
        </div>
    </div>

    <section class="mt-6 rounded-md bg-white p-5" aria-labelledby="p-audit">
        <h2 id="p-audit" class="mb-3 text-lg font-bold">Historia statusów (audyt)</h2>
        <ol class="space-y-3 text-sm">
            @foreach ($payment->events as $ev)
                <li class="rounded-md bg-gray-50 p-3">
                    <p><strong>{{ $ev->created_at?->format('d.m.Y H:i:s') }}</strong> · {{ $ev->source }} · {{ $ev->from_status ? $ev->from_status . ' → ' : '' }}{{ $ev->status }}@if ($ev->note) — {{ $ev->note }}@endif</p>
                    @if ($ev->payload)<details class="mt-1"><summary class="cursor-pointer text-xs font-bold text-brand-dark">Surowe dane</summary><pre class="mt-1 max-h-64 overflow-auto whitespace-pre-wrap break-all text-xs">{{ \Illuminate\Support\Str::limit($ev->payload, 5000) }}</pre></details>@endif
                </li>
            @endforeach
        </ol>
        @if ($webhooks->isNotEmpty())
            <h3 class="mb-2 mt-5 font-bold">Powiadomienia operatora</h3>
            <ul class="space-y-2 text-sm">
                @foreach ($webhooks as $w)
                    <li class="rounded-md bg-gray-50 p-3">{{ $w->created_at->format('d.m.Y H:i:s') }} · <code>{{ $w->event_key }}</code> · podpis {{ $w->signature_valid ? 'poprawny' : 'BŁĘDNY' }} · {{ $w->processed_at ? 'przetworzone' : 'nieprzetworzone' }}@if ($w->error) — <span class="text-red-800">{{ $w->error }}</span>@endif
                        <details class="mt-1"><summary class="cursor-pointer text-xs font-bold text-brand-dark">Payload</summary><pre class="mt-1 max-h-64 overflow-auto whitespace-pre-wrap break-all text-xs">{{ \Illuminate\Support\Str::limit($w->payload, 5000) }}</pre></details></li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
