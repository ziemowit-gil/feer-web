{{-- Karta publikacji: okładka, dane, pobieranie, wersja ETR, Lubimyczytać, karty pracy i powiązane materiały (pliki wpisu). Zmienne: $news; $inList = true na liście publikacji działania (nagłówek h3 = tytuł z linkiem do wpisu, zajawka). --}}
@php
    $inList ??= false;
    $td = $news->typeData();
    $btn = 'inline-flex min-h-11 items-center gap-2 rounded-md bg-brand-dark px-5 text-sm font-bold text-white no-underline hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2';
    $headingId = $inList ? 'publication-heading-'.$news->id : 'publication-heading';
    $fileUrl = \App\Models\FormDefinition::safeUrl($td['pub_file_url'] ?? null);
    $etrUrl = \App\Models\FormDefinition::safeUrl($td['pub_etr_url'] ?? null);
    $coverUrl = \App\Models\FormDefinition::safeUrl($td['pub_cover'] ?? null) ?: ($inList ? $news->image_url : null);
    $lcUrl = \App\Models\FormDefinition::safeUrl($td['pub_lubimyczytac_url'] ?? null);
    $files = $news->attachments->filter(fn ($a) => $a->file_url);
    $btnLight = 'inline-flex min-h-11 items-center gap-2 rounded-md bg-white px-5 text-sm font-bold text-brand-dark no-underline hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2';
    $isExternal = fn ($u) => $u && str_starts_with($u, 'http') && ! str_starts_with($u, url('/'));
    $fileLabel = filled($td['pub_file_label'] ?? null) ? $td['pub_file_label'] : 'Pobierz publikację';
    $authors = collect(explode(',', (string) ($td['pub_authors'] ?? '')))->map(fn ($a) => trim($a))->filter()->values();
    $facts = array_filter([
        'Autorstwo' => $authors->implode(', '),
        'Wydawca' => $td['pub_publisher'] ?? null,
        'Rok wydania' => $td['pub_year'] ?? null,
        'Liczba stron' => $td['pub_pages'] ?? null,
        'ISBN' => $td['pub_isbn'] ?? null,
        'Format' => $td['pub_format'] ?? null,
    ], 'filled');
@endphp
<section @class(['not-prose rounded-md bg-brand-light p-5 sm:p-6', 'mb-8' => ! $inList]) aria-labelledby="{{ $headingId }}">
    <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
        @if ($coverUrl)
            <img src="{{ $coverUrl }}" alt="{{ $td['pub_cover_alt'] ?? '' }}" loading="lazy" decoding="async"
                class="w-40 shrink-0 self-center rounded-sm bg-white sm:w-48 sm:self-start">
        @endif
        <div class="min-w-0 flex-1">
            @if ($inList)
                <h3 id="{{ $headingId }}" class="text-lg font-bold text-ink"><a href="{{ route('news.show', $news) }}" class="proj-link">{{ $news->title }}</a></h3>
                @if ($news->excerpt)<p class="mt-2 text-ink">{{ $news->excerpt }}</p>@endif
            @else
                <h2 id="{{ $headingId }}" class="flex items-center gap-2 text-lg font-bold text-ink">
                    <i class="fa-solid fa-book text-brand-dark" aria-hidden="true"></i> O publikacji
                </h2>
            @endif
            @if ($facts)
                <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                    @foreach ($facts as $label => $value)
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wide text-ink">{{ $label }}</dt>
                            <dd class="mt-0.5 text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
            @if (! empty($td['pub_free']))
                <p class="mt-4 flex items-center gap-2 font-bold text-ink">
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-brand-dark" aria-hidden="true"></span> Publikacja bezpłatna
                </p>
            @endif
            @if ($fileUrl || $etrUrl || $lcUrl)
                <div class="mt-5 flex flex-wrap gap-3">
                    @if ($fileUrl)
                        <a href="{{ $fileUrl }}" class="{{ $btn }}" @if ($isExternal($fileUrl)) target="_blank" rel="noopener" @endif>
                            <i class="fa-solid fa-download" aria-hidden="true"></i> {{ $fileLabel }}@if (filled($td['pub_format'] ?? null))<span class="font-normal"> ({{ $td['pub_format'] }})</span>@endif
                            @if ($inList)<span class="sr-only">: {{ $news->title }}</span>@endif
                            @if ($isExternal($fileUrl))<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif
                        </a>
                    @endif
                    @if ($etrUrl)
                        <a href="{{ $etrUrl }}" class="{{ $btnLight }}" @if ($isExternal($etrUrl)) target="_blank" rel="noopener" @endif>
                            <i class="fa-solid fa-book-open-reader" aria-hidden="true"></i> Wersja łatwa do czytania
                            @if ($inList)<span class="sr-only">: {{ $news->title }}</span>@endif
                            @if ($isExternal($etrUrl))<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif
                        </a>
                    @endif
                    @if ($lcUrl)
                        <a href="{{ $lcUrl }}" class="{{ $btnLight }}" target="_blank" rel="noopener">
                            <i class="fa-solid fa-star" aria-hidden="true"></i> Zobacz w Lubimyczytać
                            @if ($inList)<span class="sr-only">: {{ $news->title }}</span>@endif
                            <span class="sr-only"> (otwiera się w nowej karcie)</span>
                        </a>
                    @endif
                </div>
            @endif
            @if ($files->isNotEmpty())
                @php $filesTag = $inList ? 'h4' : 'h3'; @endphp
                <{{ $filesTag }} id="{{ $headingId }}-files" class="mt-6 text-base font-bold text-ink">Karty pracy i powiązane materiały</{{ $filesTag }}>
                <ul role="list" class="mt-3 grid gap-2" aria-labelledby="{{ $headingId }}-files">
                    @foreach ($files as $file)
                        <li>
                            <a href="{{ $file->file_url }}" download class="{{ $btnLight }} w-full py-2">
                                <i class="fa-solid fa-download" aria-hidden="true"></i>
                                <span class="min-w-0"><span class="sr-only">Pobierz plik: </span>{{ $file->label }} <span class="font-normal">({{ collect([$file->file_extension, $file->file_size])->filter()->implode(', ') }})</span></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>
