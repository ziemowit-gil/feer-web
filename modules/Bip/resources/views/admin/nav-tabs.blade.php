{{-- Zakładki modułu BIP w panelu (obok „Menu BIP” i „Dokumenty BIP”). --}}
@php
    $bipTabs = array_filter([
        ['admin.pozycje-menu.index', '__none__', 'fa-bars', 'Menu BIP', auth()->user()?->isAdmin(), ['location' => 'bip']],
        ['admin.bip-dokumenty.index', 'admin.bip-dokumenty.*', 'fa-landmark', 'Dokumenty BIP', true],
        ['admin.bip-akceptacja.index', 'admin.bip-akceptacja.*', 'fa-circle-check', 'Do zatwierdzenia'.(($bipPending = \Modules\Bip\Support\BipSchema::document('pending_approval') ? \Modules\Bip\Support\BipRoles::scope(\App\Models\BipDocument::forCurrentSite()->where('pending_approval', true), auth()->user())->count() : 0) ? ' ('.$bipPending.')' : ''), \Modules\Bip\Support\BipSchema::document('pending_approval') && \Modules\Bip\Support\BipRoles::canApprove(auth()->user())],
        ['admin.bip-redaktorzy.index', 'admin.bip-redaktorzy.*', 'fa-user-shield', 'Redaktorzy BIP', \Modules\Bip\Support\BipSchema::hasTable('bip_editor_categories') && \Modules\Bip\Support\SubjectMenu::available() && \Modules\Bip\Support\BipRoles::canManageEditors(auth()->user())],
        ['admin.bip-dziennik.index', 'admin.bip-dziennik.*', 'fa-list-check', 'Dziennik zdarzeń', auth()->user()?->isAdmin()],
        ['admin.bip-eksport.index', 'admin.bip-eksport.*', 'fa-file-zipper', 'Eksport', \Modules\Bip\Support\BipRoles::canApprove(auth()->user())],
        ['admin.bip-dzialy.index', 'admin.bip-dzialy.*', 'fa-sitemap', 'Działy BIP', \Modules\Bip\Support\SubjectMenu::available() && \Modules\Bip\Support\BipRoles::canManageMenu(auth()->user())],
    ], fn ($t) => $t[4] && \Illuminate\Support\Facades\Route::has($t[0]));
@endphp
<nav aria-label="Sekcje BIP" class="mb-4 flex flex-wrap gap-1">
    @foreach ($bipTabs as $t)
        @php [$route, $pattern, $icon, $label] = $t; $on = request()->routeIs($pattern); @endphp
        <a href="{{ route($route, $t[5] ?? []) }}" @if ($on) aria-current="page" @endif
            class="inline-flex items-center gap-2 rounded px-3 py-2 text-sm font-bold {{ $on ? 'bg-ink text-white' : 'bg-white text-ink hover:bg-gray-100' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
            <i class="fa-solid {{ $icon }} text-xs" aria-hidden="true"></i>{{ $label }}
        </a>
    @endforeach
</nav>
