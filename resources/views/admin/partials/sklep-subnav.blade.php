{{-- Podnawigacja sklepu w panelu (jak w Wiem FEER), dołączana z admin.layout na trasach sklepu. --}}
@php
    $shopSubnav = [
        ['label' => 'Pulpit', 'url' => route('admin.sklep.dashboard'), 'current' => request()->routeIs('admin.sklep.dashboard')],
        ['label' => 'Zamówienia', 'url' => route('admin.sklep.orders.index'), 'current' => request()->routeIs('admin.sklep.orders.*')],
        ['label' => 'Materiały płatne', 'url' => route('admin.materialy-edukacyjne.index', ['dostep' => 'paid']), 'current' => request()->routeIs('admin.materialy-edukacyjne.index') && request('dostep') === 'paid'],
        ['label' => 'Bezpłatne', 'url' => route('admin.materialy-edukacyjne.index', ['dostep' => 'free']), 'current' => request()->routeIs('admin.materialy-edukacyjne.index') && request('dostep') === 'free'],
        ['label' => 'Kody rabatowe', 'url' => route('admin.sklep.kody-rabatowe.index'), 'current' => request()->routeIs('admin.sklep.kody-rabatowe.*')],
    ];
@endphp
<nav aria-label="Sklep" class="mb-5 rounded-md bg-gray-50 px-4 py-2" data-shop-subnav>
    <ul role="list" class="flex flex-wrap items-center gap-x-1 gap-y-1 text-sm">
        @foreach ($shopSubnav as $i => $entry)
            <li class="flex items-center gap-1">
                @if ($i > 0)<span class="text-muted" aria-hidden="true">·</span>@endif
                <a href="{{ $entry['url'] }}" @if ($entry['current']) aria-current="page" @endif
                    class="rounded px-2 py-1 text-ink hover:text-brand-dark hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark {{ $entry['current'] ? 'font-extrabold underline' : 'font-medium' }}">{{ $entry['label'] }}</a>
            </li>
        @endforeach
    </ul>
</nav>
