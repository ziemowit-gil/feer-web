{{--
    Aktualność w szablonie „pietrus”: kremowy pas z datą i tytułem, zdjęcie w zaokrąglonej ramce, treść w czytelnej
    kolumnie, obok „Najnowsze aktualności” i ramka „Chcesz pomóc?”. Wersja ETR, PJM i załączniki jak w zwykłym widoku.
--}}
@extends('layouts.site')

@section('title', ($news->meta_title ?: $news->title) . ' — ' . $siteSettings->site_name)
@section('meta_description', $news->meta_description ?: $news->excerpt)
@if ($news->image_url)
    @section('og_image', $news->image_url)
@endif

@php
    $latest = \App\Models\News::published()->forCurrentSite()->whereKeyNot($news->getKey())
        ->orderByDesc('published_at')->limit(5)->get(['id', 'title', 'slug', 'published_at']);
    $ptSupportUrl = (class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null)
        ?? ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show') ? route('support.show') : null);
    $img = $news->image_url;
@endphp

@section('content')
    @include('templates.pietrus.partials.styles')
    <div class="pt-scope">
        @if ($preview ?? false)
            <div class="pt-wrap" role="status" style="padding-block:.75rem"><strong>Podgląd szkicu:</strong> ta aktualność nie jest jeszcze widoczna dla odwiedzających.</div>
        @endif
        <header class="pt-page-head">
            <div class="pt-wrap">
                <nav aria-label="Jesteś tutaj" class="pt-crumbs">
                    <ol>
                        <li><a href="{{ site_home_url() }}">Strona główna</a></li>
                        <li><a href="{{ site_route('news.index') }}">Aktualności</a></li>
                        <li aria-current="page">{{ \Illuminate\Support\Str::limit($news->title, 60) }}</li>
                    </ol>
                </nav>
                @if ($news->published_at)
                    <span class="pt-eyebrow"><time datetime="{{ $news->published_at->toDateString() }}">{{ $news->published_at->translatedFormat('j F Y') }}</time></span>
                @endif
                <h1 class="pt-page-title">{{ $news->title }}</h1>
            </div>
        </header>

        <div class="pt-wrap pt-page-grid has-nav pt-news-grid">
            <article class="pt-page-main" x-data="{ etr: false }">
                @include('partials.etr-toggle', ['etr' => $news->etr, 'title' => $news->title])
                @include('partials.pjm-video', ['url' => $news->pjm_video_url, 'title' => $news->title])
                <div x-show="!etr">
                    @if ($news->is_archived)
                        @include('partials.archival-notice', ['date' => $news->published_at, 'class' => 'mb-6'])
                    @endif
                    @if ($img)
                        <img src="{{ $img }}" alt="{{ $news->image_alt ?: '' }}" class="pt-news-photo" data-lightbox>
                    @endif
                    <div id="article-text" class="pt-prose prose max-w-none" data-news-content>@shortcodes($news->content)</div>
                    @include('partials.attachments-list', ['attachments' => $news->attachments])
                    <p class="mt-10"><a href="{{ site_route('news.index') }}" class="pt-link"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Wszystkie aktualności</a></p>
                </div>
            </article>

            <aside class="pt-side" aria-label="Więcej aktualności">
                @if ($latest->isNotEmpty())
                    <nav aria-labelledby="pt-latest-title">
                        <p class="pt-side-head" id="pt-latest-title" style="display:block">Najnowsze</p>
                        <ul class="pt-side-list" style="display:grid">
                            @foreach ($latest as $item)
                                <li><a href="{{ site_route('news.show', $item) }}" class="pt-latest">
                                    <span><small>{{ $item->published_at?->translatedFormat('j F Y') }}</small>{{ $item->title }}</span></a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endif
                @if ($ptSupportUrl)
                    <div class="pt-side-cta">
                        <p class="pt-display">Chcesz pomóc?</p>
                        <p>Wesprzyj nasze działania darowizną lub 1,5% podatku{{ $siteSettings->krs_number ? ' (KRS '.$siteSettings->krs_number.')' : '' }}.</p>
                        <a href="{{ $ptSupportUrl }}" class="pt-btn pt-btn-light pt-btn-sm">Wesprzyj nas</a>
                    </div>
                @endif
            </aside>
        </div>
    </div>
@endsection
