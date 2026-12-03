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
