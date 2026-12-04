{{--
    Typ „Dla uczestników szkoleń": najważniejsze linki (kafelki), aktualności z wybranej
    kategorii, treść strony, dokumenty do pobrania, pliki strony i kontakt.
    Płasko: kafelki na jasnym tle marki, bez ramek i etykiet; kontrast ≥ 4,5:1.
--}}
@php
    $td = $page->typeData();
    $links = collect($td['links'])->filter(fn ($l) => filled($l['title'] ?? null) && filled($l['url'] ?? null));
    $docs = collect($td['docs'])->filter(fn ($d) => filled($d['title'] ?? null) && filled($d['url'] ?? null));
    $docGroups = $docs->groupBy(fn ($d) => trim((string) ($d['group'] ?? '')));

    $newsLimit = isset($td['news_limit']) && $td['news_limit'] !== '' ? (int) $td['news_limit'] : 4;
    $newsCategory = filled($td['news_category_id'] ?? null) ? \App\Models\NewsCategory::find($td['news_category_id']) : null;
    $newsItems = $newsLimit > 0
        ? \App\Models\News::published()->forCurrentSite()
            ->when($newsCategory, fn ($q) => $q->where('news_category_id', $newsCategory->id))
            ->orderByDesc('published_at')->limit($newsLimit)->get()
        : collect();
    $newsAllUrl = site_route('news.index').($newsCategory ? '?kategoria='.urlencode($newsCategory->slug) : '');

    $hasContact = filled($td['contact_name'] ?? null) || filled($td['contact_email'] ?? null) || filled($td['contact_phone'] ?? null);
    $localNav = ($menuSiblings ?? collect())->isNotEmpty();
    $hasAside = $localNav || $hasContact;
    $link = 'inline-flex min-h-11 items-center gap-2 font-bold text-brand-dark underline underline-offset-4 hover:no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark';
    $isExternal = fn (string $url) => \Illuminate\Support\Str::startsWith($url, ['http://', 'https://']) && parse_url($url, PHP_URL_HOST) !== request()->getHost();
