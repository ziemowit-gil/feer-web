@php
    $dnUser = auth()->user();
    $tabs = array_filter([
        ['Pulpit', 'admin.donations_module.dashboard', 'admin.donations_module.dashboard', 'fa-gauge', 'dashboard.view'],
        ['Kampanie', 'admin.donations_module.campaigns.index', 'admin.donations_module.campaigns.*', 'fa-hand-holding-heart', 'campaigns.view'],
        ['Wpłaty', 'admin.donations_module.payments.index', 'admin.donations_module.payments.*', 'fa-receipt', 'payments.view'],
        ['Wpłaty cykliczne', 'admin.donations_module.subscriptions.index', 'admin.donations_module.subscriptions.*', 'fa-rotate', 'subscriptions.manage'],
        ['Bramki płatności', 'admin.donations_module.gateways.index', 'admin.donations_module.gateways.*', 'fa-credit-card', 'gateways.manage'],
        ['Rachunki bankowe', 'admin.donations_module.rachunki.index', 'admin.donations_module.rachunki.*', 'fa-building-columns', 'bank.manage'],
        ['Teksty', 'admin.donations_module.texts.edit', 'admin.donations_module.texts.*', 'fa-language', 'texts.manage'],
        ['E-maile', 'admin.donations_module.mails.edit', 'admin.donations_module.mails.*', 'fa-envelope', 'texts.manage'],
        ['Ustawienia i licencja', 'admin.donations_module.settings.edit', 'admin.donations_module.settings.*', 'fa-gear', 'settings.manage'],
    ], fn ($t) => \Modules\Donations\Services\ModuleAccess::can($dnUser, $t[4]));
    $dnRole = \Modules\Donations\Services\ModuleAccess::role($dnUser);
@endphp
<nav aria-label="Moduł darowizn" class="mb-5 overflow-x-auto">
    <ul class="flex flex-wrap gap-1 text-sm">
        @foreach ($tabs as [$label, $route, $pattern, $icon])
            @php $active = request()->routeIs($pattern); @endphp
            <li><a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                class="inline-flex items-center gap-2 rounded-md px-3 py-2 font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark {{ $active ? 'bg-brand-dark text-white' : 'bg-white text-ink hover:bg-brand-light' }}">
                <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>{{ $label }}</a></li>
        @endforeach
    </ul>
    @if ($dnRole !== 'admin')<p class="mt-2 text-xs text-muted">Twoja rola w module: <strong>{{ \Modules\Donations\Services\ModuleAccess::roleLabel($dnRole) }}</strong>.</p>@endif
</nav>
@include('donations::admin.partials.flash')
