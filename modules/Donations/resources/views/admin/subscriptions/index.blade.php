@extends('admin.layout')
@section('title', 'Wpłaty cykliczne')
@section('content')
    @include('donations::admin.partials.nav')
    <nav aria-label="Filtr statusu" class="mb-4 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.donations_module.subscriptions.index') }}" @class(['rounded px-3 py-1.5 font-bold', 'bg-brand-dark text-white' => ! $status, 'bg-white hover:bg-brand-light' => $status]) @if (! $status) aria-current="page" @endif>Wszystkie</a>
        @foreach (\Modules\Donations\Models\Subscription::STATUSES as $k => $v)
            <a href="{{ route('admin.donations_module.subscriptions.index', ['status' => $k]) }}" @class(['rounded px-3 py-1.5 font-bold', 'bg-brand-dark text-white' => $status === $k, 'bg-white hover:bg-brand-light' => $status !== $k]) @if ($status === $k) aria-current="page" @endif>{{ $v }}</a>
        @endforeach
    </nav>
    <div class="overflow-x-auto rounded-md bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-xs font-bold uppercase text-muted"><tr><th class="px-3 py-3">Darczyńca</th><th class="px-3 py-3">Kampania</th><th class="px-3 py-3 text-right">Kwota</th><th class="px-3 py-3">Karta</th><th class="px-3 py-3">Następne</th><th class="px-3 py-3">Status</th><th class="px-3 py-3"><span class="sr-only">Akcje</span></th></tr></thead>
            <tbody>
            @forelse ($subscriptions as $s)
                <tr class="border-t border-gray-100">
                    <td class="px-3 py-2">{{ $s->donor?->fullName() ?: '—' }}<span class="block text-xs text-muted">{{ $s->donor?->email }}</span></td>
                    <td class="px-3 py-2">{{ $s->campaign?->tr('title', 'pl') ?? '—' }}</td>
                    <td class="px-3 py-2 text-right whitespace-nowrap">{{ \Modules\Donations\Services\Money::format($s->amount, $s->currency) }}/mies.</td>
                    <td class="px-3 py-2">{{ $s->card_last4 ? trim($s->card_brand . ' •••• ' . $s->card_last4) : '—' }}<span class="block text-xs text-muted">{{ $s->card_expires_at ? 'ważna do ' . $s->card_expires_at->format('m/Y') : '' }}</span></td>
                    <td class="px-3 py-2">{{ $s->next_charge_at?->format('d.m.Y') ?? '—' }}@if ($s->failed_attempts)<span class="block text-xs text-red-800">nieudane próby: {{ $s->failed_attempts }}</span>@endif</td>
                    <td class="px-3 py-2">@include('donations::admin.partials.status', ['status' => $s->status, 'label' => \Modules\Donations\Models\Subscription::STATUSES[$s->status]])</td>
                    <td class="px-3 py-2 text-right">@if ($s->isCancellable())
                        <form method="POST" action="{{ route('admin.donations_module.subscriptions.cancel', $s) }}" onsubmit="return confirm('Anulować wpłatę cykliczną? Darczyńca dostanie e-mail.')">@csrf<button class="font-bold text-red-800 underline" type="submit">Anuluj<span class="sr-only"> wpłatę {{ $s->donor?->email }}</span></button></form>
                    @endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-muted">Brak wpłat cyklicznych.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $subscriptions->links() }}</div>
    <p class="mt-4 text-xs text-muted">Obciążenia wykonuje harmonogram co godzinę (<code>donations:charge-recurring</code>). Po nieudanym obciążeniu ponawiamy po 1, 3 i 7 dniach, potem wpłata zostaje wstrzymana, a darczyńca dostaje e-mail z linkiem do zmiany karty.</p>
@endsection
