@extends('admin.layout')
@section('title', 'Kampanie darowizn')
@section('content')
    @include('donations::admin.partials.nav')
    @include('donations::admin.partials.license-banner')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Każda kampania ma własną stronę <code>/wesprzyj/adres</code> z formularzem wpłat.</p>
        @if ($canManage)
            <a href="{{ route('admin.donations_module.campaigns.create') }}" class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink"><i class="fa-solid fa-plus" aria-hidden="true"></i> Nowa kampania</a>
        @endif
    </div>
    <div class="overflow-x-auto rounded-md bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-xs font-bold uppercase text-muted"><tr><th class="px-3 py-3">Kampania</th><th class="px-3 py-3">Rodzaj</th><th class="px-3 py-3">Status</th><th class="px-3 py-3 text-right">Zebrano</th><th class="px-3 py-3 text-right">Wpłaty</th><th class="px-3 py-3">Strona</th></tr></thead>
            <tbody>
            @forelse ($campaigns as $c)
                <tr class="border-t border-gray-100">
                    <td class="px-3 py-2"><a href="{{ route('admin.donations_module.campaigns.edit', $c) }}" class="font-bold text-brand-dark hover:underline">{{ $c->tr('title', 'pl') }}</a>
                        <span class="block text-xs text-muted">{{ \Modules\Donations\Models\Campaign::PAYMENT_MODES[$c->payment_mode] }}</span></td>
                    <td class="px-3 py-2">{{ \Modules\Donations\Models\Campaign::TYPES[$c->type] }}</td>
                    <td class="px-3 py-2">@include('donations::admin.partials.status', ['status' => $c->status, 'label' => \Modules\Donations\Models\Campaign::STATUSES[$c->status]])</td>
                    <td class="px-3 py-2 text-right whitespace-nowrap">{{ \Modules\Donations\Services\Money::format($c->raised_amount, $c->currency) }}
                        @if ($c->isGoal())<span class="block text-xs text-muted">{{ $c->progressPercent() }}% celu</span>@endif</td>
                    <td class="px-3 py-2 text-right">{{ $c->completed_count }}</td>
                    <td class="px-3 py-2"><a href="{{ route('donations.show', $c) }}{{ $c->status === 'draft' ? '?podglad=1' : '' }}" target="_blank" rel="noopener" class="text-brand-dark underline">{{ $c->status === 'draft' ? 'Podgląd' : 'Otwórz' }}<span class="sr-only"> stronę kampanii {{ $c->tr('title', 'pl') }} (nowe okno)</span></a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-muted">Nie ma jeszcze kampanii.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $campaigns->links() }}</div>
@endsection
