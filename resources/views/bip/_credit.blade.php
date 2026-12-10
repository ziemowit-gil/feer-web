{{--
    Pasek systemu pod treścią BIP (wszystkie witryny): znak SektorCMS i informacja, w jakim systemie prowadzony jest Biuletyn.
    Nad stopką witryny, poza siatką BIP. Kontrast: #374151 na bieli 10,3:1; znak dekoracyjny (aria-hidden w partialu).
--}}
<div class="bip-credit">
    <p>Biuletyn Informacji Publicznej prowadzony w systemie @include('partials.wecms-mark', ['size' => 22])</p>
</div>
@once
    <style>
        .bip-credit { border-top: 1px solid #e5e7eb; background: #fff; }
        .bip-credit p { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: .5rem; max-width: 80rem; margin: 0 auto; padding: 1rem; font-size: .85rem; color: #374151; }
        .bip-credit .wecms-mark { display: inline-flex; align-items: center; gap: .4rem; font-weight: 600; color: #1d1d1a; }
        .bip-credit .wecms-mark svg { flex: none; }
        .bip-credit .wecms-mark-name b { font-weight: 800; }
    </style>
@endonce
