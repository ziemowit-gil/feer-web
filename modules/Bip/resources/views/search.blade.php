@extends('bip::layout')

@section('title', ($q !== '' ? 'Szukaj: '.$q.' — ' : 'Wyszukiwarka — ').'BIP — '.$siteSettings->site_name)
@section('meta_description', 'Wyszukiwarka Biuletynu Informacji Publicznej: treść dokumentów i załączników PDF, DOCX.')
@section('bip_title', 'Wyszukiwarka')
@section('bip_sub', 'Treść dokumentów i załączników')

@section('bip_body')
    <style>
        .bip-sf { display: grid; gap: 1rem; padding: 1.25rem; border-radius: .5rem; background: #f9fafb; }
        @media (min-width: 768px) { .bip-sf { grid-template-columns: 2fr 1fr 1fr; } .bip-sf .wide { grid-column: 1 / -1; } }
        .bip-sf label { display: block; margin-bottom: .25rem; font-size: .875rem; font-weight: 700; color: #1d1d1a; }
        .bip-sf input[type=search], .bip-sf input[type=date], .bip-sf select { width: 100%; min-height: 2.75rem; padding: .4rem .6rem; border: 1px solid #6b7280; border-radius: .375rem; background: #fff; color: #1d1d1a; font: inherit; }
        .bip-sf :focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
        .bip-sf button { min-height: 2.75rem; padding: 0 1.25rem; border: 0; border-radius: .375rem; background: #1d1d1a; color: #fff; font-weight: 700; cursor: pointer; }
        .bip-results { margin: 1.5rem 0 0; padding: 0; list-style: none; }
        .bip-results li { padding: 1rem 0; border-bottom: 1px solid #e5e7eb; }
        .bip-results a { color: var(--color-brand-dark, #1650c8); font-weight: 700; font-size: 1.05rem; }
        .bip-results a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
        .bip-results p { margin: .3rem 0 0; color: #374151; font-size: .9rem; }
        .bip-results mark { background: #fde68a; color: #1d1d1a; padding: 0 .1em; }
    </style>

    <h1 class="text-2xl font-extrabold text-ink sm:text-3xl">Wyszukiwarka BIP</h1>

    <form method="GET" action="{{ bip_route('bip.search') }}" role="search" aria-label="Wyszukiwarka BIP" class="bip-sf mt-4">
        <div>
            <label for="bs-q">Szukane słowa</label>
            <input type="search" id="bs-q" name="q" value="{{ $q }}" maxlength="200" aria-describedby="bs-q-hint">
            <p id="bs-q-hint" class="mt-1 text-xs text-muted">Szukamy w tytułach, treści i załącznikach PDF, DOCX, ODT.</p>
        </div>
        <div>
            <label for="bs-od">Udostępnione od</label>
            <input type="date" id="bs-od" name="od" value="{{ $filters['od'] ?? '' }}">
        </div>
        <div>
            <label for="bs-do">Udostępnione do</label>
            <input type="date" id="bs-do" name="do" value="{{ $filters['do'] ?? '' }}">
        </div>
        @if ($categoryOptions)
            <div>
                <label for="bs-dzial">Dział</label>
                <select id="bs-dzial" name="dzial">
                    <option value="">Wszystkie działy</option>
                    @foreach ($categoryOptions as $id => $label)
                        <option value="{{ $id }}" @selected((int) ($filters['dzial'] ?? 0) === $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if (\Modules\Bip\Support\BipSchema::document('archived_at'))
            <div style="align-self:end">
                <label style="display:flex;align-items:center;gap:.5rem;min-height:2.75rem;font-weight:600">
                    <input type="checkbox" name="archiwum" value="1" @checked($filters['archiwum'] ?? false) style="width:1.25rem;height:1.25rem">
                    Także w archiwum
                </label>
            </div>
        @endif
        <div class="wide"><button type="submit">Szukaj</button></div>
    </form>

    @if ($results !== null)
        <h2 class="mt-8 text-lg font-bold text-ink" id="bs-results-h" tabindex="-1">
            {{ $results->total() === 0 ? 'Brak wyników' : 'Wyniki: '.$results->total() }}@if ($q !== '') dla „{{ $q }}”@endif
        </h2>
        @if ($results->total() === 0)
            <p class="mt-2 text-muted">Spróbuj innych słów albo usuń filtry.</p>
        @else
            <ul class="bip-results" aria-labelledby="bs-results-h">
                @foreach ($results as $doc)
                    @php [$where, $snippet] = \Modules\Bip\Http\Controllers\BipSearchController::snippet($doc, $words); @endphp
                    <li>
                        <a href="{{ $doc->publicUrl() }}">{{ $doc->title }}</a>
                        <p>{{ $doc->categoryLabel() }} · udostępniono {{ ($doc->published_at ?? $doc->created_at)->locale('pl')->isoFormat('D MMMM YYYY') }}@if (\Modules\Bip\Support\BipSchema::document('archived_at') && $doc->isArchived()) · <strong>archiwalne</strong>@endif</p>
                        @if ($snippet !== '')
                            <p>@if ($where)<span class="font-semibold">Znaleziono w: {{ $where }}.</span> @endif{!! $snippet !!}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($results->hasPages())<div class="mt-6">{{ $results->links() }}</div>@endif
        @endif
    @endif
@endsection