@endphp
<section class="mx-auto max-w-6xl px-4 py-12" data-page-type="training_participants">
    @include('page.partials.typed._head')

    @if ($links->isNotEmpty())
        <section class="mb-12" aria-labelledby="tp-links">
            <h2 id="tp-links" class="mb-4 text-2xl font-bold text-ink">Najważniejsze linki</h2>
            <ul role="list" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($links as $l)
                    @php $ext = $isExternal($l['url']); @endphp
                    <li>
                        <a href="{{ $l['url'] }}" @if ($ext) target="_blank" rel="noopener" @endif
                           class="group flex h-full min-h-20 items-start gap-4 rounded-md bg-brand-light p-5 text-ink hover:bg-brand-dark hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                            <i class="fa-solid {{ filled($l['icon'] ?? null) ? 'fa-'.$l['icon'] : ($ext ? 'fa-arrow-up-right-from-square' : 'fa-arrow-right') }} mt-1 w-6 flex-none text-center text-xl text-brand-dark group-hover:text-white" aria-hidden="true"></i>
                            <span class="min-w-0">
                                <span class="block text-lg font-bold [overflow-wrap:anywhere]">{{ $l['title'] }}</span>
                                @if (filled($l['note'] ?? null))<span class="mt-1 block text-sm">{{ $l['note'] }}</span>@endif
                                @if ($ext)<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="grid gap-10 {{ $hasAside ? 'lg:grid-cols-[minmax(0,1fr)_22rem]' : '' }}">
        @if ($hasAside)
            <aside class="space-y-8 lg:order-last" aria-label="{{ $localNav && $hasContact ? 'Menu działu i kontakt' : ($hasContact ? 'Kontakt' : 'Menu działu') }}">
                @if ($hasContact)
                    <section class="rounded-md bg-gray-50 p-5" aria-labelledby="tp-contact">
                        <h2 id="tp-contact" class="mb-3 text-lg font-bold text-ink">Kontakt w sprawie szkoleń</h2>
                        <ul role="list" class="space-y-1 text-ink">
                            @if (filled($td['contact_name'] ?? null))<li class="font-bold">{{ $td['contact_name'] }}</li>@endif
                            @if (filled($td['contact_email'] ?? null))
                                <li><a href="mailto:{{ $td['contact_email'] }}" class="{{ $link }} break-all"><i class="fa-solid fa-envelope" aria-hidden="true"></i>{{ $td['contact_email'] }}</a></li>
                            @endif
                            @if (filled($td['contact_phone'] ?? null))
                                <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $td['contact_phone']) }}" class="{{ $link }}"><i class="fa-solid fa-phone" aria-hidden="true"></i>{{ $td['contact_phone'] }}</a></li>
                            @endif
                        </ul>
                    </section>
                @endif
                @if ($localNav)
                    <div class="lg:sticky lg:top-24">@include('partials.page-local-nav', ['menuSiblings' => $menuSiblings])</div>
                @endif
            </aside>
        @endif

        <div class="min-w-0 space-y-12">
            @if ($newsLimit > 0)
                <section aria-labelledby="tp-news">
                    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
                        <h2 id="tp-news" class="text-2xl font-bold text-ink">{{ filled($td['news_heading'] ?? null) ? $td['news_heading'] : 'Aktualności dla uczestników' }}</h2>
                        @if ($newsItems->isNotEmpty())
                            <a href="{{ $newsAllUrl }}" class="{{ $link }}">Wszystkie aktualności<span class="sr-only">{{ $newsCategory ? ': '.$newsCategory->name : '' }}</span> <span aria-hidden="true">→</span></a>
                        @endif
                    </div>
                    @if ($newsItems->isEmpty())
                        <p class="text-muted">Nie ma teraz nowych komunikatów.</p>
                    @else
                        <ul role="list" class="divide-y divide-gray-200">
                            @foreach ($newsItems as $item)
                                <li class="py-4 first:pt-0">
                                    <article>
                                        <h3 class="text-lg font-bold text-ink">
                                            <a href="{{ site_route('news.show', $item) }}" class="underline-offset-4 hover:text-brand-dark hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">{{ $item->title }}</a>
                                        </h3>
                                        @if ($item->published_at)
                                            <p class="mt-1 text-sm text-muted"><time datetime="{{ $item->published_at->toDateString() }}">{{ $item->published_at->translatedFormat('j F Y') }}</time></p>
                                        @endif
                                        @if (filled($item->excerpt))
                                            <p class="mt-2 text-ink">{{ \Illuminate\Support\Str::limit(strip_tags($item->excerpt), 220) }}</p>
                                        @endif
                                    </article>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            @if ($page->content)
                <div class="prose max-w-none text-ink">{!! \App\Support\ShortcodeParser::render($page->content) !!}</div>
            @endif

            @if ($docs->isNotEmpty())
                <section aria-labelledby="tp-docs">
                    <h2 id="tp-docs" class="mb-4 text-2xl font-bold text-ink">Dokumenty</h2>
                    @foreach ($docGroups as $gName => $items)
                        @if ($gName !== '')<h3 class="{{ $loop->first ? '' : 'mt-8' }} mb-3 text-lg font-bold text-ink">{{ $gName }}</h3>@endif
                        <ul role="list" class="space-y-2 {{ $gName === '' && ! $loop->first ? 'mt-8' : '' }}">
                            @foreach ($items as $d)
                                @php
                                    $ext = strtolower(pathinfo(parse_url($d['url'], PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
                                    $isFile = $ext !== '' && ! in_array($ext, ['html', 'htm', 'php'], true);
                                    $fileIcon = match (true) {
                                        $ext === 'pdf' => 'fa-file-pdf',
                                        in_array($ext, ['doc', 'docx', 'odt', 'rtf']) => 'fa-file-word',
                                        in_array($ext, ['xls', 'xlsx', 'ods', 'csv']) => 'fa-file-excel',
                                        in_array($ext, ['ppt', 'pptx', 'odp']) => 'fa-file-powerpoint',
                                        in_array($ext, ['zip', 'rar', '7z']) => 'fa-file-zipper',
                                        $isFile => 'fa-file',
                                        default => 'fa-link',
                                    };
                                    $kindLabel = $isFile ? strtoupper(\Illuminate\Support\Str::limit($ext, 4, '')) : 'strona internetowa';
                                    $external = $isExternal($d['url']);
                                @endphp
                                <li class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-md bg-gray-50 px-4 py-3">
                                    <i class="fa-solid {{ $fileIcon }} w-6 flex-none text-center text-xl text-brand-dark" aria-hidden="true"></i>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-bold text-ink [overflow-wrap:anywhere]">{{ $d['title'] }}</p>
                                        <p class="text-sm text-muted">{{ $kindLabel }}@if (filled($d['note'] ?? null)) · {{ $d['note'] }}@endif</p>
                                    </div>
                                    <a href="{{ $d['url'] }}" class="{{ $link }}" @if ($isFile) download @endif @if ($external) target="_blank" rel="noopener" @endif>
                                        <i class="fa-solid {{ $isFile ? 'fa-arrow-down' : 'fa-arrow-up-right-from-square' }}" aria-hidden="true"></i> {{ $isFile ? 'Pobierz' : 'Otwórz' }}<span class="sr-only"> {{ $isFile ? 'plik' : 'stronę' }}: {{ $d['title'] }}{{ $external ? ' (otwiera się w nowej karcie)' : '' }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </section>
            @endif

            @include('partials.attachments-list', ['attachments' => $page->attachments])
        </div>
    </div>
</section>
