{{--
    Znak SektorCMS do stopek szablonów: kwadrat z zaokrągleniem i litera „S” + napis „SektorCMS”. Grafika dekoracyjna
    (aria-hidden), nazwę czyta napis obok. Kolory: $bg (tło znaku) i $fg (litera), domyślnie żółć na ciemnej zieleni
    szablonu „kreatywni” — kontrast litery #143805 na #fce98b ok. 12:1.
--}}
@php
    $bg = $bg ?? '#fce98b';
    $fg = $fg ?? '#143805';
    $size = (int) ($size ?? 24);
@endphp
<span class="wecms-mark">
    <svg viewBox="0 0 32 32" width="{{ $size }}" height="{{ $size }}" aria-hidden="true" focusable="false"><rect width="32" height="32" rx="8" fill="{{ $bg }}"/><text x="16" y="17" text-anchor="middle" dominant-baseline="central" font-family="Montserrat, Arial, sans-serif" font-size="21" font-weight="800" fill="{{ $fg }}">S</text></svg>
    <span class="wecms-mark-name">Sektor<b>CMS</b></span>
</span>
