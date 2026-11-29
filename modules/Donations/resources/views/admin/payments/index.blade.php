@extends('admin.layout')
@section('title', 'Wpłaty')
@section('content')
    @include('donations::admin.partials.nav')
    @php $inp = 'w-full rounded border-gray-300 text-sm focus:border-brand-dark focus:ring-brand-dark'; $lbl = 'mb-1 block text-xs font-bold text-ink'; @endphp
    <form method="GET" class="mb-4 grid gap-3 rounded-md bg-white p-4 sm:grid-cols-4 lg:grid-cols-8" role="search" aria-label="Filtry wpłat">
        <div class="lg:col-span-2"><label for="f-q" class="{{ $lbl }}">Szukaj (e-mail, numer)</label><input id="f-q" name="q" value="{{ $filters['q'] ?? '' }}" class="{{ $inp }}"></div>
        <div><label for="f-status" class="{{ $lbl }}">Status</label><select id="f-status" name="status" class="{{ $inp }}"><option value="">wszystkie</option>@foreach (\Modules\Donations\Models\Payment::STATUSES as $k => $v)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label for="f-gateway" class="{{ $lbl }}">Bramka</label><select id="f-gateway" name="gateway" class="{{ $inp }}"><option value="">wszystkie</option>@foreach (array_keys(\Modules\Donations\Gateways\GatewayFactory::MAP) as $g)<option value="{{ $g }}" @selected(($filters['gateway'] ?? '') === $g)>{{ config('donations.gateways.' . $g . '.label') }}</option>@endforeach</select></div>
        <div><label for="f-campaign" class="{{ $lbl }}">Kampania</label><select id="f-campaign" name="campaign" class="{{ $inp }}"><option value="">wszystkie</option>@foreach ($campaigns as $c)<option value="{{ $c->id }}" @selected((int) ($filters['campaign'] ?? 0) === $c->id)>{{ $c->tr('title', 'pl') }}</option>@endforeach</select></div>
        <div><label for="f-freq" class="{{ $lbl }}">Częstotliwość</label><select id="f-freq" name="frequency" class="{{ $inp }}"><option value="">wszystkie</option><option value="one_time" @selected(($filters['frequency'] ?? '') === 'one_time')>jednorazowe</option><option value="monthly" @selected(($filters['frequency'] ?? '') === 'monthly')>cykliczne</option></select></div>
        <div><label for="f-from" class="{{ $lbl }}">Od</label><input id="f-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="{{ $inp }}"></div>
        <div class="flex items-end"><label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" name="test" value="1" class="rounded border-gray-500" @checked($filters['test'] ?? false)> Pokaż wpłaty testowe</label></div>
        <div><label for="f-to" class="{{ $lbl }}">Do</label><input id="f-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="{{ $inp }}"></div>
        <div class="flex flex-wrap items-end gap-2 sm:col-span-4 lg:col-span-8">
            <button class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink" type="submit">Filtruj</button>
            <a href="{{ route('admin.donations_module.payments.index') }}" class="rounded bg-gray-100 px-4 py-2 text-sm font-bold hover:bg-brand-light">Wyczyść</a>
            @if (\Modules\Donations\Services\ModuleAccess::can(auth()->user(), 'payments.export'))
            <span class="ml-auto flex flex-wrap gap-2">
                <a href="{{ route('admin.donations_module.payments.export', ['format' => 'csv'] + request()->query()) }}" class="rounded bg-gray-100 px-4 py-2 text-sm font-bold hover:bg-brand-light"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> Eksport CSV</a>
                @if ($xlsx)<a href="{{ route('admin.donations_module.payments.export', ['format' => 'xlsx'] + request()->query()) }}" class="rounded bg-gray-100 px-4 py-2 text-sm font-bold hover:bg-brand-light"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Eksport XLSX</a>
                @else<span class="rounded bg-gray-100 px-4 py-2 text-sm text-muted">XLSX w planie PRO</span>@endif
            </span>
            @endif
        </div>
    </form>
    <p class="mb-2 text-sm" role="status">Wyników: <strong>{{ $payments->total() }}</strong>, w tym opłacone na kwotę <strong>{{ \Modules\Donations\Services\Money::format($sum) }}</strong>.</p>
    <div class="overflow-x-auto rounded-md bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-xs font-bold uppercase text-muted"><tr><th class="px-3 py-3">Numer / data</th><th class="px-3 py-3">Darczyńca</th><th class="px-3 py-3">Kampania</th><th class="px-3 py-3 text-right">Kwota</th><th class="px-3 py-3">Bramka</th><th class="px-3 py-3">Status</th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr class="border-t border-gray-100">
                    <td class="px-3 py-2"><a href="{{ route('admin.donations_module.payments.show', $p) }}" class="font-mono text-xs font-bold text-brand-dark hover:underline">{{ $p->session_id }}</a><span class="block text-xs text-muted">{{ $p->created_at->format('d.m.Y H:i') }}</span>@if ($p->is_test)<span class="mt-1 inline-block rounded bg-amber-50 px-1.5 text-xs font-bold text-amber-900">TEST</span>@endif</td>
                    <td class="px-3 py-2">{{ trim($p->snapshot('first_name') . ' ' . $p->snapshot('last_name')) ?: '—' }}<span class="block text-xs text-muted">{{ $p->snapshot('email') }}</span></td>
                    <td class="px-3 py-2">{{ $p->campaign?->tr('title', 'pl') ?? '—' }}</td>
                    <td class="px-3 py-2 text-right whitespace-nowrap">{{ \Modules\Donations\Services\Money::format($p->amount, $p->currency) }}<span class="block text-xs text-muted">{{ $p->frequency === 'monthly' ? ($p->kind === 'renewal' ? 'odnowienie' : 'cykliczna') : 'jednorazowa' }}</span></td>
                    <td class="px-3 py-2">{{ config('donations.gateways.' . $p->gateway . '.label', $p->gateway) }}<span class="block text-xs text-muted">{{ $p->method }}</span></td>
                    <td class="px-3 py-2">@include('donations::admin.partials.status', ['status' => $p->status, 'label' => \Modules\Donations\Models\Payment::STATUSES[$p->status] ?? $p->status])</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-muted">Brak wpłat dla wybranych filtrów.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
