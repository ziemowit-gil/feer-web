@extends('bip::layout')

@section('title', $category->name.' — BIP — '.$siteSettings->site_name)
@section('meta_description', 'Biuletyn Informacji Publicznej, dział: '.$category->name.'.')
@section('bip_title', $category->name)
@section('bip_sub', 'Menu przedmiotowe')

@section('bip_body')
    <style>
        .bip-crumbs ol { display: flex; flex-wrap: wrap; gap: .25rem .5rem; margin: 0 0 1rem; padding: 0; list-style: none; font-size: .875rem; color: #374151; }
        .bip-crumbs li + li::before { content: "/"; margin-right: .5rem; color: #6b7280; }
        .bip-crumbs a, .bip-doclist a, .bip-subcats a { color: var(--color-brand-dark, #1650c8); font-weight: 700; }
        .bip-crumbs a:focus-visible, .bip-doclist a:focus-visible, .bip-subcats a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
        .bip-subcats, .bip-doclist { margin: 0; padding: 0; list-style: none; }
        .bip-subcats li { padding: .6rem 0; border-bottom: 1px solid #e5e7eb; }
        .bip-doclist li { padding: 1rem 0; border-bottom: 1px solid #e5e7eb; }
        .bip-doclist p { margin: .25rem 0 0; color: #374151; font-size: .9rem; }
        .bip-muted { color: #374151; font-size: .8rem; }
    </style>

    <nav class="bip-crumbs" aria-label="Położenie w menu przedmiotowym">
        <ol>
            <li><a href="{{ bip_route('bip') }}">BIP</a></li>
            @foreach ($category->ancestry() as $node)
                <li>@if ($loop->last)<span aria-current="page">{{ $node->name }}</span>@else<a href="{{ $node->url() }}">{{ $node->name }}</a>@endif</li>
            @endforeach
        </ol>
    </nav>

    <h1 class="text-2xl font-extrabold text-ink sm:text-3xl">{{ $category->name }}</h1>
    @if ($category->description)
        <p class="mt-3 text-muted">{{ $category->description }}</p>
    @endif

    @if ($category->children->isNotEmpty())
        <h2 class="mt-8 mb-2 text-lg font-bold text-ink">Poddziały</h2>
        <ul class="bip-subcats">
            @foreach ($category->children as $child)
                <li><a href="{{ $child->url() }}">{{ $child->name }}</a> <span class="bip-muted">({{ $counts[$child->id] ?? 0 }})</span></li>
            @endforeach
        </ul>
    @endif

    <h2 class="mt-8 mb-2 text-lg font-bold text-ink">Informacje w dziale</h2>
    @if ($documents->isEmpty())
        <p class="text-muted">W tym dziale nie ma jeszcze opublikowanych informacji.</p>
    @else
        <ul class="bip-doclist">
            @foreach ($documents as $doc)
                <li>
                    <a href="{{ $doc->publicUrl() }}">{{ $doc->title }}</a>
                    @if ($doc->summary)<p>{{ $doc->summary }}</p>@endif
                    <p class="bip-muted">Udostępniono {{ ($doc->published_at ?? $doc->created_at)->locale('pl')->isoFormat('D MMMM YYYY') }}@if ($doc->bip_category_id !== $category->id) · {{ $doc->bipCategory?->name }}@endif</p>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
