{{-- Odnośniki „Edytuj” (Support\FrontEdit) — tylko dla osób z rolą w module. Parametry: $links, $label --}}
@if (! empty($links))
    <div class="dn-edit" role="group" aria-label="Edycja: {{ $label }}">
        <span class="dn-edit__label" aria-hidden="true">✎</span>
        @foreach ($links as $l)<a href="{{ $l['url'] }}">{{ $l['label'] }}</a>@endforeach
    </div>
    @once
    <style>
        .dn-edit { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem .75rem; margin: 0 0 .5rem; padding: .35rem .6rem; border: 2px dashed #7A4100; border-radius: .375rem; background: #FFF4E5; font: 600 13px/1.4 system-ui, sans-serif; color: #1D1D1A; }
        .dn-edit a { color: #7A4100; text-decoration: underline; }
        .dn-edit a:focus-visible { outline: 3px solid #1D1D1A; outline-offset: 2px; }
        .dn-edit__label { font-size: 15px; }
        .dn-edit--page { position: sticky; top: 0; z-index: 30; margin: 0 0 1rem; border-style: solid; }
    </style>
    @endonce
@endif
