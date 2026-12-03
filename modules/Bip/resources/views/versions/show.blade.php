@extends('bip::layout')

@php $data = (array) $revision->data; @endphp

@section('title', 'Wersja '.$number.': '.$bipDocument->title.' — BIP — '.$siteSettings->site_name)
@section('meta_description', 'Wersja '.$number.' informacji „'.$bipDocument->title.'”.')
@section('bip_title', 'Wersja '.$number)
@section('bip_sub', $bipDocument->title)

@section('bip_body')
    <style>
        .bip-ver-note { padding: 1rem 1.25rem; border-left: 4px solid #b45309; background: #fffbeb; color: #1d1d1a; border-radius: 0 .375rem .375rem 0; }
        .bip-ver-note a { color: #1d1d1a; font-weight: 700; text-decoration: underline; }
        .bip-ver-note a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
    </style>
    <article aria-labelledby="ver-title">
        <div class="bip-ver-note" role="note">
            @if ($isCurrent)
                <p>To jest aktualna wersja informacji (wersja {{ $number }}).</p>
            @else
                <p><strong>Wersja archiwalna {{ $number }}</strong> z {{ $revision->created_at->locale('pl')->isoFormat('D MMMM YYYY, [godz.] HH:mm') }}. Ta treść nie jest aktualna.</p>
            @endif
            <p class="mt-1">Redaktor: {{ $revision->user?->name ?? '—' }}. Powód zmiany: {{ $revision->reason ?: '—' }}.</p>
            <p class="mt-1"><a href="{{ bip_route('bip.versions', $bipDocument->slug) }}">Wszystkie wersje</a> · <a href="{{ $bipDocument->publicUrl() }}">Aktualna wersja dokumentu</a></p>
        </div>

        <h1 id="ver-title" class="mt-6 text-2xl font-extrabold text-ink sm:text-3xl">{{ $data['title'] ?? $bipDocument->title }}</h1>
        @if (! empty($data['summary']))
            <p class="mt-4 text-lg text-muted">{{ $data['summary'] }}</p>
        @endif
        @if (! empty($data['author_name']))
            <p class="mt-2 text-sm text-muted">Informację wytworzył(a): {{ $data['author_name'] }}</p>
        @endif
        <div class="prose mt-6 max-w-none text-ink">{!! $data['content'] ?? '' !!}</div>
    </article>
@endsection
