@extends('bip::layout')

@section('title', 'Archiwum BIP — '.$siteSettings->site_name)
@section('meta_description', 'Archiwum Biuletynu Informacji Publicznej: informacje nieaktualne, nadal dostępne.')
@section('bip_title', 'Archiwum')
@section('bip_sub', 'Informacje nieaktualne')

@section('bip_body')
    <style>
        .bip-doclist { margin: 0; padding: 0; list-style: none; }
        .bip-doclist li { padding: 1rem 0; border-bottom: 1px solid #e5e7eb; }
        .bip-doclist a { color: var(--color-brand-dark, #1650c8); font-weight: 700; }
        .bip-doclist a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
        .bip-doclist p { margin: .25rem 0 0; color: #374151; font-size: .875rem; }
    </style>
    <h1 class="text-2xl font-extrabold text-ink sm:text-3xl">Archiwum BIP</h1>
    <p class="mt-3 text-muted">W Biuletynie nic nie jest usuwane. Informacje nieaktualne trafiają tutaj i pozostają dostępne.</p>

    @if ($documents->isEmpty())
        <p class="mt-6 text-muted">Archiwum jest puste.</p>
    @else
        <ul class="bip-doclist mt-6">
            @foreach ($documents as $doc)
                <li>
                    <a href="{{ $doc->publicUrl() }}">{{ $doc->title }}</a>
                    <p>{{ $doc->categoryLabel() }} · w archiwum od {{ $doc->archived_at->locale('pl')->isoFormat('D MMMM YYYY') }}@if ($doc->archive_reason) · {{ $doc->archive_reason }}@endif</p>
                </li>
            @endforeach
        </ul>
        @if ($documents->hasPages())<div class="mt-6">{{ $documents->links() }}</div>@endif
    @endif
@endsection
