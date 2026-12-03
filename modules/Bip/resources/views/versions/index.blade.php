@extends('bip::layout')

@section('title', 'Rejestr wersji: '.$bipDocument->title.' — BIP — '.$siteSettings->site_name)
@section('meta_description', 'Wszystkie wersje informacji „'.$bipDocument->title.'” z datą, redaktorem i powodem zmiany.')
@section('bip_title', 'Rejestr wersji')
@section('bip_sub', $bipDocument->title)

@section('bip_body')
    <style>
        .bip-tbl { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .bip-tbl th, .bip-tbl td { padding: .65rem .75rem; text-align: left; vertical-align: top; border-bottom: 1px solid #e5e7eb; }
        .bip-tbl thead th { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #374151; background: #f9fafb; }
        .bip-tbl a { color: var(--color-brand-dark, #1650c8); font-weight: 700; text-decoration: underline; }
        .bip-tbl a:focus-visible, .bip-back:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
        .bip-back { color: var(--color-brand-dark, #1650c8); font-weight: 700; }
    </style>
    <h1 class="text-2xl font-extrabold text-ink sm:text-3xl">Rejestr wersji: {{ $bipDocument->title }}</h1>
    <p class="mt-3 text-muted">Każda zmiana treści tworzy nową wersję. Starsze wersje nie są usuwane.</p>
    <p class="mt-2"><a class="bip-back" href="{{ $bipDocument->publicUrl() }}">← Aktualna wersja dokumentu</a></p>

    <div class="mt-6 overflow-x-auto">
        <table class="bip-tbl">
            <caption class="sr-only">Wersje dokumentu {{ $bipDocument->title }}, od najnowszej</caption>
            <thead>
                <tr>
                    <th scope="col">Wersja</th>
                    <th scope="col">Data i godzina</th>
                    <th scope="col">Redaktor</th>
                    <th scope="col">Powód zmiany</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($revisions as $rev)
                    @php $no = $revisions->count() - $loop->index; @endphp
                    <tr>
                        <th scope="row"><a href="{{ bip_route('bip.version', [$bipDocument->slug, $rev->id]) }}">Wersja {{ $no }}</a>@if ($loop->first) <span class="text-muted">(aktualna)</span>@endif</th>
                        <td><time datetime="{{ $rev->created_at->toIso8601String() }}">{{ $rev->created_at->locale('pl')->isoFormat('D MMMM YYYY, HH:mm') }}</time></td>
                        <td>{{ $rev->user?->name ?? '—' }}</td>
                        <td>{{ $rev->reason ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
