{{-- Znak tekstowy w stylu znacznika kodu: <Ready4IT/>. Człon od pierwszej cyfry jest pomarańczowy. --}}
@php
    $r4Name = trim(preg_replace('/^(Fundacja|Stowarzyszenie)\s+/iu', '', (string) $siteSettings->site_name));
    preg_match('/^(\D*)(.*)$/u', $r4Name, $r4Parts);
@endphp
<span class="r4-wordmark" aria-hidden="true">&lt;{{ $r4Parts[1] ?? $r4Name }}<b>{{ $r4Parts[2] ?? '' }}</b>/&gt;</span>
