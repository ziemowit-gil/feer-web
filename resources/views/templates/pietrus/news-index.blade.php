{{--
    Lista aktualności w szablonie „pietrus”: kremowy pas z tytułem, kategorie jako przełączniki (gdy są), karty
    w siatce 3 kolumn (jak na stronie głównej) i stronicowanie. Wpis bez zdjęcia dostaje kartę z kolorowym polem
    i ikoną zamiast powtarzanego obrazka.
--}}
@extends('layouts.site')

@section('title', 'Aktualności — ' . $siteSettings->site_name)
@section('meta_description', 'Aktualności: ' . $siteSettings->site_name)

@section('content')
    @include('templates.pietrus.partials.styles')
    <div class="pt-scope">
        <header class="pt-page-head">
            <div class="pt-wrap">
                <nav aria-label="Jesteś tutaj" class="pt-crumbs">
                    <ol>
                        <li><a href="{{ site_home_url() }}">Strona główna</a></li>
                        <li aria-current="page">Aktualności</li>
                    </ol>
                </nav>
                <span class="pt-eyebrow">Co u nas słychać</span>
                <h1 class="pt-page-title">{{ $activeCategory?->name ?? 'Aktualności' }}</h1>
            </div>
        </header>

        <div class="pt-wrap pt-section" style="padding-top:2.5rem">
            @if ($categories->isNotEmpty())
                <nav aria-label="Kategorie aktualności" class="pt-chips">
                    <a href="{{ site_route('news.index') }}" @if (! $activeCategory) aria-current="page" @endif>Wszystkie</a>
                    @foreach ($categories as $category)
                        <a href="{{ site_route('news.index', ['kategoria' => $category->slug]) }}" @if ($activeCategory?->is($category)) aria-current="page" @endif>{{ $category->name }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($news->isEmpty())
                <p class="pt-lead">Nie ma jeszcze aktualności.</p>
            @else
                <div class="pt-cards">
                    @foreach ($news as $item)
                        <article class="pt-card">
                            @php $img = $item->imageUrlOrDefault(); @endphp
                            <div @class(['pt-card-img', 'is-empty' => ! $img])>
                                @if ($img)
                                    <img src="{{ $img }}" alt="" loading="lazy">
                                @else
                                    <div class="pt-card-ph" aria-hidden="true"><i class="fa-regular fa-newspaper"></i></div>
                                @endif
                            </div>
                            <div class="pt-card-body">
                                @if ($item->published_at)
                                    <time datetime="{{ $item->published_at->toDateString() }}">{{ $item->published_at->translatedFormat('j F Y') }}</time>
                                @endif
                                <h2 class="pt-card-title"><a href="{{ site_route('news.show', $item) }}">{{ $item->title }}</a></h2>
                                @if ($item->excerpt)
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($item->excerpt), 150) }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="pt-pager">{{ $news->links() }}</div>
            @endif
        </div>
    </div>
@endsection
