{{--
    Jeden przycisk „Edytuj stronę” na stronę (strona po płatności, samoobsługa, strona główna z paskiem).
    Pływa w prawym dolnym rogu i otwiera krótką listę odnośników; widzą go tylko osoby z rolą w module.
    Na stronie zbiórki jest zamiast niego edytor na żywo (_live), który używa tego samego wyglądu.
    Parametry: $links (list<label,url>), $label, opcjonalnie $panel (dodatkowy HTML w menu, np. ustawienia paska)
    i $buttonLabel (napis przycisku, domyślnie „Edytuj stronę”).
--}}
@php
    $dnEditShown = \Modules\Donations\Support\FrontEdit::claimButton();
@endphp
@if ($dnEditShown && (! empty($links) || ! empty($panel)))
    <details class="dn-editfab" @if (session('dn_bar_status')) open @endif>
        <summary><span aria-hidden="true">✎</span> {{ $buttonLabel ?? 'Edytuj stronę' }}</summary>
        <div class="dn-editfab__menu" role="group" aria-label="Edycja: {{ $label }}">
            @if (! empty($links))
                <ul>@foreach ($links as $l)<li><a href="{{ $l['url'] }}">{{ $l['label'] }}</a></li>@endforeach</ul>
            @endif
            @if (! empty($panel)){!! $panel !!}@endif
        </div>
    </details>
    <style>
        .dn-editfab { position: fixed; right: max(1rem, env(safe-area-inset-right, 0px)); bottom: max(1rem, env(safe-area-inset-bottom, 0px)); z-index: 60; font: 15px/1.4 system-ui, sans-serif; color: #1D1D1A; max-width: calc(100vw - 2rem); }
        .dn-editfab > summary { list-style: none; cursor: pointer; display: inline-flex; align-items: center; gap: .5rem; padding: .75rem 1.15rem; border-radius: 999px; background: #1D1D1A; color: #fff; font-weight: 700; box-shadow: 0 4px 14px rgba(0,0,0,.25); float: right; }
        .dn-editfab > summary::-webkit-details-marker { display: none; }
        .dn-editfab > summary:hover { background: #33332F; }
        .dn-editfab > summary:focus-visible, .dn-editfab a:focus-visible, .dn-editfab button:focus-visible, .dn-editfab select:focus-visible, .dn-editfab input:focus-visible { outline: 3px solid #FFD54A; outline-offset: 2px; }
        .dn-editfab__menu { clear: both; position: absolute; right: 0; bottom: calc(100% + .5rem); width: min(22rem, calc(100vw - 2rem)); max-height: 70vh; overflow: auto; padding: .75rem; border-radius: .75rem; background: #fff; box-shadow: 0 8px 28px rgba(0,0,0,.25); }
        .dn-editfab__menu ul { list-style: none; margin: 0; padding: 0; }
        .dn-editfab__menu li a { display: block; padding: .5rem .6rem; border-radius: .375rem; color: #1D1D1A; font-weight: 600; text-decoration: none; }
        .dn-editfab__menu li a:hover { background: #F3F4F6; text-decoration: underline; }
        @media (forced-colors: active) { .dn-editfab > summary, .dn-editfab__menu { border: 2px solid CanvasText; } }
        @media print { .dn-editfab { display: none; } }
    </style>
@endif
