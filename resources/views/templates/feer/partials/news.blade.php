{{--
    Szablon FEER — Aktualności: trzy równe, płaskie karty jak „Na skróty” (feer-card).
    Kolejność w karcie: zdjęcie 16:9 wypełniające całą ramkę (object-cover, bez szarych pasów; kadr wg punktu ostrości z panelu; bez zdjęcia — jasny kafel z ikoną, żeby rząd był równy),
    wiersz meta „data · kategoria” zawsze na tej samej wysokości, tytuł (link na całą kartę), krótki zajawek
    (3 linie) i strzałka w prawym dolnym rogu. Bez cieni na stałe i bez przezroczystości treści.
--}}
@if ($newsItems->isNotEmpty())
<section class="py-12" aria-labelledby="ngo-news-heading">
    <div class="mx-auto max-w-6xl px-4">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-x-4 gap-y-2">
            <h2 id="ngo-news-heading" class="text-2xl font-bold text-ink md:text-3xl">Aktualności</h2>
            <a href="{{ site_route('news.index') }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-bold text-brand-dark underline underline-offset-4 hover:no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                Wszystkie aktualności<span aria-hidden="true">→</span>
            </a>
        </div>

        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach ($newsItems as $item)
                @php
                    $newsExcerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode((string) $item->excerpt)))), 160);
                @endphp
                <li class="flex">
                    <article class="feer-card group relative flex w-full flex-col overflow-hidden rounded-md bg-gray-50 hover:bg-brand-light focus-within:ring-2 focus-within:ring-brand-dark" data-news-card>
                        @if ($item->image_url)
                            <img src="{{ $item->image_url }}" alt="{{ $item->image_alt ?? '' }}" loading="lazy"
                                 class="aspect-[16/9] w-full object-cover"
                                 style="object-position: {{ (int) ($item->image_focal_x ?? 50) }}% {{ (int) ($item->image_focal_y ?? 50) }}%">
                        @else
                            <div class="flex aspect-[16/9] w-full items-center justify-center bg-brand-light text-4xl text-brand-dark" aria-hidden="true" data-news-placeholder>
                                <i class="fa-regular fa-newspaper"></i>
                            </div>
                        @endif
                        <div class="flex flex-1 flex-col gap-2 p-6">
                            <p class="text-sm text-muted" data-news-meta>
                                <time datetime="{{ $item->published_at->toDateString() }}">{{ $item->published_at->translatedFormat('j F Y') }}</time>
                                @if ($item->category)
                                    <span aria-hidden="true">·</span>
                                    <span class="font-bold text-brand-dark">{{ $item->category->name }}</span>
                                @endif
                            </p>
                            <h3 class="text-lg font-bold leading-snug text-ink group-hover:underline group-hover:underline-offset-4">
                                <a href="{{ site_route('news.show', $item) }}" class="stretched-link focus-visible:outline-none">{{ $item->title }}</a>
                            </h3>
                            @if ($newsExcerpt !== '')
                                <p class="line-clamp-3 text-sm leading-relaxed text-gray-700">{{ $newsExcerpt }}</p>
                            @endif
                            <span class="mt-auto self-end pt-2 text-xl text-ink transition group-hover:translate-x-1 motion-reduce:transition-none" aria-hidden="true">→</span>
                        </div>
                    </article>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif
