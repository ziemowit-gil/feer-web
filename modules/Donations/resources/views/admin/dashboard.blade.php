@extends('admin.layout')
@section('title', 'Darowizny i zbiórki')
@section('content')
    @include('donations::admin.partials.nav')
    @include('donations::admin.partials.license-banner')
    @if (\Illuminate\Support\Facades\Route::has('admin.darowizny.index') && auth()->user()?->isAdmin())
        <p class="mb-4 rounded-md bg-white px-4 py-3 text-sm text-muted">Moduł zastępuje stare zbiórki i wpłaty z rdzenia CMS (Przelewy24 → SZO), więc ich pozycje zniknęły z menu. Dane zostały: <a class="font-bold text-brand-dark underline" href="{{ route('admin.darowizny.index') }}">stare wpłaty</a>@if (\Illuminate\Support\Facades\Route::has('admin.kampanie.index')), <a class="font-bold text-brand-dark underline" href="{{ route('admin.kampanie.index') }}">stare zbiórki</a>@endif.</p>
    @endif
    @php $M = fn ($v, $c = 'PLN') => \Modules\Donations\Services\Money::format((int) $v, $c);
        $dnCan = fn (string $a) => \Modules\Donations\Services\ModuleAccess::can(auth()->user(), $a); @endphp

    <h2 class="sr-only">Podsumowanie</h2>
    <dl class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['Wpłaty w tym miesiącu', $M($stats['month_sum']), $stats['month_count'] . ' opłaconych'],
            ['Łącznie zebrano online', $M($stats['total_sum']), 'od uruchomienia modułu'],
            ['Aktywne wpłaty cykliczne', $stats['active_subs'], $M($stats['mrr']) . ' miesięcznie'],
            ['Wymaga uwagi', $stats['past_due'] + $stats['pending'], $stats['past_due'] . ' zaległych subskrypcji, ' . $stats['pending'] . ' wpłat bez odpowiedzi operatora > 1 h'],
        ] as [$label, $value, $sub])
            <div class="rounded-md bg-white p-4">
                <dt class="text-sm text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-2xl font-bold text-ink">{{ $value }}</dd>
                <dd class="text-xs text-muted">{{ $sub }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="grid gap-6 lg:grid-cols-3">
        @if ($dnCan('payments.view'))
        <section class="rounded-md bg-white p-5 lg:col-span-2" aria-labelledby="dn-recent">
            <div class="mb-3 flex items-center justify-between"><h2 id="dn-recent" class="text-lg font-bold">Ostatnie wpłaty</h2>
                <a href="{{ route('admin.donations_module.payments.index') }}" class="text-sm font-bold text-brand-dark underline">Wszystkie wpłaty</a></div>
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-muted"><tr><th class="py-2">Data</th><th class="py-2">Darczyńca</th><th class="py-2">Kampania</th><th class="py-2 pr-4 text-right">Kwota</th><th class="py-2">Status</th></tr></thead>
                <tbody>
                @forelse ($recent as $p)
                    <tr class="border-t border-gray-100">
                        <td class="py-2 whitespace-nowrap"><a class="font-bold text-brand-dark hover:underline" href="{{ route('admin.donations_module.payments.show', $p) }}">{{ $p->created_at->format('d.m H:i') }}</a></td>
                        <td class="py-2">{{ $p->snapshot('email') }}</td>
                        <td class="py-2">{{ $p->campaign?->tr('title', 'pl') ?? '—' }}</td>
                        <td class="py-2 pr-4 text-right whitespace-nowrap">{{ $M($p->amount, $p->currency) }}@if ($p->frequency === 'monthly') <span class="text-xs text-muted">/mies.</span>@endif</td>
                        <td class="py-2">@include('donations::admin.partials.status', ['status' => $p->status, 'label' => \Modules\Donations\Models\Payment::STATUSES[$p->status] ?? $p->status])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-muted">Jeszcze nie ma wpłat.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
        @else
        <section class="rounded-md bg-white p-5 lg:col-span-2"><h2 class="text-lg font-bold">Ostatnie wpłaty</h2><p class="mt-2 text-sm text-muted">Lista wpłat z danymi darczyńców jest dostępna dla ról z dostępem do wpłat (np. Księgowość, Koordynator zbiórek).</p></section>
        @endif

        <div class="space-y-6">
            <section class="rounded-md bg-white p-5" aria-labelledby="dn-lic">
                <h2 id="dn-lic" class="mb-2 text-lg font-bold">Licencja</h2>
                <p class="text-sm"><span class="font-bold">Plan:</span> {{ $licenseState['plan'] ? strtoupper($licenseState['plan']) : 'brak' }}
                    <span class="text-muted">({{ ['valid' => 'aktywna', 'grace' => 'karencja', 'invalid' => 'nieważna', 'missing' => 'brak klucza', 'grace_over' => 'karencja minęła'][$licenseState['status']] ?? $licenseState['status'] }})</span></p>
                <p class="mt-1 text-xs text-muted">{{ $licenseState['message'] }}</p>
            </section>
            <section class="rounded-md bg-white p-5" aria-labelledby="dn-gw">
                <h2 id="dn-gw" class="mb-2 text-lg font-bold">Bramki</h2>
                <ul class="space-y-1 text-sm">
                    @foreach (['payu' => 'PayU', 'tpay' => 'Tpay', 'p24' => 'Przelewy24'] as $code => $label)
                        @php $g = $gateways[$code] ?? null; @endphp
                        <li class="flex justify-between gap-2"><span>{{ $label }}</span>
                            <span class="text-xs font-bold {{ $g?->is_enabled ? 'text-green-900' : 'text-muted' }}">{{ $g?->is_enabled ? ($g->isSandbox() ? 'włączona — TRYB TESTOWY' : 'włączona — produkcja') : 'wyłączona' }}</span></li>
                    @endforeach
                </ul>
            </section>
            <section class="rounded-md bg-white p-5" aria-labelledby="dn-camp">
                <div class="mb-2 flex items-center justify-between"><h2 id="dn-camp" class="text-lg font-bold">Kampanie</h2>
                    @if ($dnCan('campaigns.manage'))<a href="{{ route('admin.donations_module.campaigns.create') }}" class="text-sm font-bold text-brand-dark underline">Nowa</a>@endif</div>
                <ul class="space-y-2 text-sm">
                    @forelse ($campaigns as $c)
                        <li><a href="{{ route('admin.donations_module.campaigns.edit', $c) }}" class="font-bold text-brand-dark hover:underline">{{ $c->tr('title', 'pl') }}</a>
                            <span class="block text-xs text-muted">{{ \Modules\Donations\Models\Campaign::STATUSES[$c->status] }} · {{ $M($c->raised_amount, $c->currency) }}@if ($c->isGoal()) z {{ $M($c->goal_amount, $c->currency) }} ({{ $c->progressPercent() }}%)@endif</span></li>
                    @empty
                        <li class="text-muted">Brak kampanii.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
