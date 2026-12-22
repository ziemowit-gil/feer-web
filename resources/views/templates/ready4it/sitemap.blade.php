{{-- Mapa strony w szablonie „ready4it”: buduje się z opublikowanych treści (SitemapController::page), wiersze „dział — linki”. --}}
@extends('layouts.site')

@section('title', 'Mapa strony — ' . $siteSettings->site_name)
@section('meta_description', 'Mapa strony ' . $siteSettings->site_name . ': wszystkie działy i podstrony w jednym miejscu.')

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [['label' => 'Mapa strony', 'url' => null]]])
@endsection

@php
    $r4Pages = $tree->map(fn ($n) => ['url' => $n['page']->navUrl(), 'label' => $n['page']->navLabel(), 'children' => $n['children']]);
    $r4Groups = collect([
        ['Działy', collect($sections)->map(fn ($s) => ['url' => $s[1], 'label' => $s[0] === 'Działania' ? 'Projekty' : $s[0]])],
        ['Strony', $r4Pages],
        ['Projekty', $projects->map(fn ($p) => ['url' => route('projects.show', $p), 'label' => $p->title])],
        ['Nadchodzące wydarzenia', $events->map(fn ($e) => ['url' => site_route('events.show', $e), 'label' => $e->title, 'note' => $e->starts_at->locale('pl')->isoFormat('D MMMM YYYY')])],
        ['Aktualności', $news->map(fn ($n) => ['url' => route('news.show', $n), 'label' => $n->title, 'note' => $n->published_at?->locale('pl')->isoFormat('D MMMM YYYY')])],
        ['Osoby', $people->map(fn ($p) => ['url' => $p->publicUrl(), 'label' => $p->title])],
    ])->filter(fn ($g) => $g[1]->isNotEmpty());
@endphp

@section('content')
<div class="r4-wrap r4-page r4-scope r4-map" data-sitemap>
    <h1>Mapa strony</h1>
    <div class="r4-map-search" data-sm-filter hidden>
        <label for="sm-q">Szukaj na mapie</label>
        <input id="sm-q" class="r4-field" type="search" autocomplete="off" placeholder="np. meetup, kontakt">
        <p data-sm-status aria-live="polite"></p>
    </div>
    <div class="r4-rows">
        @foreach ($r4Groups as [$r4Title, $r4Items])
            <section class="r4-row" data-sm-group>
                <h2>{{ $r4Title }}</h2>
                <ul class="r4-map-list" role="list">
                    @foreach ($r4Items as $r4Item)
                        <li data-sm-item>
                            <a href="{{ $r4Item['url'] }}">{{ $r4Item['label'] }}</a>
                            @if (! empty($r4Item['note']))<span>{{ $r4Item['note'] }}</span>@endif
                            @if (! empty($r4Item['children']) && $r4Item['children']->isNotEmpty())
                                @include('partials.sitemap-tree', ['nodes' => $r4Item['children']])
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
    <p class="hidden text-lg" data-sm-empty>Nic nie pasuje do wpisanego tekstu. Spróbuj innego słowa albo <a class="font-bold underline underline-offset-4" href="{{ route('search') }}">użyj wyszukiwarki serwisu</a>.</p>
</div>
@include('partials.sitemap-filter-script')
@endsection
