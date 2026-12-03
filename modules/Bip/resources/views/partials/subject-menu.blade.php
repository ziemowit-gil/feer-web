{{--
    Menu przedmiotowe BIP w menu bocznym: wielopoziomowa lista działów (zagnieżdżone <ul>), bieżący dział z aria-current.
    Dołączane z resources/views/bip/_sidebar.blade.php. Bez tabeli działów (wdrożenie bez migracji) nic nie pokazuje.
--}}
@if (\Modules\Bip\Support\SubjectMenu::available() && ! (($bipSettings->bip_mode ?? 'internal') === 'external'))
    @php
        $smTree = \Modules\Bip\Support\SubjectMenu::tree();
        $smCurrent = (int) request()->attributes->get('bip_category_id', 0);
        if (! $smCurrent && isset($bipDocument) && $bipDocument instanceof \App\Models\BipDocument) {
            $smCurrent = (int) $bipDocument->bip_category_id;
        }
    @endphp
    @if ($smTree->isNotEmpty())
        <style>
            .bm-sub { list-style: none; margin: 0 0 .25rem 1.5rem; padding: 0; border-left: 1px solid #d1d5db; }
            .bm-sub .bm-link { min-height: 2.5rem; font-size: .85rem; font-weight: 500; }
        </style>
        <p class="bm-group-h" id="bm-g-subject">Menu przedmiotowe</p>
        <ul class="bm-list" aria-labelledby="bm-g-subject">
            @foreach ($smTree as $node)
                @include('bip::partials.subject-menu-item', ['node' => $node, 'current' => $smCurrent])
            @endforeach
        </ul>
    @endif
@endif

{{-- Narzędzia modułu BIP: wyszukiwarka, archiwum, kanał RSS zmian — pokazywane, gdy baza ma ich kolumny. --}}
@php
    $bipTools = [];
    if (! (($bipSettings->bip_mode ?? 'internal') === 'external')) {
        if (\Illuminate\Support\Facades\Route::has('bip.search')) {
            $bipTools[] = [bip_route('bip.search'), 'Wyszukiwarka', 'fa-solid fa-magnifying-glass', bip_route_is('bip.search')];
        }
        if (\Modules\Bip\Support\BipSchema::document('archived_at')) {
            $bipTools[] = [bip_route('bip.archive'), 'Archiwum', 'fa-solid fa-box-archive', bip_route_is('bip.archive')];
        }
        if (\Illuminate\Support\Facades\Route::has('bip.feed')) {
            $bipTools[] = [bip_route('bip.feed'), 'Kanał RSS zmian', 'fa-solid fa-rss', false];
        }
    }
@endphp
@if ($bipTools)
    <p class="bm-group-h" id="bm-g-tools">Wyszukiwanie i archiwum</p>
    <ul class="bm-list" aria-labelledby="bm-g-tools">
        @foreach ($bipTools as [$url, $label, $icon, $on])
            <li><a href="{{ $url }}" class="bm-link" @if ($on) aria-current="page" @endif><i class="{{ $icon }}" aria-hidden="true"></i><span class="min-w-0 flex-1">{{ $label }}</span></a></li>
        @endforeach
    </ul>
@endif
