@extends('admin.layout')

@section('title', $news->exists ? 'Edytuj news' : 'Nowy news')

@section('content')
    @include('admin.partials.readable-form-css')
    <style>
        .pe-section[open] > summary .fa-chevron-down { transform: rotate(180deg); }
        .pe-section > summary:focus-visible { outline: 3px solid #1d1d1a; outline-offset: -3px; border-radius: .375rem; }
        .pe-section > summary:hover { background: #f9fafb; }
    </style>
    @php
        // Sekcja z błędem walidacji (np. SEO) otwiera się po nieudanym zapisie.
        $tabFields = [
            'ogolne' => ['title', 'slug', 'content', 'post_type', 'type_data.cta_url', 'type_data.tool_name', 'type_data.tool_url', 'type_data.score', 'type_data.tested_at', 'type_data.pub_authors', 'type_data.pub_file_url', 'type_data.pub_cover', 'type_data.pub_year', 'type_data.pub_pages', 'type_data.pub_isbn', 'type_data.pub_etr_url', 'type_data.pub_lubimyczytac_url'],
            'obraz' => ['image', 'image_alt', 'article_layout', 'image_focal_x', 'image_focal_y', 'audience', 'accent_color'],
            'kategorie' => ['news_category_id', 'project_id', 'excerpt', 'tags'],
            'publikacja' => ['published_at', 'is_published', 'is_archived', 'expires_at', 'expiry_action'],
            'seo' => ['meta_title', 'meta_description'],
        ];
        // ?osadzony=1 — okno „Ustawienia aktualności” w edytorze blokowym: tytuł, treść, opis SEO
        // i publikację edytuje sam edytor, więc tu ich nie ma (NewsController pomija je przy zapisie).
        $embedded = request()->boolean('osadzony') && $news->exists;
        $tabErrors = collect($tabFields)->map(fn ($fields) => $errors->hasAny($fields))->all();
        $btnSecondary = 'inline-flex items-center rounded-lg border border-gray-300 bg-white text-xs font-bold text-ink hover:border-brand-dark hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark';
        $btnStyle = 'min-height:2.25rem;padding:.375rem .75rem;gap:.375rem';
    @endphp

    <div data-editor-tabs>
        @if ($news->exists && ! $embedded)
            @include('admin.partials.edit-lock', ['lockType' => 'news', 'lockId' => $news->id])
        @endif

        {{-- ═══ Pasek dokumentu (jak w TYPO3): tytuł rekordu + zapis, zamknięcie, podgląd; przypięty u góry ═══
             Przyciski zapisu wskazują formularz atrybutem form="news-form", więc „Klonuj” i „Usuń” mogą być
             osobnymi formularzami obok (zagnieżdżone <form> jest w HTML niedozwolone). --}}
        <div class="rounded-md bg-white shadow-sm" style="position:sticky;top:0;z-index:30;margin-bottom:1.25rem">
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem 1.5rem;padding:1rem 1.25rem">
                <div style="min-width:0;flex:1 1 16rem">
                    <p class="text-muted" style="font-size:.6875rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase">{{ $news->exists ? 'Edycja aktualności' : 'Nowa aktualność' }}</p>
                    <h1 class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xl font-bold leading-tight text-ink">
                        <span class="truncate">{{ $news->exists ? $news->title : 'Nowa aktualność' }}</span>
                        @if ($news->exists)
                            @if ($news->is_published)
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-ink"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Opublikowana</span>
                            @else
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-muted"><i class="fa-solid fa-pen-ruler" aria-hidden="true"></i> Szkic</span>
                            @endif
                        @endif
                    </h1>
                </div>

                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">
@unless ($embedded)
                    {{-- Zapis: „Zapisz” zostaje na rekordzie, „Zapisz i zamknij” wraca do listy --}}
                    <div style="display:inline-flex;overflow:hidden;border-radius:.5rem">
                        <button type="submit" form="news-form" name="after" value="stay"
                            class="inline-flex items-center bg-brand-dark text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2"
                            style="min-height:2.25rem;padding:.375rem 1rem;gap:.375rem">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Zapisz
                        </button>
                        <button type="submit" form="news-form" name="after" value="close"
                            class="inline-flex items-center bg-brand-dark text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2"
                            style="min-height:2.25rem;padding:.375rem .875rem;gap:.375rem;border-left:1px solid rgba(255,255,255,.35)">
                            Zapisz i zamknij
                        </button>
                    </div>
                    <a href="{{ route('admin.newsy.index') }}" class="{{ $btnSecondary }}" style="{{ $btnStyle }}"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Zamknij</a>

@endunless
                    @if ($news->exists)
                        <span style="width:1px;height:1.5rem;background:#d1d5db" aria-hidden="true"></span>
                        <a href="{{ $news->previewUrl() }}" target="_blank" rel="noopener" class="{{ $btnSecondary }}" style="{{ $btnStyle }}" title="Podgląd przed publikacją (link ważny 14 dni)">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i> Podgląd<span class="sr-only"> (nowa karta)</span>
                        </a>
                        <a href="{{ route('admin.historia.index', ['type' => 'news', 'id' => $news->id]) }}" @if ($embedded) target="_top" @endif class="{{ $btnSecondary }}" style="{{ $btnStyle }}">
                            <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Historia
                        </a>
                        <form method="POST" action="{{ route('admin.newsy.klonuj', $news) }}" @if ($embedded) target="_top" @endif data-confirm="Sklonować news „{{ $news->title }}”? Kopia zostanie zapisana jako szkic.">
                            @csrf
                            <button type="submit" class="{{ $btnSecondary }}" style="{{ $btnStyle }}"><i class="fa-solid fa-copy" aria-hidden="true"></i> Klonuj</button>
                        </form>
                        @include('admin.partials.copy-to-site', ['action' => route('admin.newsy.copy-to-site', $news), 'siteId' => $news->site_id, 'label' => $news->title, 'note' => 'Kopia będzie szkicem w wybranej witrynie.', 'options' => [['name' => 'copy_image', 'label' => 'Zdjęcie'], ['name' => 'copy_tags', 'label' => 'Tagi']]])
                        <form method="POST" action="{{ route('admin.newsy.destroy', $news) }}" @if ($embedded) target="_top" @endif
                            data-confirm="Usunąć news „{{ $news->title }}”? Operacji nie można cofnąć."
                            @if (($clonesCount ?? 0) > 0) data-clone-count="{{ $clonesCount }}" @endif>
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center rounded-md text-xs font-bold text-red-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 bg-red-50 hover:bg-red-100" style="{{ $btnStyle }}">
                                <i class="fa-solid fa-trash" aria-hidden="true"></i> Usuń
                            </button>
                        </form>
                    @endif
                </div>
            </div>

        </div>

        <div>
@unless ($embedded)
    @include('admin.partials.template-panel', [
        'templateType'   => 'news',
        'templateFields' => ['news_category_id', 'project_id', 'audience', 'accent_color', 'excerpt', 'content', 'meta_title', 'meta_description'],
    ])

@endunless
    @if (session('preview_url'))
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-md bg-amber-50 px-4 py-3">
            <p class="flex items-center gap-2 text-sm font-bold text-amber-800">
                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                Aktualność utworzona na podstawie wydarzenia — sprawdź podgląd przed publikacją.
            </p>
            <a href="{{ session('preview_url') }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-2 rounded bg-amber-700 px-4 py-1.5 text-sm font-bold text-white hover:bg-amber-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700">
                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Zobacz podgląd
            </a>
        </div>
    @endif

    <form id="news-form" method="POST" action="{{ $news->exists ? route('admin.newsy.update', $news) : route('admin.newsy.store') }}"
        enctype="multipart/form-data" class="mt-4 grid gap-6 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start" data-readable>
        @csrf
        @if ($news->exists) @method('PUT') @endif
        @if ($embedded)
            <input type="hidden" name="osadzony" value="1">
            <input type="hidden" name="after" value="stay">
            {{-- Edytor blokowy sprawdza po zapisie, czy formularz wrócił z błędami. --}}
            <div data-embedded-errors="{{ $errors->count() }}" hidden></div>
        @endif

        {{-- ============ LEWA KOLUMNA: treść, zdjęcie, SEO ============ --}}
        <div class="min-w-0 space-y-6">
            {{-- ═══ Typ wpisu: zwykły / komunikat (z datą ważności) / test narzędzia ═══ --}}
            @php
                $td = old('type_data', $news->type_data ?? []);
                $postType = old('post_type', $news->post_type ?? 'standard');
                $inp = 'w-full rounded border-gray-500 text-sm focus:border-brand-dark focus-visible:ring-2 focus-visible:ring-brand-dark';
                $lbl = 'mb-1 block text-sm font-bold text-ink';
                $pros = array_values(array_filter((array) ($td['pros'] ?? []), 'filled')) ?: [''];
                $cons = array_values(array_filter((array) ($td['cons'] ?? []), 'filled')) ?: [''];
            @endphp
            <div class="space-y-4 rounded-md bg-white p-6"
                x-data="{ type: @js($postType), pros: @js($pros), cons: @js($cons) }">
                <fieldset>
                    <legend class="mb-2 text-sm font-bold uppercase tracking-wide text-muted">Typ wpisu</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($siteSettings->availableOptions('news_post_types', \App\Models\News::POST_TYPES, $postType) as $val => $opt)
                            <label class="flex cursor-pointer items-start gap-3 rounded-md bg-gray-50 p-3 hover:bg-brand-light has-[:checked]:bg-brand-light has-[:checked]:ring-2 has-[:checked]:ring-brand-dark has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-dark">
                                <input type="radio" name="post_type" value="{{ $val }}" x-model="type" @checked($postType === $val) class="mt-1 border-gray-500 text-brand-dark focus:ring-brand-dark">
                                <span>
                                    <span class="flex items-center gap-2 text-sm font-bold text-ink"><i class="fa-solid {{ $opt['icon'] }} text-brand-dark" aria-hidden="true"></i>{{ $opt['label'] }}</span>
                                    <span class="mt-0.5 block text-xs text-muted">{{ $opt['desc'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('post_type') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </fieldset>

                {{-- Komunikat --}}
                <fieldset x-show="type === 'announcement'" x-cloak class="space-y-4 rounded-md bg-gray-50 p-4" :disabled="type !== 'announcement'">
                    <legend class="px-1 text-sm font-bold text-ink"><i class="fa-solid fa-bullhorn mr-1 text-brand-dark" aria-hidden="true"></i> Komunikat</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <p class="text-sm text-ink sm:col-span-2">Komunikat musi mieć datę ważności — ustawiasz ją w panelu „Publikacja” (pole „Ważne do”).</p>
                        <label class="flex items-center gap-2 self-center text-sm font-bold text-ink">
                            <input type="hidden" name="type_data[important]" value="0">
                            <input type="checkbox" name="type_data[important]" value="1" @checked(! empty($td['important'])) class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                            Ważny komunikat (wyróżniony na stronie wpisu)
                        </label>
                        <div>
                            <label for="td_cta_label" class="{{ $lbl }}">Przycisk — napis <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <input type="text" id="td_cta_label" name="type_data[cta_label]" value="{{ $td['cta_label'] ?? '' }}" placeholder="np. Zapisz się" class="{{ $inp }}">
                        </div>
                        <div>
                            <label for="td_cta_url" class="{{ $lbl }}">Przycisk — adres</label>
                            <input type="text" id="td_cta_url" name="type_data[cta_url]" value="{{ $td['cta_url'] ?? '' }}" placeholder="https://… lub /kontakt" class="{{ $inp }}">
                            @error('type_data.cta_url') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </fieldset>

                {{-- Test narzędzia --}}
                <fieldset x-show="type === 'review'" x-cloak class="space-y-4 rounded-md bg-gray-50 p-4" :disabled="type !== 'review'">
                    <legend class="px-1 text-sm font-bold text-ink"><i class="fa-solid fa-clipboard-check mr-1 text-brand-dark" aria-hidden="true"></i> Test narzędzia</legend>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="td_tool_name" class="{{ $lbl }}">Narzędzie <span class="text-red-700" aria-hidden="true">*</span></label>
                            <input type="text" id="td_tool_name" name="type_data[tool_name]" value="{{ $td['tool_name'] ?? '' }}" placeholder="np. Canva" class="{{ $inp }}">
                            @error('type_data.tool_name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="td_tool_url" class="{{ $lbl }}">Strona narzędzia</label>
                            <input type="url" id="td_tool_url" name="type_data[tool_url]" value="{{ $td['tool_url'] ?? '' }}" placeholder="https://…" class="{{ $inp }}">
                            @error('type_data.tool_url') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="td_tool_version" class="{{ $lbl }}">Wersja / plan</label>
                            <input type="text" id="td_tool_version" name="type_data[tool_version]" value="{{ $td['tool_version'] ?? '' }}" placeholder="np. wersja webowa, plan darmowy" class="{{ $inp }}">
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <fieldset>
                            <legend class="{{ $lbl }}">Ocena dostępności <span class="text-red-700" aria-hidden="true">*</span></legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ([1, 2, 3, 4, 5] as $n)
                                    <label class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-md bg-white text-base font-bold text-ink hover:bg-brand-light has-[:checked]:bg-brand-dark has-[:checked]:text-white has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-dark">
                                        <input type="radio" name="type_data[score]" value="{{ $n }}" class="sr-only" @checked((int) ($td['score'] ?? 0) === $n)>
                                        {{ $n }}<span class="sr-only"> z 5</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-1 text-xs text-muted">1 — bardzo słaba, 5 — wzorowa dostępność.</p>
                            @error('type_data.score') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </fieldset>
                        <div>
                            <label for="td_compliance" class="{{ $lbl }}">Wynik audytu</label>
                            <select id="td_compliance" name="type_data[compliance]" class="{{ $inp }}">
                                <option value="">— nie podawaj —</option>
                                @foreach (\App\Models\News::REVIEW_COMPLIANCE as $k => $v)
                                    <option value="{{ $k }}" @selected(($td['compliance'] ?? '') === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="td_audit_summary" class="{{ $lbl }}">Podsumowanie audytu</label>
                        <textarea id="td_audit_summary" name="type_data[audit_summary]" rows="3" placeholder="np. Kontrast i nawigacja klawiaturą w porządku; brak tekstów alternatywnych w szablonach, edytor nie działa z czytnikiem NVDA." class="{{ $inp }}">{{ $td['audit_summary'] ?? '' }}</textarea>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="td_tested_with" class="{{ $lbl }}">Testowano z</label>
                            <input type="text" id="td_tested_with" name="type_data[tested_with]" value="{{ $td['tested_with'] ?? '' }}" placeholder="np. NVDA + Firefox, VoiceOver (iOS), sama klawiatura" class="{{ $inp }}">
                        </div>
                        <div>
                            <label for="td_tested_at" class="{{ $lbl }}">Data testu</label>
                            <input type="date" id="td_tested_at" name="type_data[tested_at]" value="{{ $td['tested_at'] ?? '' }}" class="{{ $inp }}">
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach (['pros' => ['Plusy', 'Dodaj plus', 'np. Pełna obsługa klawiaturą'], 'cons' => ['Minusy', 'Dodaj minus', 'np. Brak napisów w filmach instruktażowych']] as $listKey => [$listLabel, $addLabel, $ph])
                            <fieldset>
                                <legend class="{{ $lbl }}">{{ $listLabel }}</legend>
                                <div class="space-y-2">
                                    <template x-for="(row, i) in {{ $listKey }}" :key="i">
                                        <div class="flex gap-2">
                                            <input type="text" name="type_data[{{ $listKey }}][]" x-model="{{ $listKey }}[i]" placeholder="{{ $ph }}" :aria-label="'{{ $listLabel }} ' + (i + 1)" class="{{ $inp }}">
                                            <button type="button" @click="{{ $listKey }}.splice(i, 1); if (! {{ $listKey }}.length) {{ $listKey }}.push('')" :aria-label="'Usuń: {{ $listLabel }} ' + (i + 1)"
                                                class="shrink-0 rounded-md bg-white px-3 text-muted hover:text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                        </div>
                                    </template>
                                </div>
                                <button type="button" @click="{{ $listKey }}.push('')" class="mt-2 inline-flex min-h-9 items-center gap-1.5 rounded-md bg-white px-3 text-xs font-bold text-ink hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i> {{ $addLabel }}
                                </button>
                            </fieldset>
                        @endforeach
                    </div>

                    <div>
                        <label for="td_verdict" class="{{ $lbl }}">Werdykt (1–2 zdania)</label>
                        <textarea id="td_verdict" name="type_data[verdict]" rows="2" placeholder="np. Dobre do prostych grafik, ale materiały dla osób niewidomych przygotuj w innym narzędziu." class="{{ $inp }}">{{ $td['verdict'] ?? '' }}</textarea>
                    </div>
                </fieldset>

                {{-- Publikacja --}}
                <fieldset x-show="type === 'publication'" x-cloak class="space-y-4 rounded-md bg-gray-50 p-4" :disabled="type !== 'publication'">
                    <legend class="px-1 text-sm font-bold text-ink"><i class="fa-solid fa-book mr-1 text-brand-dark" aria-hidden="true"></i> Publikacja</legend>
                    <p class="text-sm text-ink">Nad treścią wpisu pojawi się karta publikacji: okładka, dane i przycisk pobierania. Okładka jest już w karcie, więc zdjęcie wpisu możesz ukryć (układ „Bez zdjęcia”) albo dać grafikę poziomą.</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="td_pub_authors" class="{{ $lbl }}">Autorstwo</label>
                            <input type="text" id="td_pub_authors" name="type_data[pub_authors]" value="{{ $td['pub_authors'] ?? '' }}" placeholder="np. Alicja Bazan" class="{{ $inp }}">
                            <p class="mt-1 text-xs text-muted">Kilka osób oddziel przecinkami.</p>
                            @error('type_data.pub_authors') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="td_pub_publisher" class="{{ $lbl }}">Wydawca <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <input type="text" id="td_pub_publisher" name="type_data[pub_publisher]" value="{{ $td['pub_publisher'] ?? '' }}" placeholder="np. Fundacja Edukacji Empatii Rozwoju „FEER”" class="{{ $inp }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="td_pub_file_url" class="{{ $lbl }}">Plik do pobrania: adres</label>
                            <input type="text" id="td_pub_file_url" name="type_data[pub_file_url]" value="{{ $td['pub_file_url'] ?? '' }}" placeholder="https://… albo /storage/…" class="{{ $inp }}">
                            @error('type_data.pub_file_url') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="td_pub_file_label" class="{{ $lbl }}">Napis na przycisku <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <input type="text" id="td_pub_file_label" name="type_data[pub_file_label]" value="{{ $td['pub_file_label'] ?? '' }}" placeholder="Pobierz publikację" class="{{ $inp }}">
                        </div>
                        <div>
                            <label for="td_pub_format" class="{{ $lbl }}">Format i rozmiar pliku <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <input type="text" id="td_pub_format" name="type_data[pub_format]" value="{{ $td['pub_format'] ?? '' }}" placeholder="np. PDF, 2,7 MB" class="{{ $inp }}">
                        </div>
                        <div>
                            <label for="td_pub_cover" class="{{ $lbl }}">Okładka <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <input type="text" id="td_pub_cover" name="type_data[pub_cover]" value="{{ $td['pub_cover'] ?? '' }}" data-library-url data-library-alt="type_data[pub_cover_alt]" placeholder="/storage/… albo https://…" class="{{ $inp }}">
                            @error('type_data.pub_cover') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="td_pub_cover_alt" class="{{ $lbl }}">Opis okładki dla czytników ekranu</label>
                            <input type="text" id="td_pub_cover_alt" name="type_data[pub_cover_alt]" value="{{ $td['pub_cover_alt'] ?? '' }}" placeholder="np. Okładka poradnika: rysunek głowy z kolorowymi myślami" class="{{ $inp }}">
                        </div>
                        <div class="grid gap-4 sm:col-span-2 sm:grid-cols-3">
                            <div>
                                <label for="td_pub_year" class="{{ $lbl }}">Rok wydania</label>
                                <input type="number" id="td_pub_year" name="type_data[pub_year]" value="{{ $td['pub_year'] ?? '' }}" min="1900" max="2100" inputmode="numeric" class="{{ $inp }}">
                                @error('type_data.pub_year') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="td_pub_pages" class="{{ $lbl }}">Liczba stron</label>
                                <input type="number" id="td_pub_pages" name="type_data[pub_pages]" value="{{ $td['pub_pages'] ?? '' }}" min="1" inputmode="numeric" class="{{ $inp }}">
                                @error('type_data.pub_pages') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="td_pub_isbn" class="{{ $lbl }}">ISBN</label>
                                <input type="text" id="td_pub_isbn" name="type_data[pub_isbn]" value="{{ $td['pub_isbn'] ?? '' }}" placeholder="978-83-…" class="{{ $inp }}">
                                @error('type_data.pub_isbn') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="td_pub_etr_url" class="{{ $lbl }}">Wersja łatwa do czytania (ETR): adres <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <input type="text" id="td_pub_etr_url" name="type_data[pub_etr_url]" value="{{ $td['pub_etr_url'] ?? '' }}" placeholder="https://… albo /storage/…" class="{{ $inp }}">
                            @error('type_data.pub_etr_url') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="td_pub_lubimyczytac_url" class="{{ $lbl }}">Lubimyczytać: adres książki <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <input type="url" id="td_pub_lubimyczytac_url" name="type_data[pub_lubimyczytac_url]" value="{{ $td['pub_lubimyczytac_url'] ?? '' }}" placeholder="https://lubimyczytac.pl/ksiazka/…" class="{{ $inp }}">
                            @error('type_data.pub_lubimyczytac_url') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <p class="text-sm text-ink sm:col-span-2">Karty pracy i powiązane materiały {{ $news->exists ? 'dodasz niżej, w sekcji „Pliki do pobrania”' : 'dodasz po zapisaniu wpisu, w sekcji „Pliki do pobrania”' }}. Pokażą się na karcie publikacji.</p>
                        <label class="flex items-center gap-2 text-sm font-bold text-ink sm:col-span-2">
                            <input type="hidden" name="type_data[pub_free]" value="0">
                            <input type="checkbox" name="type_data[pub_free]" value="1" @checked(! empty($td['pub_free'])) class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                            Publikacja bezpłatna
                        </label>
                    </div>
                    @if ($news->exists && $siteSettings->isModuleEnabled('materials'))
                        @php $pubMaterial = \App\Models\EducationalMaterial::find($td['pub_material_id'] ?? null); @endphp
                        <div class="border-t border-gray-200 pt-4">
                            @if ($pubMaterial)
                                <a href="{{ route('admin.materialy-edukacyjne.edit', $pubMaterial) }}" class="inline-flex min-h-11 items-center gap-2 rounded-md bg-white px-4 text-sm font-bold text-brand-dark hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                    <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Otwórz w materiałach edukacyjnych
                                </a>
                            @elseif ($news->isPublication())
                                <button type="submit" form="news-to-materials" class="inline-flex min-h-11 items-center gap-2 rounded-md bg-white px-4 text-sm font-bold text-brand-dark hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                    <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Przenieś do materiałów edukacyjnych
                                </button>
                                <p class="mt-1 text-xs text-muted">Tworzy szkic materiału z tytułem, leadem i plikiem PDF. Wpis zostaje bez zmian. Najpierw zapisz zmiany we wpisie.</p>
                            @endif
                        </div>
                    @endif
                </fieldset>
            </div>

            <div class="space-y-5 p-6 rounded-md bg-white">
                <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Nagłówek i adres</h2>
            <div class="grid gap-5 sm:grid-cols-2">
@unless ($embedded)
                <div x-data="{
                    dupeItems: [],
                    dupeTimer: null,
                    checkDupe(val) {
                        clearTimeout(this.dupeTimer);
                        if (val.length < 4) { this.dupeItems = []; return; }
                        this.dupeTimer = setTimeout(() => {
                            fetch('{{ route('admin.newsy.sprawdz-duplikat') }}?title=' + encodeURIComponent(val) + '&exclude={{ $news->id ?? 0 }}')
                                .then(r => r.json())
                                .then(d => { this.dupeItems = d.found ? d.items : []; });
                        }, 600);
                    }
                }">
                    <label for="title" class="mb-1 block text-sm font-bold">Tytuł</label>
                    <input type="text" id="title" name="title" value="{{ old('title', $news->title) }}" required
                        @input="checkDupe($el.value)"
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    <template x-if="dupeItems.length > 0">
                        <div class="mt-2 rounded-md bg-amber-50 p-3" role="alert">
                            <p class="mb-1 text-xs font-bold text-amber-800">
                                <i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>Możliwe duplikaty:
                            </p>
                            <ul class="space-y-0.5">
                                <template x-for="item in dupeItems" :key="item">
                                    <li class="text-xs text-amber-700" x-text="item"></li>
                                </template>
                            </ul>
                        </div>
                    </template>
                </div>

@endunless
                <div>
                    <label for="slug" class="mb-1 block text-sm font-bold">Slug (adres URL)</label>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-muted">/aktualnosci/</span>
                        <input type="text" id="slug" name="slug" value="{{ old('slug', $news->slug) }}" placeholder="zostanie wygenerowany z tytułu"
                            class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    </div>
                    @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            @include('admin.partials.slug-redirect-note', ['model' => $news])
                </div>
            </div>

            </div>
@unless ($embedded)
            <div class="space-y-3 p-6 rounded-md bg-white">
                <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Treść</h2>
            <div>
                <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-sm font-bold">Treść</label>
                    @if ($news->exists && ! $news->hasLockedBlockContent() && \App\Models\SiteSetting::current()->isModuleEnabled('block_editor'))
                        <a href="{{ route('admin.edytor-blokowy.edit', ['news', $news->id]) }}"
                            class="inline-flex items-center gap-1.5 rounded border border-brand-dark px-3 py-1.5 text-xs font-bold text-brand-dark hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                            <i class="fa-solid fa-cubes" aria-hidden="true"></i> Otwórz w edytorze blokowym
                        </a>
                    @endif
                </div>
                @if ($news->hasLockedBlockContent())
                    @include('admin.partials.block-locked-content', ['editUrl' => route('admin.edytor-blokowy.edit', ['news', $news->id]), 'noun' => 'tej aktualności', 'html' => $news->content])
                @else
                @include('admin.partials.editor', ['name' => 'content', 'value' => old('content', $news->content), 'revisionable' => $news->exists ? ['type' => 'news', 'id' => $news->id] : null])
                @endif
                @error('content') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            </div>

@endunless
            <div class="space-y-5 p-6 rounded-md bg-white">
                <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Zdjęcie</h2>
            @php $hasUnsplash = (bool) config('services.unsplash.access_key'); @endphp
            <div x-data="imagePickerModal('{{ route('admin.multimedia.unsplash.search') }}')"
                 @keydown.escape.window="open && close()">

                {{-- ===== Podgląd + przycisk otwierający ===== --}}
                <p class="mb-1 text-sm font-bold">Zdjęcie</p>
                <div class="space-y-3">
                    {{-- Aktualnie zapisane zdjęcie (serwer) --}}
                    @if ($news->exists && $news->image_url)
                        <div x-show="!localPreview && !unsplashThumb && !libraryThumb && !deleteImage">
                            <img src="{{ $news->image_url }}" alt="{{ $news->image_alt ?: $news->title }}"
                                class="h-36 w-full rounded-lg border border-gray-200 object-cover">
                            @if ($news->image_width && $news->image_height)
                                <p class="mt-1 text-xs text-muted">Obecne: {{ $news->image_width }} × {{ $news->image_height }} px</p>
                            @endif
                            <button type="button" x-show="!localPreview && !unsplashThumb && !libraryThumb" @click="deleteImage = true"
                                class="mt-1 inline-flex items-center gap-1 text-xs font-bold text-red-600 hover:text-red-700">
                                <i class="fa-solid fa-trash" aria-hidden="true"></i> Usuń zdjęcie
                            </button>
                        </div>
                        <div x-show="deleteImage && !localPreview && !unsplashThumb && !libraryThumb" x-cloak
                            class="flex items-center justify-between rounded-md bg-red-50 px-3 py-2 text-sm">
                            <span class="text-red-700"><i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>Zdjęcie zostanie usunięte po zapisaniu.</span>
                            <button type="button" @click="deleteImage = false" class="text-xs font-bold text-red-600 underline hover:text-red-700">Cofnij</button>
                        </div>
                        <input type="hidden" name="delete_image" :value="deleteImage && !localPreview && !unsplashThumb && !libraryThumb ? '1' : '0'">
                    @endif

                    {{-- Podgląd nowo wybranego (Alpine) --}}
                    <div x-show="localPreview || unsplashThumb || libraryThumb" x-cloak class="relative">
                        <img :src="localPreview || unsplashThumb || libraryThumb" alt=""
                            class="h-36 w-full rounded-lg border border-gray-200 object-cover">
                        <button type="button" @click="clearImage()"
                            class="absolute right-2 top-2 rounded bg-black/60 px-2 py-1 text-xs font-bold text-white hover:bg-black/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            aria-label="Usuń wybrane zdjęcie">
                            <i class="fa-solid fa-xmark mr-1" aria-hidden="true"></i>Usuń
                        </button>
                        <p x-show="unsplashAuthor" class="mt-1 text-xs text-muted">Unsplash · autor: <span x-text="unsplashAuthor"></span></p>
                        <p id="image-dimensions-preview" class="mt-1 text-xs text-muted"></p>
                    </div>

                    <button type="button" @click="openModal()" data-modal-trigger
                        class="inline-flex items-center gap-2 rounded-md px-4 py-2 text-sm font-bold text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark bg-gray-100 hover:bg-brand-light">
                        <i class="fa-solid fa-image text-muted" aria-hidden="true"></i>
                        <span x-text="localPreview || unsplashThumb || libraryThumb || {{ $news->exists && $news->image_url ? 'true' : 'false' }} ? 'Zmień zdjęcie' : 'Wybierz zdjęcie'"></span>
                    </button>
                    @error('image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

                    {{-- Input file — w DOM dzięki x-show (nie x-if), niewidoczny, wciąż w formularzu --}}
                    <input type="file" id="image" name="image" accept="image/*"
                        class="absolute opacity-0 h-0 w-0 overflow-hidden" tabindex="-1" aria-hidden="true"
                        @change="onFileChange($event)">

                    {{-- Ukryte pola Unsplash --}}
                    <input type="hidden" name="unsplash_full_url" :value="unsplashFull">
                    <input type="hidden" name="unsplash_download_location" :value="unsplashDownloadLocation">
                    <input type="hidden" name="unsplash_author" :value="unsplashAuthor">
                    <input type="hidden" name="unsplash_alt" :value="unsplashAlt">
                    {{-- Ukryte pola biblioteki multimediów --}}
                    <input type="hidden" name="library_media_id" :value="libraryMediaId">
                    <input type="hidden" name="library_alt" :value="libraryAlt">
                </div>

                <div class="mt-4">
                    <label for="image_alt" class="mb-1 block text-sm font-bold">Opis alternatywny zdjęcia</label>
                    <input type="text" id="image_alt" name="image_alt" value="{{ old('image_alt', $news->image_alt) }}"
                        placeholder="np. Uczestnicy warsztatu przy laptopach w sali szkoleniowej"
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    <p class="mt-1 text-xs text-muted">Opisz, co przedstawia zdjęcie — czytają to osoby korzystające z czytników ekranu.</p>
                    @error('image_alt') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Punkt ogniskowy zdjęcia --}}
                @php $focalX = (int) old('image_focal_x', $news->image_focal_x ?? 50); $focalY = (int) old('image_focal_y', $news->image_focal_y ?? 50); @endphp
                <div class="mt-4" x-data="{
                    fx: {{ $focalX }},
                    fy: {{ $focalY }},
                    setPoint(event) {
                        const rect = event.currentTarget.getBoundingClientRect();
                        this.fx = Math.round((event.clientX - rect.left) / rect.width * 100);
                        this.fy = Math.round((event.clientY - rect.top) / rect.height * 100);
                    }
                }">
                    <p class="mb-1 text-sm font-bold">Punkt ogniskowy</p>
                    <p class="mb-2 text-xs text-muted">Kliknij na zdjęciu, by wskazać ważny punkt — zachowany przy przycinaniu do miniatur.</p>
                    @if ($news->exists && $news->image_url)
                        <div class="relative inline-block cursor-crosshair select-none overflow-hidden rounded-md bg-gray-50"
                             @click="setPoint($event)" title="Kliknij, by ustawić punkt ogniskowy">
                            <img src="{{ $news->image_url }}" alt="" draggable="false"
                                class="pointer-events-none block h-32 max-w-xs object-cover"
                                style="object-position: 50% 50%">
                            <div class="pointer-events-none absolute"
                                :style="'left:' + fx + '%;top:' + fy + '%;transform:translate(-50%,-50%)'">
                                <span class="flex h-5 w-5 items-center justify-center rounded-full border-2 border-white bg-brand/40 shadow ring-2 ring-brand-dark"
                                    aria-hidden="true"></span>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-muted">X: <strong x-text="fx"></strong>% / Y: <strong x-text="fy"></strong>%</p>
                    @else
                        <p class="text-xs italic text-muted">Dostępne po wgraniu i zapisaniu zdjęcia.</p>
                    @endif
                    <input type="hidden" name="image_focal_x" :value="fx">
                    <input type="hidden" name="image_focal_y" :value="fy">
                </div>

                {{-- Układ zdjęcia na stronie artykułu --}}
                <div class="mt-4">
                    <p class="mb-2 text-sm font-bold">Układ zdjęcia na stronie artykułu</p>
                    @php $currentLayout = old('article_layout', $news->article_layout ?? 'default'); @endphp
                    <div x-data="{ layout: '{{ $currentLayout }}' }"
                         class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5" role="radiogroup" aria-label="Układ zdjęcia">
                        @foreach (\App\Models\News::ARTICLE_LAYOUTS as $val => $opt)
                            {{-- Układ zablokowany w Ustawienia → Moduły znika z wyboru (bieżący zostaje widoczny). --}}
                            @continue($siteSettings->isOptionBlocked('news_layouts', $val) && $currentLayout !== $val)
                            <label @click="layout = '{{ $val }}'"
                                :class="layout === '{{ $val }}' ? 'border-brand-dark bg-brand/5 font-bold text-brand-dark' : 'border-gray-200 hover:border-gray-400'"
                                class="flex cursor-pointer flex-col items-center gap-1 rounded-lg border-2 p-3 text-center text-xs transition">
                                <input type="radio" name="article_layout" value="{{ $val }}"
                                    {{ $currentLayout === $val ? 'checked' : '' }}
                                    class="sr-only" @change="layout = '{{ $val }}'">
                                <i class="fa-solid {{ $opt['icon'] }} text-lg" aria-hidden="true"></i>
                                <span>{{ $opt['label'] }}</span>
                                <span class="text-muted font-normal leading-tight">{{ $opt['desc'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('article_layout') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- ============================= MODAL ============================= --}}
                <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4 sm:p-8" style="display:none">
                    <div class="fixed inset-0 bg-ink/60" @click="close()" aria-hidden="true"></div>

                    <div x-ref="dialog" role="dialog" aria-modal="true" aria-labelledby="img-modal-title"
                         @keydown.tab="trapTab($event)"
                         class="relative z-10 my-4 w-full max-w-2xl rounded-xl border border-gray-200 bg-white shadow-2xl">

                        {{-- Nagłówek --}}
                        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                            <h2 id="img-modal-title" class="text-lg font-bold text-ink">Wybierz zdjęcie</h2>
                            <button type="button" @click="close()"
                                class="rounded p-2 text-muted hover:bg-gray-100 hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span class="sr-only">Zamknij okno</span>
                            </button>
                        </div>

                        {{-- Zakładki --}}
                        <div class="flex gap-1 border-b border-gray-100 px-6" role="tablist" aria-label="Źródło zdjęcia">
                            <button type="button" role="tab" id="tab-file"
                                :aria-selected="tab === 'file'" :tabindex="tab === 'file' ? 0 : -1"
                                @click="tab = 'file'"
                                :class="tab === 'file' ? 'border-b-2 border-brand-dark text-brand-dark font-bold' : 'text-muted hover:text-ink'"
                                class="mr-6 py-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                <i class="fa-solid fa-upload mr-1" aria-hidden="true"></i> Plik z dysku
                            </button>
                            @if ($hasUnsplash)
                            <button type="button" role="tab" id="tab-unsplash"
                                :aria-selected="tab === 'unsplash'" :tabindex="tab === 'unsplash' ? 0 : -1"
                                @click="tab = 'unsplash'"
                                :class="tab === 'unsplash' ? 'border-b-2 border-brand-dark text-brand-dark font-bold' : 'text-muted hover:text-ink'"
                                class="py-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                <i class="fa-solid fa-camera-retro mr-1" aria-hidden="true"></i> Unsplash
                            </button>
                            @else
                            <span class="py-3 text-sm text-gray-300 cursor-not-allowed" title="Skonfiguruj UNSPLASH_ACCESS_KEY, aby odblokować">
                                <i class="fa-solid fa-camera-retro mr-1" aria-hidden="true"></i> Unsplash
                            </span>
                            @endif
                            <button type="button" role="tab" id="tab-library"
                                :aria-selected="tab === 'library'" :tabindex="tab === 'library' ? 0 : -1"
                                aria-controls="tabpanel-library"
                                @click="tab = 'library'; !libraryLoaded && loadLibrary()"
                                :class="tab === 'library' ? 'border-b-2 border-brand-dark text-brand-dark font-bold' : 'text-muted hover:text-ink'"
                                class="ml-4 py-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                <i class="fa-solid fa-photo-film mr-1" aria-hidden="true"></i> Biblioteka
                            </button>
                        </div>

                        <div class="p-6">
                            {{-- Tab: Plik z dysku --}}
                            <div x-show="tab === 'file'" role="tabpanel" aria-labelledby="tab-file" class="space-y-4">
                                <div x-show="!cropMode">
                                    <p class="mb-3 text-sm text-muted">Kliknij poniżej, aby wybrać zdjęcie z komputera. JPG, PNG, WebP, max 2 MB.</p>
                                    <p class="mb-3 text-xs text-muted"><i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>System automatycznie konwertuje przesłane zdjęcia do formatu WebP.</p>
                                    <button type="button"
                                        @click="$el.closest('[x-data]').querySelector('#image').click()"
                                        class="inline-flex items-center gap-2 rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                                        <i class="fa-solid fa-folder-open" aria-hidden="true"></i> Wybierz plik
                                    </button>
                                    <span x-show="fileName && !cropMode" x-cloak x-text="fileName" class="ml-3 text-sm text-muted"></span>
                                </div>

                                {{-- Podgląd po wyborze / po kadrowaniu --}}
                                <div x-show="localPreview && !cropMode" x-cloak>
                                    <img :src="localPreview" alt="" class="max-h-64 w-full rounded-lg border border-gray-200 object-contain bg-gray-50">
                                    <p x-text="fileDimensions" class="mt-1 text-xs text-muted"></p>
                                </div>

                                {{-- Kadrowanie --}}
                                <div x-show="cropMode" x-cloak class="space-y-3">
                                    <p class="text-sm font-medium text-ink">Zaznacz obszar do zachowania</p>
                                    <p class="text-xs text-muted">Przeciągnij ramkę lub jej narożniki, aby wybrać kadr.</p>
                                    <div class="rounded-md bg-gray-50" style="max-height:320px;">
                                        <img :src="cropImgSrc" data-crop-img alt="" style="display:block;max-width:100%;max-height:320px;">
                                    </div>
                                    <div class="flex gap-2 pt-1">
                                        <button type="button" @click="confirmCrop()"
                                            class="inline-flex items-center gap-2 rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                            <i class="fa-solid fa-crop-simple" aria-hidden="true"></i> Przytnij
                                        </button>
                                        <button type="button" @click="skipCrop()"
                                            class="rounded-md px-4 py-2 text-sm font-bold text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark bg-gray-100 hover:bg-brand-light">
                                            Pomiń kadrowanie
                                        </button>
                                    </div>
                                </div>

                                <div x-show="!cropMode" class="flex gap-3 border-t border-gray-100 pt-4">
                                    <button type="button" @click="close()" :disabled="!localPreview"
                                        :class="localPreview ? 'bg-brand-dark hover:bg-ink cursor-pointer' : 'bg-gray-200 text-gray-400 cursor-not-allowed'"
                                        class="rounded px-5 py-2 text-sm font-bold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                        Wstaw
                                    </button>
                                    <button type="button" @click="close()" class="text-sm text-muted hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark rounded px-2">Anuluj</button>
                                </div>
                            </div>

                            {{-- Tab: Unsplash --}}
                            @if ($hasUnsplash)
                            <div x-show="tab === 'unsplash'" role="tabpanel" aria-labelledby="tab-unsplash" class="space-y-4">
                                <div class="flex gap-2">
                                    <label for="unsplash-query" class="sr-only">Szukaj w Unsplash</label>
                                    <input type="text" id="unsplash-query" x-model="query"
                                        @keydown.enter.prevent="search()"
                                        placeholder="Szukaj zdjęć, np. edukacja, warsztaty, sport…"
                                        class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                    <button type="button" @click="search()" :disabled="loading"
                                        class="flex-none rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                        <span x-show="!loading">Szukaj</span>
                                        <span x-show="loading" x-cloak aria-live="polite">…</span>
                                    </button>
                                </div>

                                <p x-show="error" x-cloak x-text="error" class="text-xs text-red-600" role="alert"></p>

                                <div x-show="results.length" x-cloak
                                    class="grid max-h-72 grid-cols-3 gap-2 overflow-y-auto sm:grid-cols-4"
                                    role="list" aria-label="Wyniki wyszukiwania Unsplash">
                                    <template x-for="photo in results" :key="photo.id">
                                        <button type="button" @click="pickUnsplash(photo)" role="listitem"
                                            :aria-pressed="unsplashSelected && unsplashSelected.id === photo.id"
                                            :class="unsplashSelected && unsplashSelected.id === photo.id ? 'border-brand-dark ring-1 ring-brand-dark' : 'border-transparent hover:border-gray-300'"
                                            class="relative overflow-hidden rounded border-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                            <img :src="photo.thumb_url" :alt="'Zdjęcie autora ' + photo.author_name" class="h-20 w-full object-cover">
                                            <span class="absolute inset-x-0 bottom-0 truncate bg-black/60 px-1 py-0.5 text-[10px] text-white" x-text="photo.author_name"></span>
                                            <span x-show="unsplashSelected && unsplashSelected.id === photo.id"
                                                class="absolute right-1 top-1 flex h-5 w-5 items-center justify-center rounded-full bg-brand-dark text-white" aria-hidden="true">
                                                <i class="fa-solid fa-check text-[10px]"></i>
                                            </span>
                                        </button>
                                    </template>
                                </div>

                                <div x-show="unsplashSelected" x-cloak
                                    class="flex items-center gap-3 rounded-md bg-brand-light p-3">
                                    <img :src="unsplashSelected?.thumb_url" alt="" class="h-12 w-16 flex-none rounded object-cover">
                                    <div class="min-w-0 text-xs">
                                        <p class="font-bold text-ink">Wybrano</p>
                                        <p class="text-muted">Autor: <span x-text="unsplashSelected?.author_name"></span></p>
                                    </div>
                                    <button type="button" @click="unsplashSelected = null"
                                        class="ml-auto text-xs font-bold text-red-600 hover:text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 rounded px-1">
                                        Wyczyść
                                    </button>
                                </div>

                                <div class="flex gap-3 border-t border-gray-100 pt-4">
                                    <button type="button" @click="confirmUnsplash()" :disabled="!unsplashSelected"
                                        :class="unsplashSelected ? 'bg-brand-dark hover:bg-ink cursor-pointer' : 'bg-gray-200 text-gray-400 cursor-not-allowed'"
                                        class="rounded px-5 py-2 text-sm font-bold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                        Wstaw
                                    </button>
                                    <button type="button" @click="close()" class="text-sm text-muted hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark rounded px-2">Anuluj</button>
                                </div>
                            </div>
                            @endif

                            {{-- Tab: Biblioteka multimediów --}}
                            <div id="tabpanel-library" x-show="tab === 'library'" role="tabpanel" aria-labelledby="tab-library" class="space-y-4">

                                <div x-show="libraryLoading" class="flex justify-center py-10">
                                    <span class="text-sm text-muted" aria-live="polite" aria-busy="true">Ładowanie biblioteki…</span>
                                </div>

                                <template x-if="!libraryLoading && libraryResults.length === 0">
                                    <p class="py-6 text-center text-sm text-muted">
                                        Brak zdjęć w bibliotece multimediów.
                                        <a href="{{ route('admin.multimedia.index') }}" target="_blank" rel="noopener"
                                            class="font-bold text-brand-dark hover:text-ink">Otwórz bibliotekę</a>
                                    </p>
                                </template>

                                <template x-if="!libraryLoading && libraryResults.length > 0">
                                    <div class="space-y-3">
                                        <div>
                                            <label for="lib-search" class="sr-only">Filtruj zdjęcia biblioteki</label>
                                            <input type="text" id="lib-search" x-model="librarySearch"
                                                placeholder="Filtruj po nazwie lub opisie…"
                                                class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                        </div>
                                        <div class="grid max-h-72 grid-cols-3 gap-2 overflow-y-auto sm:grid-cols-4"
                                            role="list" aria-label="Zdjęcia z biblioteki multimediów">
                                            <template x-for="img in libraryResults.filter(i => !librarySearch.trim() || (i.file_name + ' ' + (i.alt || '')).toLowerCase().includes(librarySearch.toLowerCase()))" :key="img.id">
                                                <button type="button" @click="pickLibrary(img)" role="listitem"
                                                    :aria-pressed="librarySelected && librarySelected.id === img.id"
                                                    :aria-label="'Wybierz: ' + (img.alt || img.file_name)"
                                                    :class="librarySelected && librarySelected.id === img.id ? 'border-brand-dark ring-1 ring-brand-dark' : 'border-transparent hover:border-gray-300'"
                                                    class="relative overflow-hidden rounded border-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"
                                                    :title="img.alt || img.file_name">
                                                    <img :src="img.url" :alt="img.alt || img.file_name" class="h-20 w-full object-cover">
                                                    <span x-show="librarySelected && librarySelected.id === img.id"
                                                        class="absolute right-1 top-1 flex h-5 w-5 items-center justify-center rounded-full bg-brand-dark text-white" aria-hidden="true">
                                                        <i class="fa-solid fa-check text-[10px]"></i>
                                                    </span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <div x-show="librarySelected" x-cloak
                                    class="flex items-center gap-3 rounded-md bg-brand-light p-3">
                                    <img :src="librarySelected?.url" alt="" class="h-12 w-16 flex-none rounded object-cover">
                                    <div class="min-w-0 text-xs">
                                        <p class="font-bold text-ink">Wybrano</p>
                                        <p class="truncate text-muted" x-text="librarySelected?.alt || librarySelected?.file_name"></p>
                                    </div>
                                    <button type="button" @click="librarySelected = null"
                                        class="ml-auto rounded px-1 text-xs font-bold text-red-600 hover:text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                        Wyczyść
                                    </button>
                                </div>

                                <div class="flex gap-3 border-t border-gray-100 pt-4">
                                    <button type="button" @click="confirmLibrary()" :disabled="!librarySelected"
                                        :class="librarySelected ? 'bg-brand-dark hover:bg-ink cursor-pointer' : 'bg-gray-200 text-gray-400 cursor-not-allowed'"
                                        class="rounded px-5 py-2 text-sm font-bold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                        Wstaw
                                    </button>
                                    <button type="button" @click="close()" class="rounded px-2 text-sm text-muted hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">Anuluj</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div>
            <div class="space-y-5 p-6 rounded-md bg-white">
                <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Kolorystyka strony</h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="audience" class="mb-1 block text-sm font-bold">Grupa docelowa (kolorystyka)</label>
                            <select id="audience" name="audience" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                                @foreach ($siteSettings->audienceOptions() as $value => $label)
                                    <option value="{{ $value }}" {{ old('audience', $news->audience ?? 'brand') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-muted">Zmienia kolorystykę strony aktualności na kolor wybranej submarki (Ustawienia → Kolory).</p>
                            @error('audience') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="accent_color_text" class="mb-1 block text-sm font-bold">Własny kolor akcentu <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <div class="flex flex-wrap items-center gap-3">
                                <input type="color" id="accent_color_picker" value="{{ old('accent_color', $news->accent_color ?: '#1e6dff') }}"
                                    oninput="document.getElementById('accent_color_text').value = this.value"
                                    class="h-10 w-16 rounded border-gray-500" aria-label="Wybierz własny kolor akcentu">
                                <input type="text" id="accent_color_text" name="accent_color" value="{{ old('accent_color', $news->accent_color) }}"
                                    placeholder="np. #0d7d4d — puste = jak obok"
                                    oninput="if (/^#[0-9a-fA-F]{6}$/.test(this.value)) document.getElementById('accent_color_picker').value = this.value"
                                    class="w-48 rounded border-gray-500 font-mono text-sm focus:border-brand-dark focus:ring-brand-dark">
                            </div>
                            <p class="mt-1 text-xs text-muted">Nadpisuje kolorystykę tej strony dowolnym kolorem (ma pierwszeństwo przed grupą docelową obok). Zbyt jasny kolor zostanie przyciemniony przy zapisie (kontrast WCAG). Puste = kolor z grupy docelowej.</p>
                            @error('accent_color') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
            </div>

            <details class="pe-section rounded-md bg-white" data-pe-section="seo" @if ($tabErrors['seo'] ?? false) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-base font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span>SEO i udostępnianie</span>
                    <i class="fa-solid fa-chevron-down text-sm text-muted transition-transform" aria-hidden="true"></i>
                </summary>
                <div class="border-t border-gray-100 p-4">
        @include('admin.partials.seo-fields', ['model' => $news, 'hideMetaDescription' => $embedded])
                </div>
            </details>
        </div>

        {{-- ============ PRAWA KOLUMNA: publikacja, dostępność treści, kategoryzacja ============ --}}
        <aside class="space-y-4 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto lg:pb-1" aria-label="Publikacja i kategoryzacja aktualności">
            <div class="space-y-4 rounded-md bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-widest text-muted">Publikacja</h2>
@unless ($embedded)
                <div>
                <div>
                    <label for="published_at" class="mb-1 block text-sm font-bold">Opublikowano od</label>
                    <input type="datetime-local" id="published_at" name="published_at"
                        value="{{ old('published_at', optional($news->published_at ?? now())->format('Y-m-d\TH:i')) }}" required
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    @error('published_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    @php
                        $quickDates = [
                            'Teraz' => now(),
                            'Jutro 9:00' => now()->addDay()->setTime(9, 0),
                            'Poniedziałek 9:00' => now()->next(\Carbon\CarbonInterface::MONDAY)->setTime(9, 0),
                        ];
                    @endphp
                    <div class="mt-2 flex flex-wrap gap-1.5" role="group" aria-label="Szybkie ustawienie daty publikacji">
                        @foreach ($quickDates as $qLabel => $qDate)
                            <button type="button" data-quick-date="{{ $qDate->format('Y-m-d\TH:i') }}"
                                class="inline-flex min-h-9 items-center rounded-md bg-gray-100 px-2.5 text-xs font-bold text-ink hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">{{ $qLabel }}</button>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-muted" data-quick-date-note aria-live="polite"></p>
                    <script>
                        document.querySelectorAll('[data-quick-date]').forEach((btn) => btn.addEventListener('click', () => {
                            const input = document.getElementById('published_at');
                            input.value = btn.dataset.quickDate;
                            const pub = document.querySelector('#news-form input[name="is_published"][type="checkbox"]');
                            if (pub) pub.checked = true;
                            input.dispatchEvent(new Event('change', { bubbles: true }));
                            document.querySelector('[data-quick-date-note]').textContent = 'Ustawiono: ' + btn.textContent.trim() + '. Zapisz, żeby zaplanować.';
                        }));
                    </script>
                </div>
                </div>
@endunless
                @include('admin.partials.unpublish-field', ['model' => $news])
                @include('admin.partials.expiry-fields', ['model' => $news, 'dateHelp' => 'Np. koniec naboru albo konkursu; dla komunikatu wymagane. Czas polski.'])
            <fieldset class="p-4 rounded-md bg-gray-50">
                <legend class="px-1 text-sm font-bold text-ink">Status publikacji</legend>
                <div class="space-y-3">
@unless ($embedded)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_published" value="1" {{ old('is_published', $news->is_published ?? true) ? 'checked' : '' }}
                            class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                        <span class="text-sm font-bold">Opublikowany</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_archived" value="1" {{ old('is_archived', $news->is_archived ?? false) ? 'checked' : '' }}
                            class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                        <span class="flex items-center gap-1 text-sm font-bold"><i class="fa-solid fa-clock-rotate-left text-muted" aria-hidden="true"></i> Treść archiwalna</span>
                    </label>
@endunless
                    @if ($news->exists)
                        <label class="flex items-center gap-2">
                            <input type="hidden" name="is_clone" value="0">
                            <input type="checkbox" name="is_clone" value="1" {{ old('is_clone', $news->is_clone ?? false) ? 'checked' : '' }}
                                class="rounded border-gray-500 text-amber-500 focus:ring-amber-400">
                            <span class="flex items-center gap-1 text-sm font-bold"><i class="fa-solid fa-copy text-amber-500" aria-hidden="true"></i> Kopia</span>
                        </label>
                    @endif
                </div>
            </fieldset>
            @if (\App\Models\News::hasPinColumns())
            <fieldset class="p-4 rounded-md bg-gray-50" x-data="{ pinned: {{ old('is_pinned', $news->is_pinned ?? false) ? 'true' : 'false' }} }">
                <legend class="px-1 text-sm font-bold text-ink">Na liście aktualności</legend>
                <div class="space-y-3">
                    <label class="flex items-start gap-2">
                        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $news->is_featured ?? false) ? 'checked' : '' }}
                            class="mt-0.5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark" aria-describedby="is_featured_hint">
                        <span>
                            <span class="flex items-center gap-1 text-sm font-bold"><i class="fa-solid fa-star text-brand-dark" aria-hidden="true"></i> Wyróżniona</span>
                            <span id="is_featured_hint" class="block text-xs text-muted">Duży wpis nad listą. Wyróżniona może być jedna — ta zdejmie wyróżnienie z poprzedniej.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" name="is_pinned" value="1" x-model="pinned" {{ old('is_pinned', $news->is_pinned ?? false) ? 'checked' : '' }}
                            class="mt-0.5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark" aria-describedby="is_pinned_hint">
                        <span>
                            <span class="flex items-center gap-1 text-sm font-bold"><i class="fa-solid fa-thumbtack text-brand-dark" aria-hidden="true"></i> Przypięta na górze</span>
                            <span id="is_pinned_hint" class="block text-xs text-muted">Stoi przed nowszymi wpisami.</span>
                        </span>
                    </label>
                    <div x-show="pinned" x-cloak>
                        <label for="pinned_until" class="mb-1 block text-sm font-bold">Przypięta do <span class="font-normal text-muted">(opcjonalnie)</span></label>
                        <input type="datetime-local" id="pinned_until" name="pinned_until"
                            value="{{ old('pinned_until', optional($news->pinned_until)->format('Y-m-d\TH:i')) }}"
                            class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark" aria-describedby="pinned_until_hint">
                        <p id="pinned_until_hint" class="mt-1 text-xs text-muted">Puste = do odpięcia ręcznie. Po tej dacie wpis wraca na swoje miejsce.</p>
                        @error('pinned_until') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>
            @endif

@unless ($embedded)
                <div class="space-y-2 border-t border-gray-100 pt-4">
                    <button type="submit" name="after" value="stay" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md bg-brand-dark px-4 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Zapisz</button>
                    <button type="submit" name="after" value="close" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md bg-gray-100 px-4 text-sm font-bold text-ink hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"><i class="fa-solid fa-check" aria-hidden="true"></i> Zapisz i zamknij</button>
                    <button type="submit" name="after" value="draft" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md px-4 text-sm font-bold text-ink underline underline-offset-4 hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"><i class="fa-solid fa-pen-ruler" aria-hidden="true"></i> Zapisz wersję roboczą</button>
                    <p class="text-xs text-muted">Wersja robocza nie jest widoczna publicznie — opublikujesz ją później.</p>
                </div>
@endunless
            </div>

            @unless ($embedded)
            @include('admin.news._publish-checklist')
            @include('admin.content-a11y.panel', ['html' => old('content', $news->content), 'formId' => 'news-form'])
            @endunless

            <div class="space-y-5 rounded-md bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Kategoria i działanie</h2>
            @php $categoryColor = optional($newsCategories->firstWhere('id', old('news_category_id', $news->news_category_id)))->badgeColor(); @endphp
            <div class="space-y-5">
                <div>
                    <label for="news_category_id" class="mb-1 block text-sm font-bold">Kategoria</label>
                    <div class="flex items-center gap-2">
                        <span id="category-color-preview" @class(['h-5 w-5 flex-none rounded-full ring-1 ring-gray-900/10', 'hidden' => empty($categoryColor)])
                            style="background-color: {{ $categoryColor }}" aria-hidden="true"></span>
                        <select id="news_category_id" name="news_category_id" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                            <option value="">— brak —</option>
                            @foreach ($newsCategories as $category)
                                <option value="{{ $category->id }}" data-color="{{ $category->badgeColor() }}" {{ (int) old('news_category_id', $news->news_category_id) === $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('news_category_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-muted">
                        @if ($newsCategories->isEmpty())Nie ma jeszcze żadnych kategorii. @endif
                        <a href="{{ route('admin.kategorie-newsow.index') }}" target="_blank" rel="noopener" class="font-bold text-ink underline underline-offset-2 hover:text-brand-dark">Zarządzaj kategoriami aktualności<span class="sr-only"> (otwiera się w nowej karcie)</span></a>
                    </p>
                </div>

                <div>
                    <label for="project_id" class="mb-1 block text-sm font-bold">Działanie <span class="font-normal text-muted">(opcjonalnie)</span></label>
                    <select id="project_id" name="project_id" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                        <option value="">— brak —</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" {{ (int) old('project_id', $news->project_id) === $project->id ? 'selected' : '' }}>
                                {{ $project->title }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-muted">News pojawi się jako aktualność na stronie tego projektu.</p>
                    @error('project_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

            </div>
            </div>
            <div class="space-y-5 rounded-md bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Opis i tagi</h2>
                    <div class="space-y-5">
                        <div>
                            <label for="excerpt" class="mb-1 block text-sm font-bold">Krótki opis</label>
                            <input type="text" id="excerpt" name="excerpt" value="{{ old('excerpt', $news->excerpt) }}" maxlength="255"
                                x-data="{ n: {{ mb_strlen((string) old('excerpt', $news->excerpt)) }} }" @input="n = $el.value.length" aria-describedby="excerpt_count"
                                x-effect="document.getElementById('excerpt_count').textContent = n + '/255 znaków' + (n > 200 ? ' — na liście może się uciąć' : '')"
                                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                            <p id="excerpt_count" class="mt-1 text-xs text-muted">{{ mb_strlen((string) old('excerpt', $news->excerpt)) }}/255 znaków</p>
                            @error('excerpt') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="tags" class="mb-1 block text-sm font-bold">Tagi <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <input type="text" id="tags" name="tags"
                                value="{{ old('tags', $news->relationLoaded('tags') ? $news->tags->pluck('name')->implode(', ') : '') }}"
                                placeholder="np. dostępność, wcag, audyt"
                                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                            <p class="mt-1 text-xs text-muted">Oddziel tagi przecinkami. Nowe tagi zostaną utworzone automatycznie.</p>
                        </div>
                    </div>

            </div>
        </aside>
    </form>
    @if ($news->exists && $news->isPublication() && $siteSettings->isModuleEnabled('materials'))
        <form id="news-to-materials" method="POST" action="{{ route('admin.newsy.do-materialow', $news) }}" class="hidden">@csrf</form>
    @endif
        </div>

        @if ($news->exists)
            <div class="mt-6 space-y-6 lg:pr-[22.5rem]">
            <details class="pe-section rounded-md bg-white" data-pe-section="etr">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-base font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span>Wersja łatwa do czytania (ETR) @if ($news->etr?->is_enabled)<span class="font-normal text-muted">— włączona</span>@endif</span>
                    <i class="fa-solid fa-chevron-down text-sm text-muted transition-transform" aria-hidden="true"></i>
                </summary>
                <div class="border-t border-gray-100 p-4">
                @php $etrModel = $news->etr; @endphp
                <div class="mb-4 rounded-md bg-brand-light p-4 text-sm text-ink">
                    <strong>Wersja ETR (łatwa do czytania)</strong> — uproszczony tekst dla osób z trudnościami w czytaniu.
                    Gdy włączysz ETR, na stronie artykułu pojawi się przycisk pozwalający przełączyć się na prostszą wersję.
                    <a href="{{ route('etr.about') }}" target="_blank" class="ml-1 underline hover:text-sky-900">Co to jest ETR? →</a>
                </div>

                <form method="POST" action="{{ route('admin.etr.update', ['type' => 'news', 'id' => $news->id]) }}"
                    class="space-y-5">
                    @csrf @method('PUT')

                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_enabled" value="1"
                            {{ old('is_enabled', $etrModel?->is_enabled ?? false) ? 'checked' : '' }}
                            class="rounded border-gray-500 text-sky-600 focus:ring-sky-500">
                        <span class="font-bold text-ink">Włącz wersję ETR dla tego artykułu</span>
                    </label>

                    <div>
                        <label for="etr_title" class="mb-1 block text-sm font-bold">Tytuł (uproszczony) <span class="font-normal text-muted">— opcjonalny, zastąpi oryginalny tytuł w widoku ETR</span></label>
                        <input type="text" id="etr_title" name="etr_title"
                            value="{{ old('etr_title', $etrModel?->etr_title) }}"
                            placeholder="{{ $news->title }}"
                            class="w-full rounded border-gray-500 focus:border-sky-500 focus:ring-sky-500">
                    </div>

                    <div>
                        <label for="etr_summary" class="mb-1 block text-sm font-bold">Wstęp <span class="font-normal text-muted">— 1–3 zdania prostym językiem</span></label>
                        <textarea id="etr_summary" name="etr_summary" rows="3"
                            placeholder="Krótkie, proste wyjaśnienie o czym jest ten artykuł."
                            class="w-full rounded border-gray-500 focus:border-sky-500 focus:ring-sky-500">{{ old('etr_summary', $etrModel?->etr_summary) }}</textarea>
                    </div>

                    <div>
                        <label for="etr_content" class="mb-1 block text-sm font-bold">Treść ETR <span class="font-normal text-muted">— prosty tekst, jedno zdanie w akapicie</span></label>
                        <textarea id="etr_content" name="etr_content" rows="12"
                            placeholder="Pisz prostymi słowami.&#10;&#10;Krótkie zdania.&#10;&#10;Jedna myśl — jeden akapit."
                            class="w-full rounded border-gray-500 font-mono text-sm focus:border-sky-500 focus:ring-sky-500">{{ old('etr_content', $etrModel?->etr_content) }}</textarea>
                        <p class="mt-1 text-xs text-muted">Puste wiersze tworzą nowe akapity. Nie używaj formatowania HTML.</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" class="rounded bg-sky-600 px-5 py-2 text-sm font-bold text-white hover:bg-sky-700">Zapisz ETR</button>
                        @if ($etrModel)
                            <form method="POST" action="{{ route('admin.etr.destroy', ['type' => 'news', 'id' => $news->id]) }}"
                                onsubmit="return confirm('Usuń całą wersję ETR tego artykułu?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-sm font-bold text-red-600 hover:text-red-700">Usuń ETR</button>
                            </form>
                        @endif
                    </div>
                </form>
                </div>
            </details>
            @include('admin.partials.pjm-section', ['model' => $news, 'type' => 'news'])
            <details id="pliki-do-pobrania" class="pe-section rounded-md bg-white" data-pe-section="pliki">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-base font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span>Pliki do pobrania @if ($news->attachments->isNotEmpty())<span class="font-normal text-muted">({{ $news->attachments->count() }})</span>@endif</span>
                    <i class="fa-solid fa-chevron-down text-sm text-muted transition-transform" aria-hidden="true"></i>
                </summary>
                <div class="border-t border-gray-100 p-4">
                @include('admin.partials.attachments', [
                    'attachments' => $news->attachments,
                    'storeRoute' => route('admin.newsy.pliki.store', $news),
                ])
                </div>
            </details>
            </div>
        @endif
    </div>

    <script>
        (function () {
            // Zwijane sekcje (SEO, ETR, pliki): przy błędzie walidacji sekcja z błędem otwiera się sama.
            const hasErrors = @json($errors->any());
            if (location.hash === '#pliki-do-pobrania') {
                const files = document.getElementById('pliki-do-pobrania');
                if (files) { files.open = true; files.scrollIntoView(); }
            }
            document.querySelectorAll('.pe-section').forEach(function (section) {
                if (hasErrors && section.querySelector('p.text-red-600, p.text-red-700')) section.open = true;
            });
        })();

        document.getElementById('news_category_id').addEventListener('change', function (event) {
            const color = event.target.selectedOptions[0].dataset.color || '';
            const preview = document.getElementById('category-color-preview');
            preview.style.backgroundColor = color;
            preview.classList.toggle('hidden', color === '');
        });

        // Modal wyboru zdjęcia: zakładka „Plik z dysku" + zakładka „Unsplash".
        window.imagePickerModal = (searchUrl) => ({
            open: false,
            tab: 'file',
            deleteImage: false,
            // Plik z dysku
            localPreview: null,
            fileName: '',
            fileDimensions: '',
            // Kadrowanie
            cropMode: false,
            cropImgSrc: '',
            cropperInstance: null,
            pendingFile: null,
            // Unsplash
            query: '',
            results: [],
            loading: false,
            error: '',
            unsplashSelected: null,
            unsplashThumb: '',
            unsplashAuthor: '',
            unsplashFull: '',
            unsplashDownloadLocation: '',
            unsplashAlt: '',
            // Biblioteka multimediów
            libraryResults: [],
            libraryLoaded: false,
            libraryLoading: false,
            librarySearch: '',
            librarySelected: null,
            libraryThumb: '',
            libraryMediaId: '',
            libraryAlt: '',

            openModal() {
                this.open = true;
                this.$nextTick(() => {
                    const sel = 'button:not([disabled]), input:not([disabled])';
                    const first = Array.from(this.$refs.dialog.querySelectorAll(sel))
                        .find(el => el.offsetParent !== null);
                    if (first) first.focus();
                });
            },

            close() {
                this.open = false;
                this.$nextTick(() => this.$el.querySelector('[data-modal-trigger]')?.focus());
            },

            trapTab(event) {
                const sel = 'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';
                const items = Array.from(this.$refs.dialog.querySelectorAll(sel))
                    .filter(el => el.offsetParent !== null);
                if (!items.length) return;
                if (event.shiftKey && document.activeElement === items[0]) {
                    event.preventDefault(); items[items.length - 1].focus();
                } else if (!event.shiftKey && document.activeElement === items[items.length - 1]) {
                    event.preventDefault(); items[0].focus();
                }
            },

            onFileChange(event) {
                const file = event.target.files?.[0];
                if (!file) { this.localPreview = null; this.fileName = ''; return; }
                this.fileName = file.name;
                this.unsplashSelected = null; this.unsplashThumb = ''; this.unsplashFull = '';
                this.unsplashDownloadLocation = ''; this.unsplashAlt = ''; this.unsplashAuthor = '';
                this.librarySelected = null; this.libraryThumb = ''; this.libraryMediaId = ''; this.libraryAlt = '';
                if (!file.type.startsWith('image/')) { this.localPreview = null; return; }
                this.pendingFile = file;
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.cropImgSrc = e.target.result;
                    this.cropMode = true;
                    this.$nextTick(() => this._initCropper());
                };
                reader.readAsDataURL(file);
            },

            _initCropper() {
                const img = this.$el.querySelector('[data-crop-img]');
                if (!img) return;
                const init = () => {
                    if (this.cropperInstance) { this.cropperInstance.destroy(); this.cropperInstance = null; }
                    this.cropperInstance = new Cropper(img, {
                        viewMode: 1,
                        autoCropArea: 1,
                        responsive: true,
                        checkOrientation: false,
                    });
                };
                init();
            },

            confirmCrop() {
                if (!this.cropperInstance) return;
                const mime = this.pendingFile?.type === 'image/png' ? 'image/png' : 'image/jpeg';
                const ext  = mime === 'image/png' ? 'png' : 'jpg';
                const canvas = this.cropperInstance.getCroppedCanvas({ maxWidth: 2400, maxHeight: 2400 });
                canvas.toBlob((blob) => {
                    if (!blob) { this.skipCrop(); return; }
                    const croppedFile = new File([blob], `cropped.${ext}`, { type: mime });
                    const fi = this.$el.querySelector('#image');
                    if (fi && window.DataTransfer) {
                        const dt = new DataTransfer();
                        dt.items.add(croppedFile);
                        fi.files = dt.files;
                    }
                    this.localPreview = URL.createObjectURL(blob);
                    const tmp = new Image();
                    tmp.onload = () => { this.fileDimensions = `Wymiary po kadrowaniu: ${tmp.naturalWidth} × ${tmp.naturalHeight} px`; };
                    tmp.src = this.localPreview;
                    this._destroyCropper();
                }, mime, 0.92);
            },

            skipCrop() {
                const file = this.pendingFile;
                this._destroyCropper();
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (e) => { this.localPreview = e.target.result; };
                reader.readAsDataURL(file);
                const url = URL.createObjectURL(file);
                const tmp = new Image();
                tmp.onload = () => { this.fileDimensions = `Wymiary: ${tmp.naturalWidth} × ${tmp.naturalHeight} px`; URL.revokeObjectURL(url); };
                tmp.src = url;
            },

            _destroyCropper() {
                if (this.cropperInstance) { this.cropperInstance.destroy(); this.cropperInstance = null; }
                this.cropMode = false;
                this.cropImgSrc = '';
                this.pendingFile = null;
            },

            clearImage() {
                this._destroyCropper();
                this.localPreview = null; this.fileName = ''; this.fileDimensions = '';
                const fi = this.$el.querySelector('#image');
                if (fi) fi.value = '';
                this.unsplashSelected = null; this.unsplashThumb = ''; this.unsplashAuthor = '';
                this.unsplashFull = ''; this.unsplashDownloadLocation = ''; this.unsplashAlt = '';
                this.librarySelected = null; this.libraryThumb = ''; this.libraryMediaId = ''; this.libraryAlt = '';
            },

            async search() {
                if (!this.query.trim()) return;
                this.loading = true; this.error = ''; this.results = [];
                try {
                    const r = await fetch(`${searchUrl}?q=${encodeURIComponent(this.query)}`, { headers: { 'Accept': 'application/json' } });
                    if (!r.ok) { this.error = r.status === 501 ? 'Integracja z Unsplash nie jest skonfigurowana.' : 'Nie udało się pobrać wyników.'; return; }
                    const data = await r.json();
                    this.results = data;
                    if (!data.length) this.error = 'Brak wyników dla tego zapytania.';
                } catch { this.error = 'Błąd połączenia z Unsplash.'; }
                finally { this.loading = false; }
            },

            pickUnsplash(photo) {
                this.unsplashSelected = photo;
                this.localPreview = null; this.fileName = '';
                const fi = this.$el.querySelector('#image');
                if (fi) fi.value = '';
                this.librarySelected = null;
            },

            confirmUnsplash() {
                if (!this.unsplashSelected) return;
                this.unsplashThumb = this.unsplashSelected.thumb_url;
                this.unsplashAuthor = this.unsplashSelected.author_name;
                this.unsplashFull = this.unsplashSelected.full_url;
                this.unsplashDownloadLocation = this.unsplashSelected.download_location;
                this.unsplashAlt = this.unsplashSelected.alt || '';
                this.librarySelected = null; this.libraryThumb = ''; this.libraryMediaId = ''; this.libraryAlt = '';
                this.close();
            },

            async loadLibrary() {
                if (this.libraryLoaded) return;
                this.libraryLoading = true;
                try {
                    const r = await fetch('{{ route('admin.multimedia.images') }}', { headers: { 'Accept': 'application/json' } });
                    this.libraryResults = await r.json();
                    this.libraryLoaded = true;
                } catch {}
                this.libraryLoading = false;
            },

            pickLibrary(img) {
                this.librarySelected = img;
            },

            confirmLibrary() {
                if (!this.librarySelected) return;
                this.libraryThumb = this.librarySelected.url;
                this.libraryMediaId = this.librarySelected.id;
                this.libraryAlt = this.librarySelected.alt || '';
                // Wyczyść inne tryby wyboru
                this.localPreview = null; this.fileName = ''; this.fileDimensions = '';
                const fi = this.$el.querySelector('#image');
                if (fi) fi.value = '';
                this.unsplashSelected = null; this.unsplashThumb = ''; this.unsplashFull = '';
                this.unsplashDownloadLocation = ''; this.unsplashAlt = ''; this.unsplashAuthor = '';
                this.close();
            },
        });
    </script>
@endsection
