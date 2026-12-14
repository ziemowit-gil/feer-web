@extends('admin.layout')

@section('title', $page->exists
    ? ($isPersonForm ? 'Edytuj osobę' : 'Edytuj stronę')
    : ($isPersonForm ? 'Nowa osoba' : 'Nowa strona')
)

@section('content')
    @if ($isPersonForm)
        <nav class="mb-4 flex items-center gap-1.5 text-sm text-muted" aria-label="Breadcrumb">
            <a href="{{ route('admin.osoby.index') }}" class="text-brand-dark hover:underline">
                <i class="fa-solid fa-users mr-1" aria-hidden="true"></i>Osoby
            </a>
            <span aria-hidden="true">/</span>
            <span class="text-ink">{{ $page->exists ? $page->title : 'Nowa osoba' }}</span>
        </nav>
    @endif
    @php
        $currentType = old('type', $page->type ?? 'standard');
        // Typy-pozycje menu (przekierowanie, własny link, nagłówek) nie mają treści — w formularzu tylko niezbędne pola.
        // (także skrót i folder systemowy — doktypy jak w TYPO3, Page::NON_CONTENT_TYPES)
        $linkTypes = \App\Models\Page::NON_CONTENT_TYPES;
        $isLinkType = in_array($currentType, $linkTypes, true);
        // Pola bez znaczenia w danym układzie strony (widok układu ich nie używa) — ukrywane, patrz data-hide-for-templates.
        $tplHides = fn (string $list) => in_array(old('page_template', $page->page_template ?? 'default'), explode(' ', $list), true) ? 'hidden' : '';
        $scheduleItems = old('schedule_items', $page->schedule_items ?? []);
        $scheduleItems = is_array($scheduleItems) ? array_values($scheduleItems) : [];
        $hasProject = (bool) old('project_id', $page->project_id);

        $aboutStats = array_values((array) old('about_stats', $page->about_stats ?? []));
        $aboutTimeline = array_values((array) old('about_timeline', $page->about_timeline ?? []));
        $aboutValues = array_values((array) old('about_values', $page->about_values ?? []));
        $aboutPress = array_values((array) old('about_press', $page->about_press ?? []));
        $faqItems = array_values((array) old('faq_items', $page->faq_items ?? []));
    @endphp

    @unless ($isPersonForm)
        {{-- Nagłówek formularza: tytuł, status, typ i adres strony — od razu widać, co się edytuje. --}}
        <header class="mb-6 flex flex-wrap items-start justify-between gap-4 rounded-md bg-white px-5 pb-4 pt-5 sm:px-6" data-pe-head>
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-widest text-muted">{{ $page->exists ? 'Edycja strony' : 'Nowa strona' }}</p>
                <h1 class="mt-1 truncate text-2xl font-bold text-ink">{{ $page->exists ? $page->title : 'Nowa strona' }}</h1>
                @if ($page->exists)
                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold {{ $page->is_published ? ' text-ink' : ' text-ink' }}">
                            <i class="fa-solid {{ $page->is_published ? 'fa-circle-check' : 'fa-pen' }}" aria-hidden="true"></i>{{ $page->is_published ? 'Opublikowana' : 'Szkic' }}
                        </span>
                        <span><i class="fa-solid {{ \App\Models\Page::typeIcons()[$page->type] ?? 'fa-file-lines' }} mr-1" aria-hidden="true"></i>{{ trim(\Illuminate\Support\Str::before(\App\Models\Page::types()[$page->type] ?? 'Standardowa', ' (')) }}</span>
                        <span class="font-mono text-xs">{{ $page->publicUrl() }}</span>
                    </p>
                @endif
            </div>
            <div class="pe-actions" role="group" aria-label="Akcje strony">
                @if ($page->exists)
                    @if ($page->is_published)
                        <a href="{{ $page->publicUrl() }}" target="_blank" rel="noopener" class="pe-btn"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>Zobacz stronę<span class="sr-only"> (otwiera się w nowej karcie)</span></a>
                    @endif
                    <a href="{{ $page->previewUrl() }}" target="_blank" rel="noopener" class="pe-btn" title="Podgląd strony przed publikacją (link ważny 14 dni)"><i class="fa-solid fa-eye" aria-hidden="true"></i>Podgląd<span class="sr-only"> (otwiera się w nowej karcie)</span></a>
                    <a href="{{ route('admin.historia.index', ['type' => 'page', 'id' => $page->id]) }}" class="pe-btn"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>Historia</a>
                @endif
                <button type="submit" form="page-edit-form" @if ($page->exists) name="stay" value="1" @endif class="pe-btn pe-btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Zapisz</button>
            </div>
        </header>
    @endunless

    <style>
        /* Przyciski edytora: jeden styl dla akcji w nagłówku i na dolnym pasku — płaskie: szare drugorzędne, wypełniony główny. */
        .pe-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
        .pe-btn { display: inline-flex; min-height: 2.75rem; align-items: center; gap: .5rem; padding: 0 1rem; border: 2px solid transparent; border-radius: .375rem; background: #f3f4f6; font-size: .875rem; font-weight: 700; color: #1d1d1a; text-decoration: none; cursor: pointer; white-space: nowrap; }
        .pe-btn:hover { background: var(--color-brand-light); }
        .pe-btn:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
        .pe-btn-primary { border-color: var(--color-brand-dark); background: var(--color-brand-dark); color: #fff; padding: 0 1.5rem; }
        .pe-btn-primary:hover { border-color: #1d1d1a; background: #1d1d1a; color: #fff; }
        .pe-btn-ghost { border-color: transparent; background: transparent; text-decoration: underline; text-underline-offset: 3px; }
        .pe-btn-ghost:hover { background: #f3f4f6; border-color: transparent; }
        .pe-btn-danger { color: #991b1b; } .pe-btn-danger:hover { background: #fef2f2; }
        .pe-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; }
        .pe-bar-left, .pe-bar-right { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
        .pe-bar-hint { font-size: .8rem; color: #4b5563; }
        /* Czytelniejszy formularz strony: większe pola i etykiety, więcej oddechu. */
        [data-page-form-tabs] form > div > div.space-y-5.rounded-md { border-radius: .375rem; padding: 1.75rem; }
        /* Zwijane sekcje edycji (Typ i układ, SEO, Dostęp, Pliki…): strzałka obraca się po otwarciu. */
        .pe-section[open] > summary .fa-chevron-down { transform: rotate(180deg); }
        .pe-section > summary:focus-visible { outline: 3px solid #1d1d1a; outline-offset: -3px; border-radius: .375rem; }
        .pe-section > summary:hover { background: #f9fafb; }
        [data-page-form-tabs] form .space-y-5 > * + * { margin-top: 1.75rem; }
        [data-page-form-tabs] form label.block.text-sm, [data-page-form-tabs] form label.mb-1.block { font-size: .95rem; color: #1a1a1a; margin-bottom: .4rem; }
        [data-page-form-tabs] form input[type="text"], [data-page-form-tabs] form input[type="url"], [data-page-form-tabs] form input[type="number"],
        [data-page-form-tabs] form input[type="date"], [data-page-form-tabs] form input[type="datetime-local"], [data-page-form-tabs] form select, [data-page-form-tabs] form textarea { font-size: .95rem; padding-top: .6rem; padding-bottom: .6rem; border-radius: .5rem; }
        [data-page-form-tabs] form p.text-xs.text-muted { font-size: .8125rem; line-height: 1.45; }
        /* Panele z przełącznikami (publikacja, miejsce, dostęp): karty nie rozciągają się do wysokości sąsiada, a pola wyboru wyglądają jak przełączniki
           (wyłączony: szary #6B7280 — granica ≥ 3:1; włączony: kolor marki). */
        [data-page-form-tabs] [data-pe-toggles] .grid { align-items: start; }
        [data-page-form-tabs] [data-pe-toggles] label.flex > input[type="checkbox"] { appearance: none; -webkit-appearance: none; flex: none; width: 2.75rem; height: 1.5rem; border-radius: 9999px; border: 0; background-color: #6b7280; position: relative; cursor: pointer; transition: background-color .2s; margin-top: .125rem; }
        [data-page-form-tabs] [data-pe-toggles] label.flex > input[type="checkbox"]::after { content: ""; position: absolute; top: .1875rem; left: .1875rem; width: 1.125rem; height: 1.125rem; border-radius: 9999px; background: #fff; transition: transform .2s; }
        [data-page-form-tabs] [data-pe-toggles] label.flex > input[type="checkbox"]:checked { background-color: var(--color-brand-dark); }
        [data-page-form-tabs] [data-pe-toggles] label.flex > input[type="checkbox"]:checked::after { transform: translateX(1.25rem); }
        [data-page-form-tabs] [data-pe-toggles] label.flex > input[type="checkbox"]:focus-visible { outline: 2px solid #1a1a1a; outline-offset: 2px; }
    </style>

    <div data-page-form-tabs>
        @if ($page->exists)
            @include('admin.partials.edit-lock', ['lockType' => 'page', 'lockId' => $page->id])
        @endif

        @if ($page->exists && auth()->user()?->isAdmin())
            <div class="mb-4 flex justify-end">
                @include('admin.partials.copy-to-site', ['action' => route('admin.podstrony.copy-to-site', $page), 'siteId' => $page->site_id, 'label' => $page->title, 'note' => 'Kopia będzie szkicem w wybranej witrynie. Załączniki i galeria nie są kopiowane.'])
            </div>
        @endif

        {{-- Zakładki edytora właściwości (jak właściwości strony w TYPO3). Bloki formularza mają data-pe-tab i skrypt
             pokazuje tylko te z wybranej zakładki; bez JavaScriptu widać cały formularz naraz. --}}
        @php
            $peTabs = [
                'ogolne' => ['Ogólne', 'fa-sliders'],
                'tresc' => ['Treść i pola typu', 'fa-file-lines'],
                'wyglad' => ['Wygląd', 'fa-table-columns'],
                'seo' => ['SEO', 'fa-magnifying-glass'],
                'dostep' => ['Dostęp', 'fa-lock'],
                'publikacja' => ['Publikacja', 'fa-calendar-check'],
            ] + ($page->exists ? ['pliki' => ['Pliki i wersje', 'fa-paperclip']] : []);
        @endphp
        <style>
            .pe-tabs { display: flex; flex-wrap: wrap; gap: .25rem; margin-bottom: 1.5rem; padding: .375rem; background: #fff; border-radius: .375rem; }
            .pe-tab { display: inline-flex; align-items: center; gap: .5rem; min-height: 2.75rem; padding: 0 1rem; border: 0; border-radius: .25rem; background: transparent; color: #1d1d1a; font-size: .95rem; font-weight: 700; cursor: pointer; }
            .pe-tab:hover { background: #f3f4f6; }
            .pe-tab:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
            .pe-tab[aria-pressed="true"] { background: var(--color-brand-dark); color: #fff; }
            .pe-tab-err { width: .5rem; height: .5rem; border-radius: 9999px; background: #dc2626; }
            .pe-tab[aria-pressed="true"] .pe-tab-err { background: #fff; }
            .pe-tab-off { display: none !important; }
            /* W zakładkach formularz jest jedną kolumną: dawna kolumna boczna staje się zwykłymi kartami zakładek. */
            [data-pe-tabs-on] #page-edit-form { display: block; }
            [data-pe-tabs-on] #page-edit-form > aside { position: static; max-height: none; overflow: visible; padding-bottom: 0; }
            [data-pe-tabs-on] #page-edit-form > * + *, [data-pe-tabs-on] [data-pe-tab-wrap] > * + * { margin-top: 1.5rem; }
            [data-pe-tabs-on] [data-pe-after-form] { margin-top: 0; padding-right: 0; }
            [data-pe-tabs-on] .pe-section > summary { cursor: default; pointer-events: none; }
            [data-pe-tabs-on] .pe-section > summary .fa-chevron-down { display: none; }
        </style>
        {{-- Pola zablokowane dla grupy osoby (Użytkownicy → Grupy → „Pola, których grupa nie zmienia”): bloki z data-pe-lock
             znikają z formularza, a serwer i tak zostawia ich dotychczasowe wartości (EditorPermissions::guardLocked). --}}
        @php $peLocked = \App\Support\EditorPermissions::hiddenFieldKeys(auth()->user(), $page->exists); @endphp
        @if ($peLocked)
            <style>
                @foreach ($peLocked as $lockKey) [data-pe-lock~="{{ $lockKey }}"] { display: none !important; } @endforeach
            </style>
            <p class="mb-4 rounded-md bg-white px-5 py-3 text-sm text-ink" data-pe-lock-note>
                <i class="fa-solid fa-lock mr-1 text-brand-dark" aria-hidden="true"></i>
                Części ustawień nie zmienisz, bo są zablokowane dla Twojej grupy: {{ mb_strtolower(implode(', ', \App\Support\EditorPermissions::labels($peLocked))) }}.
            </p>
        @endif
        <nav class="pe-tabs" aria-label="Zakładki właściwości strony" data-pe-tabs hidden>
            @foreach ($peTabs as $tabKey => [$tabLabel, $tabIcon])
                <button type="button" class="pe-tab" data-pe-tab-btn="{{ $tabKey }}" aria-pressed="false">
                    <i class="fa-solid {{ $tabIcon }}" aria-hidden="true"></i>{{ $tabLabel }}
                </button>
            @endforeach
        </nav>

        <form id="page-edit-form" method="POST" action="{{ $page->exists ? route('admin.podstrony.update', $page) : route('admin.podstrony.store') }}" enctype="multipart/form-data"
            class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start">
            @csrf
            @if ($page->exists) @method('PUT') @endif

            {{-- ============ LEWA KOLUMNA: treść i zwijane sekcje ============ --}}
            <div class="min-w-0 space-y-6" data-pe-tab-wrap>
                <div data-pe-tab="tresc" data-hide-for-link class="{{ $isLinkType ? 'hidden' : '' }}">
                {{-- Nowa strona z edytorem blokowym: szablon wybiera się jako „Układ startowy” w polu Treść (bloki po zapisie). --}}
                @unless (! $page->exists && ($blockFirst ?? false))
                @include('admin.partials.template-panel', [
                    'templateType'   => 'page',
                    'templateFields' => ['content', 'meta_title', 'meta_description'],
                ])
                @endunless
                </div>

                <div class="space-y-5 p-6 rounded-md bg-white" data-pe-tab="ogolne">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div data-pe-lock="title">
                            <label for="title" class="mb-1 block text-sm font-bold">Tytuł</label>
                            <input type="text" id="title" name="title" value="{{ old('title', $page->title) }}" required
                                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                            @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div data-pe-lock="slug">
                            <label for="slug" class="mb-1 block text-sm font-bold">Slug (adres URL)</label>
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-muted">/</span>
                                <input type="text" id="slug" name="slug" value="{{ old('slug', $page->slug) }}" placeholder="zostanie wygenerowany z tytułu"
                                    class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                            </div>
                            @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            @include('admin.partials.slug-redirect-note', ['model' => $page])
                        </div>

                        {{-- Tytuł w nawigacji (nav_title w TYPO3): krótka nazwa w menu i okruszkach; H1 to tytuł, <title> — tytuł SEO. --}}
                        <div data-pe-lock="title">
                            <label for="nav_title" class="mb-1 block text-sm font-bold">Tytuł w nawigacji <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <input type="text" id="nav_title" name="nav_title" value="{{ old('nav_title', $page->nav_title) }}" maxlength="120" aria-describedby="nav_title_hint"
                                placeholder="{{ $page->title ?: 'jak tytuł' }}"
                                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                            <p id="nav_title_hint" class="mt-1 text-xs text-muted">Krótka nazwa w menu, okruszkach, menu bocznym i listach podstron. Puste = tytuł strony. Nagłówek strony to tytuł, a tytuł w karcie przeglądarki ustawisz w „SEO i udostępnianie”.</p>
                            @error('nav_title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Typ strony: pierwsza decyzja — od niego zależą pola poniżej („Pola typu strony”). --}}
                    <div data-pe-lock="type" class="{{ $isPersonForm ? 'sm:w-1/2' : '' }}">
                        @if ($isPersonForm)
                            <input type="hidden" name="type" value="about_person">
                            <label class="mb-1 block text-sm font-bold">Typ strony</label>
                            <p class="px-3 py-2 text-sm text-muted rounded-md bg-gray-50">
                                <i class="fa-solid fa-user mr-1.5 text-brand-dark" aria-hidden="true"></i>
                                Osoba (typ stały — zarządzaj przez moduł <a href="{{ route('admin.osoby.index') }}" class="text-brand-dark underline">Osoby</a>)
                            </p>
                        @else
                            @php
                                // Wybór typu: karty z ikoną, nazwą i opisem, pogrupowane i z wyszukiwarką. Natywny <select> zostaje
                                // (ukryty) — nadal niesie wartość formularza, a skrypt strony nasłuchuje na jego zdarzeniu „change".
                                $typeGroups = \App\Models\Page::typeGroups();
                                $typeCards = [];
                                foreach (\App\Models\Page::types() as $value => $label) {
                                    if ($siteSettings->isOptionBlocked('page_types', $value) && $currentType !== $value) { continue; }
                                    $typeCards[$value] = [
                                        'full' => $label,
                                        'name' => trim(\Illuminate\Support\Str::before($label, ' (')),
                                        'desc' => \Illuminate\Support\Str::contains($label, ' (') ? rtrim(\Illuminate\Support\Str::after($label, ' ('), ')') : '',
                                        'icon' => \App\Models\Page::typeIcons()[$value] ?? 'fa-file-lines',
                                    ];
                                }
                            @endphp
                            <select id="type" name="type" data-page-type-select class="sr-only" tabindex="-1" aria-hidden="true">
                                @foreach ($typeCards as $value => $card)
                                    <option value="{{ $value }}" {{ $currentType === $value ? 'selected' : '' }}>{{ $card['full'] }}</option>
                                @endforeach
                            </select>
                            @include('admin.partials.modal-picker', [
                                'pickerId' => 'type-picker', 'title' => 'Typ strony', 'options' => $typeCards, 'groups' => $typeGroups,
                                'current' => $currentType, 'carrier' => ['select' => 'type'],
                            ])
                            <p class="mt-1 text-xs text-muted">„Wydarzenie" dodaje pola o terminie, miejscu i rejestracji. „Harmonogram zajęć / spotkań" dodaje tabelę terminów oraz miejsce na informację o zmianie. „Oferta", „Poradnik", „Słownik" i „Studium przypadku" mają własne sekcje pól poniżej. Każdy typ ma inny układ na stronie.</p>
                            @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>
                </div>

                {{-- Treść: edytor i zdjęcie w treści. Karta znika, gdy typ strony nie ma swobodnej treści (data-pe-autohide). --}}
                <div class="space-y-5 p-6 rounded-md bg-white" data-pe-tab="tresc" data-pe-autohide>
                    <h2 class="text-base font-bold text-ink" data-pe-autohide-title>Treść</h2>
                    {{-- Główny edytor treści — ukryty dla typów bez swobodnej treści
                         („O organizacji" i „Przeniesiono do BIP" mają własne pola). --}}
                    <div data-content-field class="{{ in_array($currentType, ['about', 'bip_move', 'wspolpraca', 'contact', 'intro'], true) || $isLinkType ? 'hidden' : '' }}" data-hide-for-link>
                        <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                            <label class="block text-sm font-bold">Treść</label>
                            @if ($page->exists && ! $page->hasLockedBlockContent() && \App\Models\SiteSetting::current()->isModuleEnabled('block_editor'))
                                <a href="{{ route('admin.podstrony.bloki.edit', $page) }}"
                                    class="inline-flex items-center gap-1.5 rounded border border-brand-dark px-3 py-1.5 text-xs font-bold text-brand-dark hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                    <i class="fa-solid fa-cubes" aria-hidden="true"></i> Otwórz w edytorze blokowym
                                </a>
                            @endif
                        </div>
                        @if (! $page->exists && ($blockFirst ?? false))
                            {{-- Domyślny edytor blokowy: treść dodaje się po zapisie, w edytorze blokowym (PageController::store). --}}
                            <input type="hidden" name="block_first" value="1">
                            <div class="rounded-md bg-brand-light p-4 text-sm text-ink" data-block-first>
                                <p><i class="fa-solid fa-cubes mr-1 text-brand-dark" aria-hidden="true"></i><span class="font-bold">Treść dodasz w edytorze blokowym.</span> Uzupełnij tytuł i ustawienia, zapisz — strona otworzy się w edytorze blokowym.</p>
                                @include('admin.pages.partials.start-layout')
                                <a href="{{ request()->fullUrlWithQuery(['klasyczny' => 1]) }}" class="mt-1 inline-flex min-h-11 items-center font-bold text-brand-dark underline underline-offset-2 hover:text-ink">Wolę formularz klasyczny z polem treści</a>
                            </div>
                        @elseif ($page->hasLockedBlockContent())
                            @include('admin.partials.block-locked-content', ['editUrl' => route('admin.podstrony.bloki.edit', $page), 'noun' => 'tej strony', 'html' => $page->content])
                        @else
                        @include('admin.partials.editor', ['name' => 'content', 'value' => old('content', $page->content), 'revisionable' => $page->exists ? ['type' => 'page', 'id' => $page->id] : null])
                        @endif
                        @error('content') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Zdjęcie w treści --}}
                    <div data-pe-lock="image" data-hide-for-templates="section" class="{{ $tplHides('section') }}">
<div data-hide-for="contact intro" data-hide-for-link class="{{ in_array($currentType, ['contact', 'intro'], true) || $isLinkType ? 'hidden' : '' }}">
                        <p class="mb-1 text-sm font-bold">Zdjęcie w treści <span class="font-normal text-muted">(opcjonalne)</span></p>
                        <p class="mb-3 text-xs text-muted">Pojawia się poniżej tytułu, przed główną treścią strony. Ustaw szerokość, by dopasować do układu.</p>
                        <div class="flex items-start gap-4">
                            @if (filled(old('content_image', $page->content_image ?? null)))
                                <img src="{{ old('content_image', $page->content_image) }}" alt=""
                                    class="h-20 w-32 shrink-0 rounded object-cover">
                                <label class="mt-1 flex items-center gap-1.5 text-sm text-red-600">
                                    <input type="checkbox" name="remove_content_image" value="1"
                                        class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                                    Usuń zdjęcie
                                </label>
                            @else
                                <span class="flex h-20 w-32 shrink-0 items-center justify-center rounded bg-gray-100 text-gray-300" aria-hidden="true">
                                    <i class="fa-solid fa-image text-2xl"></i>
                                </span>
                            @endif
                            <div class="min-w-0 flex-1 space-y-2">
                                <input type="file" name="content_image_file" accept="image/*"
                                    aria-label="Wgraj zdjęcie"
                                    class="block w-full text-sm text-muted file:mr-3 file:rounded file:border-0 file:bg-brand-light file:px-3 file:py-1.5 file:text-sm file:font-bold file:text-brand-dark">
                                <input type="text" name="content_image" data-library-url data-library-alt="content_image_alt" value="{{ old('content_image', $page->content_image ?? '') }}"
                                    placeholder="…albo wklej URL zdjęcia"
                                    class="w-full rounded border-gray-500 text-xs focus:border-brand-dark focus:ring-brand-dark">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="content_image_alt" class="mb-1 block text-xs font-bold">Tekst alternatywny (dostępność)</label>
                                        <input type="text" id="content_image_alt" name="content_image_alt"
                                            value="{{ old('content_image_alt', $page->content_image_alt ?? '') }}"
                                            placeholder="Opisz co przedstawia zdjęcie"
                                            class="w-full rounded border-gray-500 text-xs focus:border-brand-dark focus:ring-brand-dark">
                                    </div>
                                    <div>
                                        <label for="content_image_width" class="mb-1 block text-xs font-bold">Szerokość</label>
                                        <select id="content_image_width" name="content_image_width"
                                            class="w-full rounded border-gray-500 text-xs focus:border-brand-dark focus:ring-brand-dark">
                                            <option value="" {{ old('content_image_width', $page->content_image_width ?? '') === '' ? 'selected' : '' }}>Pełna (100%)</option>
                                            <option value="max-w-2xl" {{ old('content_image_width', $page->content_image_width ?? '') === 'max-w-2xl' ? 'selected' : '' }}>Duże (ok. 672px)</option>
                                            <option value="max-w-xl" {{ old('content_image_width', $page->content_image_width ?? '') === 'max-w-xl' ? 'selected' : '' }}>Średnie (ok. 576px)</option>
                                            <option value="max-w-lg" {{ old('content_image_width', $page->content_image_width ?? '') === 'max-w-lg' ? 'selected' : '' }}>Małe (ok. 512px)</option>
                                            <option value="max-w-xs" {{ old('content_image_width', $page->content_image_width ?? '') === 'max-w-xs' ? 'selected' : '' }}>Bardzo małe (ok. 320px)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>

                {{-- Pola typu strony (wydarzenie, FAQ, Intro, kontakt…): zaraz pod treścią, zawsze rozwinięte. Karta znika,
                     gdy wybrany typ nie ma własnych pól. --}}
                <div class="space-y-5 p-6 rounded-md bg-white" data-pe-tab="tresc" data-pe-autohide data-pe-type-fields>
                    <h2 class="text-base font-bold text-ink" data-pe-autohide-title>Pola typu strony</h2>
                    @include('admin.pages.partials.types.event')

                    @include('admin.pages.partials.types.schedule')

                    @include('admin.pages.partials.types.about')

                    @include('admin.pages.partials.types.faq')

                    @include('admin.pages.partials.types.bipmove')

                    @include('admin.pages.partials.types.internal')

                    @include('admin.pages.partials.types.hub')

                    @include('admin.pages.partials.types.training')


                    @include('admin.pages.partials.types.legacy')

                    @include('admin.pages.partials.types.brand')

                    @include('admin.pages.partials.types.about-person')

                    @include('admin.pages.partials.types.contact')

                    @include('admin.pages.partials.type-data-fields', ['currentType' => $currentType])

                    @include('admin.pages.partials.types.cooperation')
                </div>

                <details class="pe-section rounded-md bg-white" data-pe-tab="wyglad" data-pe-section="typ" @if (! $page->exists || $isPersonForm) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-base font-bold text-ink [&::-webkit-details-marker]:hidden">
                        <span>Układ strony i nawigacja</span>
                        <i class="fa-solid fa-chevron-down text-sm text-muted transition-transform" aria-hidden="true"></i>
                    </summary>
                    <div class="space-y-5 border-t border-gray-100 px-6 pb-6 pt-5">

                    <div data-pe-lock="layout" data-hide-for="contact intro" data-hide-for-link class="sm:w-1/2 {{ in_array($currentType, ['contact', 'intro'], true) || $isLinkType ? 'hidden' : '' }}">
                        @php
                            $tplIcons = ['default' => 'fa-file-lines', 'wide' => 'fa-expand', 'hero' => 'fa-image', 'landing' => 'fa-bullhorn', 'portal' => 'fa-globe', 'section' => 'fa-table-columns', 'minimal' => 'fa-minimize'];
                            $tplCards = [];
                            $tplCurrentRaw = old('page_template', $page->page_template ?? 'default');
                            // Szablony ukryte w Ustawieniach → Moduły (blocked_options.page_templates); bieżący zostaje widoczny.
                            $tplAvailable = array_filter(\App\Models\Page::TEMPLATES, fn ($v, $k) => ! $siteSettings->isOptionBlocked('page_templates', $k) || $k === $tplCurrentRaw, ARRAY_FILTER_USE_BOTH);
                            foreach ($tplAvailable as $value => $label) {
                                $tplCards[$value] = [
                                    'name' => trim(\Illuminate\Support\Str::before($label, ' (')),
                                    'desc' => \Illuminate\Support\Str::contains($label, ' (') ? rtrim(\Illuminate\Support\Str::after($label, ' ('), ')') : '',
                                    'icon' => $tplIcons[$value] ?? 'fa-file-lines',
                                ];
                            }
                            $tplCurrent = old('page_template', $page->page_template ?? 'default');
                        @endphp
                        <select id="page_template" name="page_template" class="sr-only" tabindex="-1" aria-hidden="true">
                            @foreach ($tplAvailable as $value => $label)
                                <option value="{{ $value }}" {{ $tplCurrent === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('admin.partials.modal-picker', [
                            'pickerId' => 'template-picker', 'title' => 'Szablon wizualny', 'options' => $tplCards,
                            'current' => $tplCurrent, 'carrier' => ['select' => 'page_template'],
                        ])
                        <p class="mt-1 text-xs text-muted">Zmienia wygląd i układ strony publicznej. Działa dla stron typu „Standardowa", „Wewnętrzna" i „FAQ". Dla pozostałych typów układ jest stały.</p>
                        @error('page_template') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

                        {{-- Ustawienia szablonu „Strona działu" (layout_data) — widoczne tylko dla tego szablonu. --}}
                        @php
                            $ld = old('layout_data', $page->layout_data ?? []);
                            $newsCategories = \App\Models\NewsCategory::query()->orderBy('order')->orderBy('name')->get(['id', 'name']);
                        @endphp
                        <fieldset data-template-fields="section" class="mt-4 space-y-3 rounded-lg bg-gray-50 p-4 {{ $tplCurrent === 'section' ? '' : 'hidden' }}">
                            <legend class="text-xs font-bold uppercase text-muted">Strona działu</legend>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label for="ld-source" class="mb-1 block text-xs font-bold text-muted">Wpisy pod sliderem</label>
                                    <select id="ld-source" name="layout_data[source]" class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                        <option value="news" @selected(($ld['source'] ?? 'news') === 'news')>Aktualności</option>
                                        <option value="blog" @selected(($ld['source'] ?? 'news') === 'blog')>Wiem FEER (blog)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="ld-news-category" class="mb-1 block text-xs font-bold text-muted">Aktualności z kategorii (tylko dla aktualności)</label>
                                    <select id="ld-news-category" name="layout_data[news_category_id]" class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                        <option value="">— wszystkie kategorie —</option>
                                        @foreach ($newsCategories as $cat)
                                            <option value="{{ $cat->id }}" @selected((int) ($ld['news_category_id'] ?? 0) === $cat->id)>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="ld-news-count" class="mb-1 block text-xs font-bold text-muted">Liczba wpisów</label>
                                    <select id="ld-news-count" name="layout_data[news_count]" class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark" aria-describedby="ld-news-count-help">
                                        @foreach ([0 => 'Bez wpisów', 1 => '1 (tylko wyróżniona)', 4 => '4 (wyróżniona + 3)', 7 => '7 (wyróżniona + 6)', 10 => '10 (wyróżniona + 9)', 13 => '13 (wyróżniona + 12)'] as $n => $label)
                                            <option value="{{ $n }}" @selected((int) ($ld['news_count'] ?? 4) === $n)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <p id="ld-news-count-help" class="mt-1 text-xs text-muted">Pierwsza jest duża (zdjęcie obok tekstu), kolejne w siatce po trzy.</p>
                                </div>
                            </div>
                            <label class="flex items-start gap-2 text-sm">
                                <input type="hidden" name="layout_data[newsletter]" value="0">
                                <input type="checkbox" name="layout_data[newsletter]" value="1" class="mt-0.5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark" @checked($ld['newsletter'] ?? true)>
                                <span>Panel „Newsletter” z przyciskiem zapisu w prawej kolumnie.</span>
                            </label>
                            @php $nlDefaults = \App\Http\Controllers\PageController::sectionNewsletterDefaults(); @endphp
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="ld-nl-title" class="mb-1 block text-xs font-bold text-muted">Tytuł panelu</label>
                                    <input type="text" id="ld-nl-title" name="layout_data[newsletter_title]" value="{{ $ld['newsletter_title'] ?? '' }}" maxlength="120" placeholder="{{ $nlDefaults['title'] ?? 'Newsletter' }}" class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="ld-nl-text" class="mb-1 block text-xs font-bold text-muted">Opis</label>
                                    <input type="text" id="ld-nl-text" name="layout_data[newsletter_text]" value="{{ $ld['newsletter_text'] ?? '' }}" maxlength="400" placeholder="{{ $nlDefaults['text'] ?? '' }}" class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                </div>
                                <div>
                                    <label for="ld-nl-button" class="mb-1 block text-xs font-bold text-muted">Napis na przycisku</label>
                                    <input type="text" id="ld-nl-button" name="layout_data[newsletter_button]" value="{{ $ld['newsletter_button'] ?? '' }}" maxlength="60" placeholder="{{ $nlDefaults['button'] ?? 'Zapisz się na newsletter' }}" class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                </div>
                            </div>
                            <p class="text-xs text-muted">Puste pola biorą teksty z firmowego formularza newslettera (Newsletter → Formularze, formularz domyślny){{ $nlDefaults ? '' : ' — teraz nieaktywny, więc panel się nie pokaże' }}.</p>
                            <p class="text-xs text-muted">Prawa kolumna to „Nawigacja po podstronach” — włączasz ją i wyłączasz niżej, w sekcji o tej nazwie. Treść strony wyświetla się pod wpisami.</p>
                        </fieldset>
                        <script>
                            document.getElementById('page_template')?.addEventListener('change', function (e) {
                                document.querySelectorAll('[data-template-fields]').forEach(function (el) { el.classList.toggle('hidden', el.dataset.templateFields !== e.target.value); });
                                document.querySelectorAll('[data-hide-for-templates]').forEach(function (el) { el.classList.toggle('hidden', el.dataset.hideForTemplates.split(' ').includes(e.target.value)); });
                            });
                        </script>
                    </div>

                    {{-- Slider (zestaw slajdów z „Slidery”) nad treścią strony --}}
                    @if (\Illuminate\Support\Facades\Schema::hasTable('sliders') && Route::has('admin.slidery.show'))
                        @php $pageSliders = \App\Models\Slider::query()->forCurrentSite()->orderBy('name')->get(['id', 'name']); $ldSliderId = (int) old('layout_data.hero_slider_id', ($page->layout_data ?? [])['hero_slider_id'] ?? 0); @endphp
                        <div data-hide-for-link class="border-t border-gray-100 pt-5 sm:w-1/2 {{ $isLinkType ? 'hidden' : '' }}">
                            <label for="hero_slider_id" class="mb-1 block text-sm font-bold">Slider nad treścią <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <select id="hero_slider_id" name="layout_data[hero_slider_id]" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                                <option value="">— bez slidera —</option>
                                @foreach ($pageSliders as $ps)
                                    <option value="{{ $ps->id }}" @selected($ldSliderId === $ps->id)>{{ $ps->name }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-muted">Slajdy (zdjęcie, tytuł, tekst, przycisk) z <a href="{{ route('admin.hero.index') }}" class="font-bold text-brand-dark underline">Slidery</a>. Pokazują się na górze treści strony.</p>
                        </div>
                    @endif

                    {{-- Układ: nawigacja po podstronach działu (lista podstron obok treści) --}}
                    @php
                        $row = 'flex cursor-pointer items-start gap-4 py-4';
                        $rowTitle = 'block text-[15px] font-bold text-ink';
                        $rowHint = 'mt-0.5 block text-sm leading-snug text-muted';
                    @endphp
                    <div data-pe-lock="layout" data-hide-for-templates="wide hero landing minimal" class="{{ $tplHides('wide hero landing minimal') }}">
<div data-hide-for-link class="space-y-1 border-t border-gray-100 pt-5 {{ $isLinkType ? 'hidden' : '' }}" x-data="{ sideNav: {{ old('show_side_nav', $page->show_side_nav ?? true) ? 'true' : 'false' }} }">
                        <h3 class="text-xs font-bold uppercase tracking-widest text-muted">Nawigacja po podstronach</h3>
                            <div>
                                <label class="{{ $row }}">
                                    <input type="hidden" name="show_side_nav" value="0">
                                    <input type="checkbox" name="show_side_nav" value="1" {{ old('show_side_nav', $page->show_side_nav ?? true) ? 'checked' : '' }} @change="sideNav = $event.target.checked">
                                    <span><span class="{{ $rowTitle }}">Nawigacja po podstronach</span><span class="{{ $rowHint }}">Lista podstron w tym dziale. Wyłącz dla stron bez rozbudowanej struktury. Styl ustawiony na stronie głównej działu obowiązuje dla wszystkich jej podstron.</span></span>
                                </label>
                                <div x-show="sideNav" x-cloak class="mb-4 ml-[3.75rem]">
                                @php
                                    $sideNavStyle = old('side_nav_style', $page->side_nav_style ?? 'sidebar');
                                    if (! array_key_exists($sideNavStyle, \App\Models\Page::SIDE_NAV_STYLES)) {
                                        $sideNavStyle = 'sidebar';
                                    }
                                    // Style ukryte w Ustawienia → Moduły znikają z wyboru; bieżący styl strony zostaje.
                                    $sideNavAvailable = $siteSettings->availableOptions('side_nav_styles', \App\Models\Page::SIDE_NAV_STYLES, $page->side_nav_style ?? $sideNavStyle);
                                    $sideNavIcons = ['sidebar' => 'fa-table-columns', 'panel' => 'fa-table-list', 'accordion' => 'fa-bars-staggered', 'tabs' => 'fa-window-maximize', 'tree' => 'fa-sitemap', 'tiles' => 'fa-table-cells-large'];
                                    $sideNavHints = [
                                        'sidebar' => 'Lista podstron tego poziomu w prawej kolumnie (z jedną zagnieżdżoną gałęzią).',
                                        'accordion' => 'Podstrony tego działu jako rozwijane sekcje pod treścią strony (tytuł podstrony = nagłówek sekcji, treść rozwija się po kliknięciu).',
                                        'panel'   => 'Szare pole po prawej z kreską w kolorze marki, tytułem działu i pozycjami oddzielonymi liniami — taki sam wygląd jak menu sekcji na stronie projektu.',
                                        'tabs'    => 'Poziomy pasek zakładek nad treścią — jeden poziom podstron.',
                                        'tiles'   => 'Podstrony działu jako duże, kolorowe kafelki pod treścią strony (jak w serwisach urzędowych). Na samych podstronach działa boczna lista rodzeństwa.',
                                        'tree'    => 'Lewa kolumna z całym działem: ścieżka „Jesteś tu", wszystkie poziomy podstron, zwijane gałęzie z licznikiem — jak drzewo stron w TYPO3.',
                                    ];
                                @endphp
                                {{-- Prawdziwe pola radio zostają (ukryte) jako nośnik wartości; wybór odbywa się w oknie dialogowym. --}}
                                <span class="sr-only">
                                    @foreach ($sideNavAvailable as $styleKey => $styleLabel)
                                        <input type="radio" name="side_nav_style" value="{{ $styleKey }}" {{ $sideNavStyle === $styleKey ? 'checked' : '' }} tabindex="-1" aria-hidden="true">
                                    @endforeach
                                </span>
                                @php
                                    $navCards = [];
                                    foreach ($sideNavAvailable as $styleKey => $styleLabel) {
                                        $navCards[$styleKey] = ['name' => trim(\Illuminate\Support\Str::before($styleLabel, ' (')), 'desc' => $sideNavHints[$styleKey], 'icon' => $sideNavIcons[$styleKey]];
                                    }
                                @endphp
                                <span class="mt-3 block" @click.stop.prevent>
                                    @include('admin.partials.modal-picker', [
                                        'pickerId' => 'nav-style-picker', 'title' => 'Styl nawigacji po podstronach', 'options' => $navCards,
                                        'current' => $sideNavStyle, 'carrier' => ['radio' => 'side_nav_style'],
                                    ])
                                </span>
                                @if ($page->exists && $page->children()->exists())
                                    <button type="submit" form="page-nav-copy-form" class="mt-2 inline-flex min-h-10 items-center gap-2 rounded-md bg-gray-100 px-3 text-sm font-bold text-ink hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"
                                        onclick="return confirm(@js('Przenieść ten styl menu na wszystkie podstrony „'.$page->title.'”? Zmieni się tylko styl nawigacji tych podstron.'));">
                                        <i class="fa-solid fa-share-nodes" aria-hidden="true"></i> Przenieś typ menu na podstrony
                                    </button>
                                    <button type="submit" form="page-settings-copy-form" class="mt-2 inline-flex min-h-10 items-center gap-2 rounded-md bg-gray-100 px-3 text-sm font-bold text-ink hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"
                                        onclick="return confirm(@js('Przenieść ustawienia wyglądu (menu, szablon, galeria, kafelki, ukrywanie plików) na wszystkie podstrony „'.$page->title.'”? Treści i adresy zostaną bez zmian.'));">
                                        <i class="fa-solid fa-sliders" aria-hidden="true"></i> Przenieś ustawienia na podstrony
                                    </button>
                                @endif
                                    @foreach (\App\Models\Page::SIDE_NAV_STYLES as $styleKey => $styleLabel)
                                        <span id="side-nav-hint-{{ $styleKey }}" class="sr-only">{{ $sideNavHints[$styleKey] }}</span>
                                    @endforeach
                                </div>
                            </div>
                    </div>
                    </div>

                    <div data-hide-for-link class="{{ $isLinkType ? 'hidden' : '' }}">
                        @include('admin.pages.partials.types.tiles')
                    </div>
                    </div>
                </details>
                <details class="pe-section rounded-md bg-white" data-pe-tab="seo" data-pe-lock="seo" data-pe-section="seo" data-hide-for-link @class(['hidden' => $isLinkType])>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-base font-bold text-ink [&::-webkit-details-marker]:hidden">
                        <span>SEO i udostępnianie</span>
                        <i class="fa-solid fa-chevron-down text-sm text-muted transition-transform" aria-hidden="true"></i>
                    </summary>
                    <div class="space-y-5 border-t border-gray-100 px-6 pb-6 pt-5">
                        @include('admin.partials.seo-fields', ['model' => $page])
                    </div>
                </details>
                <div class="space-y-6" data-pe-tab="wyglad" data-pe-tab-wrap>
                @include('admin.pages.partials.metka')
                @include('admin.pages.partials.inherited-settings')
                @include('admin.pages.partials.attachments-visibility')
                @if ($siteSettings->themeVariant() === 'feer_is' || $siteSettings->site_template === 'bu2')
                    @include('admin.pages.partials.service-icon')
                @endif
                </div>
                <details class="pe-section rounded-md bg-white" data-pe-tab="dostep" data-pe-section="dostep" data-pe-toggles>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-base font-bold text-ink [&::-webkit-details-marker]:hidden">
                        <span>Dostęp i widoczność</span>
                        <i class="fa-solid fa-chevron-down text-sm text-muted transition-transform" aria-hidden="true"></i>
                    </summary>
                    <div class="space-y-5 border-t border-gray-100 px-6 pb-6 pt-5">
                @php
                    $row = 'flex cursor-pointer items-start gap-4 py-4';
                    $rowTitle = 'block text-[15px] font-bold text-ink';
                    $rowHint = 'mt-0.5 block text-sm leading-snug text-muted';
                    $groupTitle = 'text-xs font-bold uppercase tracking-widest text-muted';
                @endphp
                    {{-- Dostęp do strony: poziomy widoczności (nie dotyczy typów wewnętrznych — te mają własny tryb w „Typ i układ") --}}
                    <section aria-labelledby="grp-dostep" data-pe-lock="access" data-hide-for-link class="{{ in_array($currentType, ['internal', 'internal_hub', 'brand_assets'], true) || $isLinkType ? 'hidden' : '' }}" data-access-level-section
                        x-data="{ level: '{{ old('access_level', $page->access_level ?: 'inherit') }}' }">
                        <h3 id="grp-dostep" class="{{ $groupTitle }}">Dostęp do strony</h3>
                        <div class="mt-3 space-y-4">
                            <div>
                                <label for="access_level" class="mb-1 block text-sm font-bold text-ink">Kto może zobaczyć stronę</label>
                                <select id="access_level" name="access_level" x-model="level" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                                    @foreach (\App\Models\Page::ACCESS_LEVELS as $lv => $lvLabel)
                                        <option value="{{ $lv }}">{{ $lvLabel }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-muted">
                                    @if ($page->exists && $page->parent_id)
                                        Obecnie obowiązuje: <strong>{{ \App\Models\Page::ACCESS_LEVELS[$page->effectiveAccessLevel()] ?? $page->effectiveAccessLevel() }}</strong>.
                                    @endif
                                    Poziom dotyczy tej strony i jej podstron, o ile same nie mają własnego. Administratorzy mają dostęp zawsze.
                                </p>
                                @error('access_level') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <div x-show="level === 'password'" x-cloak>
                                <label for="access_password_lvl" class="mb-1 block text-sm font-bold text-ink">Hasło dostępu</label>
                                <input type="text" id="access_password_lvl" name="access_password_level" autocomplete="off"
                                    placeholder="{{ $page->exists && $page->access_level === 'password' && filled($page->access_password) ? 'Ustawione — wpisz nowe, aby zmienić' : 'Wpisz hasło' }}"
                                    class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                                @error('access_password_level') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <fieldset x-show="level === 'groups'" x-cloak>
                                <legend class="mb-1 text-sm font-bold text-ink">Dozwolone grupy użytkowników</legend>
                                @php $selGroups = array_map('intval', (array) old('access_group_ids', $page->access_group_ids ?? [])); @endphp
                                <div class="flex flex-wrap gap-2">
                                    @forelse (\App\Models\UserGroup::orderBy('name')->get() as $ug)
                                        <label class="cursor-pointer">
                                            <input type="checkbox" name="access_group_ids[]" value="{{ $ug->id }}" {{ in_array($ug->id, $selGroups, true) ? 'checked' : '' }} class="peer sr-only">
                                            <span class="inline-flex min-h-9 items-center rounded-full border border-gray-300 bg-white px-3 text-sm font-medium text-ink peer-checked:border-brand-dark peer-checked:bg-brand-dark peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-dark peer-focus-visible:ring-offset-2">{{ $ug->name }}</span>
                                        </label>
                                    @empty
                                        <p class="text-sm text-muted">Brak grup — utwórz je w Użytkownicy → Grupy.</p>
                                    @endforelse
                                </div>
                            </fieldset>
                        </div>
                    </section>
                    {{-- 3. Dodatki --}}
                    <section aria-labelledby="grp-dodatki" class="mt-8 {{ in_array($currentType, ['about', 'contact'], true) || $isLinkType ? 'hidden' : '' }}" data-gallery-toggle data-hide-for-link>
                        <h3 id="grp-dodatki" class="{{ $groupTitle }}">Dodatki</h3>
                        <div class="mt-2 divide-y divide-gray-100">
                            <div data-hide-for-templates="section" class="{{ $tplHides('section') }}">
                            <label class="{{ $row }}">
                                <input type="hidden" name="show_gallery" value="0">
                                <input type="checkbox" name="show_gallery" value="1" {{ old('show_gallery', $page->show_gallery ?? false) ? 'checked' : '' }}>
                                <span><span class="{{ $rowTitle }}">Pokaż galerię zdjęć</span><span class="{{ $rowHint }}">Wyświetla zdjęcia z zakładki „Galeria".</span></span>
                            </label>
                            </div>
                            @php $ldSlider = old('layout_data.slider', ($page->layout_data ?? [])['slider'] ?? (($page->page_template ?? 'default') === 'section')); @endphp
                            <label class="{{ $row }}">
                                <input type="hidden" name="layout_data[slider]" value="0">
                                <input type="checkbox" name="layout_data[slider]" value="1" @checked((bool) $ldSlider)>
                                <span><span class="{{ $rowTitle }}">Slider ze zdjęć strony</span><span class="{{ $rowHint }}">Przewijane zdjęcia z zakładki „Galeria" nad treścią strony (w szablonie „Strona działu" — nad wpisami). Można je zatrzymać, a przy ograniczonym ruchu nie przewijają się same.</span></span>
                            </label>
                        </div>
                    </section>
                    {{-- 4. Dostęp i ochrona --}}
                    <section aria-labelledby="grp-ochrona" class="mt-8">
                        <h3 id="grp-ochrona" class="{{ $groupTitle }}">Dostęp i ochrona</h3>
                        <div class="mt-2 divide-y divide-gray-100">
                            <label class="{{ $row }}">
                                <input type="checkbox" name="is_system" value="1" {{ old('is_system', $page->is_system ?? false) ? 'checked' : '' }}>
                                <span><span class="{{ $rowTitle }}">Strona systemowa</span><span class="{{ $rowHint }}">Wymagana strona serwisu — nie można jej usunąć.</span></span>
                            </label>
                            @if (auth()->user()->isAdmin())
                                <label class="{{ $row }}">
                                    <input type="hidden" name="is_locked" value="0">
                                    <input type="checkbox" name="is_locked" value="1" {{ old('is_locked', $page->is_locked ?? false) ? 'checked' : '' }}>
                                    <span><span class="{{ $rowTitle }}"><i class="fa-solid fa-lock mr-1 text-brand-dark" aria-hidden="true"></i>Zablokuj do edycji</span><span class="{{ $rowHint }}">Edytować, klonować i usuwać może tylko administrator.</span></span>
                                </label>
                                @if (\Illuminate\Support\Facades\Schema::hasColumn('pages', 'is_global'))
                                    <label class="{{ $row }}">
                                        <input type="hidden" name="is_global" value="0">
                                        <input type="checkbox" name="is_global" value="1" {{ old('is_global', $page->is_global ?? false) ? 'checked' : '' }}>
                                        <span><span class="{{ $rowTitle }}"><i class="fa-solid fa-globe mr-1 text-brand-dark" aria-hidden="true"></i>Podstrona globalna</span><span class="{{ $rowHint }}">Strona jest dostępna pod swoim adresem we wszystkich witrynach sieci (główna i sub-witryny), o ile witryna nie ma własnej strony o tym adresie. Edytujesz ją tylko tutaj. Link do niej w menu sub-witryny dodaj jako własny link.</span></span>
                                    </label>
                                @endif
                            @elseif ($page->is_locked ?? false)
                                <p class="flex items-start gap-2 py-4 text-sm text-amber-900">
                                    <i class="fa-solid fa-lock mt-0.5" aria-hidden="true"></i>
                                    <span>Ta strona jest zablokowana do edycji przez administratora.</span>
                                </p>
                            @endif
                        </div>
                    </section>
                {{-- ==================== DOSTĘPNOŚĆ STRONY ==================== --}}
                @php $currentWip = old('wip_mode', $page->wip_mode); @endphp
                <div class="space-y-5 border-t border-gray-100 pt-6">
                    <div>
                        <p class="text-sm font-bold uppercase tracking-wide text-muted">Dostępność strony</p>
                        <p class="mt-1 text-xs text-muted">Tymczasowo wyłącz stronę lub oznacz, że jest w przygotowaniu. Działa niezależnie od statusu publikacji.</p>
                    </div>

                    {{-- Wyłącz stronę --}}
                    <div class="border-t border-gray-100 pt-5">
                        <label class="flex items-start gap-2">
                            <input type="checkbox" name="is_disabled" value="1" {{ old('is_disabled', $page->is_disabled ?? false) ? 'checked' : '' }}
                                class="mt-0.5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark" data-disable-toggle>
                            <span>
                                <span class="block text-sm font-bold">Wyłącz stronę</span>
                                <span class="block text-xs text-muted">Odwiedzający zamiast treści zobaczą pełnoekranowy komunikat, że strona jest tymczasowo niedostępna. Wyłączenie obejmuje także wszystkie podstrony tej strony.</span>
                            </span>
                        </label>
                        <div class="mt-3 sm:pl-6" data-disable-message>
                            <label for="disabled_message" class="mb-1 block text-sm font-bold">Komunikat <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <textarea id="disabled_message" name="disabled_message" rows="2" placeholder="{{ \App\Models\Page::DEFAULT_DISABLED_MESSAGE }}"
                                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">{{ old('disabled_message', $page->disabled_message) }}</textarea>
                            <p class="mt-1 text-xs text-muted">Zostaw puste, aby użyć domyślnego komunikatu.</p>
                            @error('disabled_message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Strona w przygotowaniu --}}
                    <div class="border-t border-gray-100 pt-5">
                        <p class="text-sm font-bold">Strona w przygotowaniu</p>
                        <p class="mb-3 text-xs text-muted">Oznacz, że trwają prace nad stroną — wybierz, jak poinformować odwiedzających.</p>

                        <div class="space-y-2" data-wip-modes>
                            <label class="flex items-start gap-2">
                                <input type="radio" name="wip_mode" value="" {{ ! $currentWip ? 'checked' : '' }}
                                    class="mt-0.5 border-gray-500 text-brand-dark focus:ring-brand-dark">
                                <span class="text-sm">Wyłączone <span class="text-muted">— strona działa normalnie</span></span>
                            </label>
                            @foreach (\App\Models\Page::WIP_MODES as $value => $label)
                                <label class="flex items-start gap-2">
                                    <input type="radio" name="wip_mode" value="{{ $value }}" {{ $currentWip === $value ? 'checked' : '' }}
                                        class="mt-0.5 border-gray-500 text-brand-dark focus:ring-brand-dark">
                                    <span class="text-sm">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('wip_mode') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

                        <div class="mt-3 sm:pl-6 {{ $currentWip ? '' : 'hidden' }}" data-wip-message>
                            <label for="wip_message" class="mb-1 block text-sm font-bold">Treść komunikatu <span class="font-normal text-muted">(opcjonalnie)</span></label>
                            <textarea id="wip_message" name="wip_message" rows="2" placeholder="{{ \App\Models\Page::DEFAULT_WIP_NOTICE_MESSAGE }}"
                                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">{{ old('wip_message', $page->wip_message) }}</textarea>
                            <p class="mt-1 text-xs text-muted">Zostaw puste, aby użyć domyślnego komunikatu dla wybranego trybu.</p>
                            @error('wip_message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
                    </div>
                </details>
            </div>

            {{-- ============ PRAWA KOLUMNA: publikacja, dostępność treści, miejsce w serwisie ============ --}}
            <aside class="space-y-4 lg:sticky lg:top-4 lg:max-h-[calc(100vh-2rem)] lg:overflow-y-auto lg:pb-1" aria-label="Publikacja i miejsce strony">
                @php
                    $row = 'flex cursor-pointer items-start gap-4 py-3';
                    $rowTitle = 'block text-[15px] font-bold text-ink';
                    $rowHint = 'mt-0.5 block text-sm leading-snug text-muted';
                    $groupTitle = 'text-sm font-bold uppercase tracking-widest text-muted';
                @endphp
                <div class="rounded-md bg-white p-5" data-pe-tab="publikacja" data-pe-toggles
                    x-data="{ pub: {{ old('is_published', $page->is_published ?? true) ? 'true' : 'false' }} }">
                    {{-- 1. Publikacja --}}
                    <section aria-labelledby="grp-publikacja">
                        <h3 id="grp-publikacja" class="{{ $groupTitle }}">Publikacja</h3>
                        <div class="mt-2 divide-y divide-gray-100">
                            <div>
                                <label class="{{ $row }}" data-pe-lock="publish">
                                    <input type="checkbox" name="is_published" value="1" {{ old('is_published', $page->is_published ?? true) ? 'checked' : '' }} @change="pub = $event.target.checked">
                                    <span><span class="{{ $rowTitle }}">Opublikowana</span><span class="{{ $rowHint }}">Strona jest dostępna publicznie.</span></span>
                                </label>
                                {{-- Harmonogram: data i godzina pierwszego pokazania strony --}}
                                <div x-show="pub" x-cloak class="mb-3 rounded-lg bg-gray-50 p-3" data-pe-lock="schedule">
                                    <label for="publish_at" class="mb-1.5 block text-sm font-bold text-ink"><i class="fa-regular fa-clock mr-1 text-brand-dark" aria-hidden="true"></i>Opublikuj dopiero od <span class="font-normal text-muted">(opcjonalnie)</span></label>
                                    <input type="datetime-local" id="publish_at" name="publish_at" value="{{ old('publish_at', $page->publish_at?->format('Y-m-d\TH:i')) }}" class="rounded-lg border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                    @error('publish_at') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                    <p class="mt-2 text-xs text-muted">Puste = widoczna natychmiast. Podaj datę, aby strona pojawiła się publicznie dopiero od tej chwili.</p>
                                </div>
                                <div data-pe-lock="schedule">
                                @include('admin.partials.unpublish-field', ['model' => $page])
                                @if (\App\Models\Page::hasExpiryDateColumn())
                                    @include('admin.partials.expiry-fields', ['model' => $page])
                                @endif
                                </div>
                            </div>
                            <label class="{{ $row }}" data-pe-lock="publish">
                                <input type="checkbox" name="is_archived" value="1" {{ old('is_archived', $page->is_archived ?? false) ? 'checked' : '' }}>
                                <span><span class="{{ $rowTitle }}"><i class="fa-solid fa-clock-rotate-left mr-1 text-muted" aria-hidden="true"></i>Treść archiwalna</span><span class="{{ $rowHint }}">Pokazuje baner, że treść może być nieaktualna (pozostaje w wyszukiwarce).</span></span>
                            </label>
                        </div>
                    </section>
                    <div class="mt-4 space-y-2 border-t border-gray-100 pt-4">
                        @if ($page->exists)
                            <button type="submit" name="stay" value="1" class="pe-btn pe-btn-primary w-full justify-center"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Zapisz</button>
                            <button type="submit" class="pe-btn w-full justify-center"><i class="fa-solid fa-check" aria-hidden="true"></i>Zapisz i zamknij</button>
                        @else
                            <button type="submit" class="pe-btn pe-btn-primary w-full justify-center"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Zapisz</button>
                        @endif
                        <button type="submit" name="draft" value="1" class="pe-btn pe-btn-ghost w-full justify-center"><i class="fa-solid fa-pen-ruler" aria-hidden="true"></i>Zapisz wersję roboczą</button>
                        <p class="text-xs text-muted">Wersja robocza nie jest widoczna publicznie — opublikujesz ją później.</p>
                        <div class="flex flex-wrap justify-between gap-2 pt-1">
                            <a href="{{ $isPersonForm ? route('admin.osoby.index') : route('admin.podstrony.index') }}" class="pe-btn pe-btn-ghost"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Anuluj</a>
                            @if ($page->exists && ! $page->is_system && ! $page->is_locked)
                                <button type="submit" form="page-delete-form" class="pe-btn pe-btn-ghost pe-btn-danger" onclick="return confirm(@js('Przenieść stronę „'.$page->title.'” do kosza?'));"><i class="fa-solid fa-trash-can" aria-hidden="true"></i>Do kosza</button>
                            @endif
                        </div>
                    </div>
                </div>

                <div data-pe-tab="tresc" data-hide-for-link @class(['hidden' => $isLinkType])>
                    @include('admin.content-a11y.panel', ['html' => old('content', $page->content), 'formId' => 'page-edit-form'])
                </div>

                <section class="rounded-md bg-white p-5" data-pe-tab="ogolne" data-pe-lock="placement" data-pe-toggles aria-labelledby="grp-miejsce">
                    <h2 id="grp-miejsce" class="{{ $groupTitle }}">Miejsce w serwisie</h2>
                    <div class="mt-3">
                    <div class="space-y-4">
                        <div>
                            <label for="parent_id" class="mb-1 block text-sm font-bold">Nadrzędna strona</label>
                            <select id="parent_id" name="parent_id" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                                <option value="">— brak (strona główna) —</option>
                                @foreach ($parentOptions as $option)
                                    <option value="{{ $option->id }}" {{ (int) old('parent_id', $page->parent_id ?? request('parent_id')) === $option->id ? 'selected' : '' }}>
                                        {{ $option->title }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-muted">Strony z tym samym rodzicem tworzą wspólne, osobne podmenu.</p>
                            @error('parent_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="project_id" class="mb-1 block text-sm font-bold">Powiąż z działaniem</label>
                            <select id="project_id" name="project_id" data-project-select class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                                <option value="">— brak —</option>
                                @foreach ($projectOptions as $option)
                                    <option value="{{ $option->id }}" {{ (int) old('project_id', $page->project_id) === $option->id ? 'selected' : '' }}>
                                        {{ $option->title }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-muted">Strona zachowa własny adres, a dodatkowo pojawi się na stronie projektu.</p>
                            @error('project_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="{{ $hasProject ? '' : 'hidden' }}" data-project-display-wrap>
                            <label for="project_display" class="mb-1 block text-sm font-bold">Jak pokazać na stronie działania</label>
                            <select id="project_display" name="project_display" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                                @foreach (\App\Models\Page::PROJECT_DISPLAYS as $value => $label)
                                    <option value="{{ $value }}" {{ old('project_display', $page->project_display ?? 'link') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-muted">Jako sam odnośnik, jako zakładka albo jako sekcja w treści projektu.</p>
                            @error('project_display') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="order" class="mb-1 block text-sm font-bold">Kolejność</label>
                            <input type="number" id="order" name="order" min="0" value="{{ old('order', $page->order) }}"
                                class="w-28 rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                            <p class="mt-1 text-xs text-muted">Mniejsza liczba = wyżej.</p>
                        </div>
                    </div>
                    </div>
                    {{-- 2. Menu i nawigacja --}}
                    <section aria-labelledby="grp-menu" class="mt-4">
                        <h3 id="grp-menu" class="{{ $groupTitle }}">Menu i nawigacja</h3>
                        <div class="mt-2 divide-y divide-gray-100">
                            <label class="{{ $row }}">
                                <input type="checkbox" name="show_in_menu" value="1" {{ old('show_in_menu', $page->show_in_menu ?? true) ? 'checked' : '' }}>
                                <span><span class="{{ $rowTitle }}">Dodaj do menu</span><span class="{{ $rowHint }}">Tylko strony główne (bez rodzica i działania) trafiają do nawigacji.</span></span>
                            </label>
                            <label class="{{ $row }}">
                                <input type="checkbox" name="hide_in_menu" value="1" {{ old('hide_in_menu', $page->hide_in_menu ?? false) ? 'checked' : '' }}>
                                <span><span class="{{ $rowTitle }}">Ukryj w menu</span><span class="{{ $rowHint }}">Strona jest opublikowana i działa pod swoim adresem, ale nie ma jej w menu głównym, menu bocznym, drzewie działu ani w listach podstron.</span></span>
                            </label>
                            <label class="{{ $row }}">
                                <input type="checkbox" name="hide_in_sitemap" value="1" {{ old('hide_in_sitemap', $page->hide_in_sitemap ?? false) ? 'checked' : '' }}>
                                <span><span class="{{ $rowTitle }}">Ukryj na mapie strony</span><span class="{{ $rowHint }}">Strona działa pod swoim adresem, ale nie pojawia się na mapie strony ani w sitemap.xml (np. strony testowe).</span></span>
                            </label>
                        </div>
                    </section>
                </section>
            </aside>
        </form>
        @if ($page->exists && ! $page->is_system && ! $page->is_locked)
            <form id="page-delete-form" method="POST" action="{{ route('admin.podstrony.destroy', $page) }}" class="hidden">@csrf @method('DELETE')</form>
            @if ($page->exists && $page->children()->exists())
                <form id="page-nav-copy-form" method="POST" action="{{ route('admin.podstrony.styl-na-podstrony', $page) }}" class="hidden">@csrf</form>
                <form id="page-settings-copy-form" method="POST" action="{{ route('admin.podstrony.ustawienia-na-podstrony', $page) }}" class="hidden">@csrf</form>
            @endif
        @endif

        @if ($page->exists)
            {{-- Pliki, galeria i ETR mają własne formularze (poza formularzem strony) — zwijane sekcje pod treścią. --}}
            <div class="mt-6 space-y-6 lg:pr-[22.5rem]" data-pe-tab="pliki" data-pe-after-form>
            <details id="pe-files" class="pe-section rounded-md bg-white" data-pe-section="pliki" data-hide-for-link data-wspolpraca-tab @class(['hidden' => $isLinkType || $currentType === 'wspolpraca'])>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-base font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span>Pliki do pobrania @if ($page->attachments->isNotEmpty())<span class="font-normal text-muted">({{ $page->attachments->count() }})</span>@endif</span>
                    <i class="fa-solid fa-chevron-down text-sm text-muted transition-transform" aria-hidden="true"></i>
                </summary>
                <div class="border-t border-gray-100 p-4">
                @include('admin.partials.attachments', [
                    'attachments' => $page->attachments,
                    'storeRoute' => route('admin.podstrony.pliki.store', $page),
                    'brandSections' => $page->isBrandAssets() ? ($page->brand_sections ?? []) : [],
                ])
                </div>
            </details>
            <details class="pe-section rounded-md bg-white" data-pe-section="galeria" data-hide-for-link data-wspolpraca-tab @class(['hidden' => $isLinkType || $currentType === 'wspolpraca'])>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-base font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span>Galeria zdjęć @if ($page->images->isNotEmpty())<span class="font-normal text-muted">({{ $page->images->count() }})</span>@endif</span>
                    <i class="fa-solid fa-chevron-down text-sm text-muted transition-transform" aria-hidden="true"></i>
                </summary>
                <div class="border-t border-gray-100 p-4">
                @include('admin.partials.page-images', ['page' => $page])
                </div>
            </details>
            <details class="pe-section rounded-md bg-white" data-pe-section="etr" data-hide-for-link data-wspolpraca-tab @class(['hidden' => $isLinkType || $currentType === 'wspolpraca'])>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-base font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <span>Wersja łatwa do czytania (ETR) @if ($page->etr?->is_enabled)<span class="font-normal text-muted">— włączona</span>@endif</span>
                    <i class="fa-solid fa-chevron-down text-sm text-muted transition-transform" aria-hidden="true"></i>
                </summary>
                <div class="border-t border-gray-100 p-4">
                @php $etrModel = $page->etr; @endphp
                <div class="mb-4 rounded-md bg-brand-light p-4 text-sm text-ink">
                    <strong>Wersja ETR (łatwa do czytania)</strong> — uproszczony tekst dla osób z trudnościami w czytaniu.
                    Gdy włączysz ETR, na tej stronie pojawi się przycisk pozwalający przełączyć się na prostszą wersję.
                    <a href="{{ route('etr.about') }}" target="_blank" class="ml-1 underline hover:text-sky-900">Co to jest ETR? →</a>
                </div>

                <form method="POST" action="{{ route('admin.etr.update', ['type' => 'podstrona', 'id' => $page->id]) }}"
                    class="space-y-5">
                    @csrf @method('PUT')

                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_enabled" value="1"
                            {{ old('is_enabled', $etrModel?->is_enabled ?? false) ? 'checked' : '' }}
                            class="rounded border-gray-500 text-sky-600 focus:ring-sky-500">
                        <span class="font-bold text-ink">Włącz wersję ETR dla tej strony</span>
                    </label>

                    <div>
                        <label for="etr_title" class="mb-1 block text-sm font-bold">Tytuł (uproszczony) <span class="font-normal text-muted">— opcjonalny, zastąpi oryginalny tytuł w widoku ETR</span></label>
                        <input type="text" id="etr_title" name="etr_title"
                            value="{{ old('etr_title', $etrModel?->etr_title) }}"
                            placeholder="{{ $page->title }}"
                            class="w-full rounded border-gray-500 focus:border-sky-500 focus:ring-sky-500">
                    </div>

                    <div>
                        <label for="etr_summary" class="mb-1 block text-sm font-bold">Wstęp <span class="font-normal text-muted">— 1–3 zdania prostym językiem</span></label>
                        <textarea id="etr_summary" name="etr_summary" rows="3"
                            placeholder="Krótkie, proste wyjaśnienie o czym jest ta strona."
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
                            <form method="POST" action="{{ route('admin.etr.destroy', ['type' => 'podstrona', 'id' => $page->id]) }}"
                                onsubmit="return confirm('Usuń całą wersję ETR tej strony?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-sm font-bold text-red-600 hover:text-red-700">Usuń ETR</button>
                            </form>
                        @endif
                    </div>
                </form>
                </div>
            </details>
            @include('admin.partials.pjm-section', ['model' => $page, 'type' => 'podstrona', 'hidden' => $isLinkType || $currentType === 'wspolpraca', 'attrs' => 'data-hide-for-link data-wspolpraca-tab'])
            </div>
        @endif
    </div>{{-- /page-form-tabs --}}

    <script>
        (function () {
            // --- Type-specific fields (event / schedule) -------------------
            const typeSelect = document.querySelector('[data-page-type-select]');
            const eventFields = document.querySelector('[data-event-fields]');
            const scheduleFields = document.querySelector('[data-schedule-fields]');
            const aboutFields = document.querySelector('[data-about-fields]');
            const faqFields = document.querySelector('[data-faq-fields]');
            const bipMoveFields = document.querySelector('[data-bipmove-fields]');
            const internalFields = document.querySelector('[data-internal-fields]');
            const hubFields = document.querySelector('[data-hub-fields]');
            const legacyFields = document.querySelector('[data-legacy-fields]');
            const trainingFields = document.querySelector('[data-training-fields]');
            const tilesFields = document.querySelector('[data-tiles-fields]');
            const contentField = document.querySelector('[data-content-field]');
            const brandFields = document.querySelector('[data-brand-fields]');
            const aboutPersonFields = document.querySelector('[data-about-person-fields]');
            const cooperationFields = document.querySelector('[data-cooperation-fields]');
            if (typeSelect) {
                typeSelect.addEventListener('change', function () {
                    if (eventFields) eventFields.classList.toggle('hidden', typeSelect.value !== 'event');
                    if (scheduleFields) scheduleFields.classList.toggle('hidden', typeSelect.value !== 'schedule');
                    if (aboutFields) aboutFields.classList.toggle('hidden', typeSelect.value !== 'about');
                    if (faqFields) faqFields.classList.toggle('hidden', typeSelect.value !== 'faq');
                    if (bipMoveFields) bipMoveFields.classList.toggle('hidden', typeSelect.value !== 'bip_move');
                    if (internalFields) internalFields.classList.toggle('hidden', ! ['internal', 'internal_hub'].includes(typeSelect.value));
                    if (hubFields) hubFields.classList.toggle('hidden', ! ['internal_hub', 'links_hub'].includes(typeSelect.value));
                    if (legacyFields) legacyFields.classList.toggle('hidden', typeSelect.value !== 'legacy');
                    if (trainingFields) trainingFields.classList.toggle('hidden', typeSelect.value !== 'training_institution');
                    document.querySelectorAll('[data-type-fields]').forEach((el) => el.classList.toggle('hidden', el.dataset.typeFields !== typeSelect.value));
                    if (brandFields) brandFields.classList.toggle('hidden', typeSelect.value !== 'brand_assets');
                    if (aboutPersonFields) aboutPersonFields.classList.toggle('hidden', typeSelect.value !== 'about_person');
                    if (cooperationFields) cooperationFields.classList.toggle('hidden', typeSelect.value !== 'wspolpraca');
                    // Kafelki dostępne dla każdego typu strony
                    if (contentField) contentField.classList.toggle('hidden', ['about', 'bip_move', 'wspolpraca', 'contact', 'intro'].includes(typeSelect.value));
                    document.querySelectorAll('[data-hide-for]').forEach((el) => el.classList.toggle('hidden', el.dataset.hideFor.split(' ').includes(typeSelect.value)));
                    const contactFields = document.querySelector('[data-contact-fields]');
                    if (contactFields) contactFields.classList.toggle('hidden', typeSelect.value !== 'contact');
                    document.querySelectorAll('[data-wspolpraca-tab]').forEach(function (btn) {
                        const isWspolpraca = typeSelect.value === 'wspolpraca';
                        btn.classList.toggle('hidden', isWspolpraca);
                    });
                    // Galeria „O organizacji" jest osobna — ukryj generyczny przełącznik dla tego typu.
                    document.querySelectorAll('[data-gallery-toggle]').forEach(function (el) {
                        el.classList.toggle('hidden', ['about', 'contact'].includes(typeSelect.value));
                    });
                    // Typy-pozycje menu (przekierowanie, własny link, nagłówek): tylko niezbędne pola — na końcu, żeby wygrać z regułami wyżej.
                    const isLinkType = @json($linkTypes).includes(typeSelect.value);
                    document.querySelectorAll('[data-hide-for-link]').forEach(function (el) {
                        if (isLinkType) el.classList.add('hidden');
                        else if (el.matches('[data-access-level-section]')) el.classList.toggle('hidden', ['internal', 'internal_hub', 'brand_assets'].includes(typeSelect.value));
                        else if (! el.matches('[data-content-field], [data-hide-for], [data-gallery-toggle]')) el.classList.remove('hidden');
                    });
                });
            }

            // --- Generic repeaters (about-page sections) ------------------
            document.querySelectorAll('[data-repeater]').forEach(function (rep) {
                const rows = rep.querySelector('[data-repeater-rows]');
                const template = rep.querySelector('[data-repeater-template]');
                const addBtn = rep.querySelector('[data-repeater-add]');
                if (!rows || !template) return;
                let nextIndex = rows.querySelectorAll('[data-repeater-row]').length;

                if (addBtn) {
                    addBtn.addEventListener('click', function () {
                        const html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
                        const wrapper = document.createElement('div');
                        wrapper.innerHTML = html.trim();
                        rows.appendChild(wrapper.firstElementChild);
                    });
                }
                const sectionTemplate = rep.querySelector('[data-repeater-section-template]');
                const addSectionBtn = rep.querySelector('[data-repeater-add-section]');
                if (addSectionBtn && sectionTemplate) {
                    addSectionBtn.addEventListener('click', function () {
                        const wrapper = document.createElement('div');
                        wrapper.innerHTML = sectionTemplate.innerHTML.replace(/__INDEX__/g, String(nextIndex++)).trim();
                        const row = wrapper.firstElementChild;
                        rows.appendChild(row);
                        const input = row.querySelector('input'); if (input) input.focus();
                    });
                }
                // Przelicz indeksy nazw pól wg kolejności w DOM, aby zapisana
                // kolejność odpowiadała tej na ekranie (po przenoszeniu wierszy).
                const reindex = function () {
                    rows.querySelectorAll('[data-repeater-row]').forEach(function (row, n) {
                        row.querySelectorAll('[name]').forEach(function (el) {
                            el.name = el.name.replace(/^([^\[]+)\[[^\]]*\]/, '$1[' + n + ']');
                        });
                    });
                };

                rep.addEventListener('click', function (e) {
                    const remove = e.target.closest('[data-repeater-remove]');
                    if (remove) {
                        const row = remove.closest('[data-repeater-row]');
                        if (row) row.remove();
                        return;
                    }
                    const move = e.target.closest('[data-repeater-move]');
                    if (move) {
                        const row = move.closest('[data-repeater-row]');
                        if (!row) return;
                        if (move.dataset.repeaterMove === 'up' && row.previousElementSibling) {
                            rows.insertBefore(row, row.previousElementSibling);
                        } else if (move.dataset.repeaterMove === 'down' && row.nextElementSibling) {
                            rows.insertBefore(row.nextElementSibling, row);
                        }
                        reindex();
                    }
                });
            });

            // --- "Dodaj / zarządzaj plikami" → otwórz sekcję Pliki ---
            const gotoFiles = document.querySelector('[data-goto-files]');
            if (gotoFiles) {
                gotoFiles.addEventListener('click', function () {
                    const files = document.getElementById('pe-files');
                    if (files) { files.open = true; files.scrollIntoView({ behavior: 'smooth', block: 'start' }); files.querySelector('summary')?.focus(); }
                });
            }

            // --- About section order (move up / down) ---------------------
            const orderList = document.getElementById('about-section-order-list');
            if (orderList) {
                const renumber = function () {
                    [...orderList.children].forEach(function (li, index) {
                        const input = li.querySelector('input[type="hidden"]');
                        if (input) input.value = index;
                    });
                };
                orderList.addEventListener('click', function (event) {
                    const button = event.target.closest('[data-move]');
                    if (!button) return;
                    const li = button.closest('li');
                    const sibling = button.dataset.move === 'up' ? li.previousElementSibling : li.nextElementSibling;
                    if (sibling) {
                        if (button.dataset.move === 'up') {
                            orderList.insertBefore(li, sibling);
                        } else {
                            orderList.insertBefore(sibling, li);
                        }
                        renumber();
                    }
                });
                renumber();
            }

            // --- Repeatable schedule rows ---------------------------------
            if (scheduleFields) {
                const rows = scheduleFields.querySelector('[data-schedule-rows]');
                const template = scheduleFields.querySelector('[data-schedule-template]');
                const addBtn = scheduleFields.querySelector('[data-schedule-add]');
                let nextIndex = rows ? rows.querySelectorAll('[data-schedule-row]').length : 0;

                const addRow = function () {
                    const html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
                    const wrapper = document.createElement('div');
                    wrapper.innerHTML = html.trim();
                    rows.appendChild(wrapper.firstElementChild);
                };

                if (addBtn) addBtn.addEventListener('click', addRow);

                scheduleFields.addEventListener('click', function (e) {
                    const remove = e.target.closest('[data-schedule-remove]');
                    if (remove) {
                        const row = remove.closest('[data-schedule-row]');
                        if (row) row.remove();
                    }
                });

                if (rows && rows.querySelectorAll('[data-schedule-row]').length === 0) {
                    addRow();
                }

                // Highlight the "not published yet" box while its toggle is on.
                const pendingToggle = scheduleFields.querySelector('[data-schedule-pending-toggle]');
                const pendingBox = scheduleFields.querySelector('[data-schedule-pending-box]');
                if (pendingToggle && pendingBox) {
                    const syncPending = function () {
                        pendingBox.classList.toggle('bg-amber-50', pendingToggle.checked);
                        pendingBox.classList.toggle('bg-gray-50', !pendingToggle.checked);
                    };
                    pendingToggle.addEventListener('change', syncPending);
                    syncPending();
                }
            }

            // --- Availability: reveal each message box only when active ----
            const disableToggle = document.querySelector('[data-disable-toggle]');
            const disableMessage = document.querySelector('[data-disable-message]');
            if (disableToggle && disableMessage) {
                const syncDisable = function () { disableMessage.classList.toggle('hidden', !disableToggle.checked); };
                disableToggle.addEventListener('change', syncDisable);
                syncDisable();
            }

            const wipMessage = document.querySelector('[data-wip-message]');
            const wipRadios = document.querySelectorAll('[data-wip-modes] input[name="wip_mode"]');
            if (wipMessage && wipRadios.length) {
                const syncWip = function () {
                    const selected = document.querySelector('[data-wip-modes] input[name="wip_mode"]:checked');
                    wipMessage.classList.toggle('hidden', !selected || selected.value === '');
                };
                wipRadios.forEach(function (r) { r.addEventListener('change', syncWip); });
                syncWip();
            }

            // --- Show the project-display choice only when a project is set -
            const projectSelect = document.querySelector('[data-project-select]');
            const displayWrap = document.querySelector('[data-project-display-wrap]');
            if (projectSelect && displayWrap) {
                projectSelect.addEventListener('change', function () {
                    displayWrap.classList.toggle('hidden', projectSelect.value === '');
                });
            }

            // --- Karty znikające bez zawartości (Treść, Pola typu strony) ----
            // Karta z data-pe-autohide chowa się, gdy dla wybranego typu i układu nie zostało w niej żadne widoczne pole.
            function syncAutohide() {
                document.querySelectorAll('[data-pe-autohide]').forEach(function (card) {
                    if (card.classList.contains('pe-tab-off')) return; // ukryta zakładka: zmierzymy po jej pokazaniu
                    card.hidden = false;
                    card.hidden = ! Array.from(card.children).some(function (el) {
                        return ! el.matches('script, style, template, [data-pe-autohide-title]') && el.offsetHeight > 0;
                    });
                });
            }
            syncAutohide();
            if (typeSelect) typeSelect.addEventListener('change', function () { setTimeout(syncAutohide, 0); });
            document.getElementById('page_template')?.addEventListener('change', function () { setTimeout(syncAutohide, 0); });

            // --- Zakładki właściwości strony --------------------------------
            // Każdy blok formularza ma data-pe-tab; widać tylko bloki wybranej zakładki (klasa pe-tab-off chowa resztę).
            // Wybór pamięta sessionStorage, więc po „Zapisz” wraca się do tej samej zakładki. Pole z błędem (walidacja
            // serwera albo przeglądarki) samo otwiera swoją zakładkę.
            (function () {
                const root = document.querySelector('[data-page-form-tabs]');
                const nav = document.querySelector('[data-pe-tabs]');
                const form = document.getElementById('page-edit-form');
                if (! root || ! nav || ! form) return;
                const buttons = Array.from(nav.querySelectorAll('[data-pe-tab-btn]'));
                const blocks = Array.from(root.querySelectorAll('[data-pe-tab]'));
                const storeKey = 'pe-tab:' + (form.getAttribute('action') || '');
                root.setAttribute('data-pe-tabs-on', '');
                nav.hidden = false;
                // W zakładkach sekcje nie są zwijane: nagłówek sekcji zostaje tytułem karty.
                root.querySelectorAll('details.pe-section').forEach(function (d) {
                    d.open = true;
                    d.addEventListener('toggle', function () { if (! d.open) d.open = true; });
                    const sum = d.querySelector(':scope > summary');
                    if (sum) sum.tabIndex = -1;
                });
                const lockedKeys = @json($peLocked ?? []);
                const tabOf = function (el) { const b = el && el.closest('[data-pe-tab]'); return b ? b.dataset.peTab : null; };

                function activate(key, remember) {
                    if (! buttons.some(function (b) { return b.dataset.peTabBtn === key && ! b.hidden; })) {
                        key = (buttons.find(function (b) { return ! b.hidden; }) || buttons[0]).dataset.peTabBtn;
                    }
                    buttons.forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.peTabBtn === key)); });
                    blocks.forEach(function (el) { el.classList.toggle('pe-tab-off', el.dataset.peTab !== key); });
                    // Kolumna formularza bez bloków tej zakładki nie zostawia pustego odstępu.
                    form.querySelectorAll(':scope > div, :scope > aside').forEach(function (col) {
                        col.classList.toggle('pe-tab-off', ! col.querySelector('[data-pe-tab="' + key + '"]'));
                    });
                    if (remember) { try { sessionStorage.setItem(storeKey, key); } catch (e) {} }
                    syncAutohide();
                    // Edytor uruchomiony w ukrytej zakładce trzeba przerysować po jej pokazaniu.
                    if (window.tinymce) {
                        blocks.filter(function (el) { return el.dataset.peTab === key; }).forEach(function (el) {
                            el.querySelectorAll('textarea').forEach(function (ta) { const ed = window.tinymce.get(ta.id); if (ed) { ed.hide(); ed.show(); } });
                        });
                    }
                    window.dispatchEvent(new Event('resize'));
                }
                // Zakładka bez żadnego bloku dla wybranego typu strony (np. SEO przy przekierowaniu) znika z paska.
                function syncButtons() {
                    buttons.forEach(function (b) {
                        const own = blocks.filter(function (el) { return el.dataset.peTab === b.dataset.peTabBtn; });
                        b.hidden = own.length === 0 || own.every(function (el) {
                            return el.classList.contains('hidden') || (el.dataset.peLock || '').split(' ').some(function (k) { return lockedKeys.includes(k); });
                        });
                    });
                    const current = buttons.find(function (b) { return b.getAttribute('aria-pressed') === 'true'; });
                    if (! current || current.hidden) activate('ogolne', false);
                }
                buttons.forEach(function (b) { b.addEventListener('click', function () { activate(b.dataset.peTabBtn, true); }); });
                if (typeSelect) typeSelect.addEventListener('change', function () { setTimeout(syncButtons, 0); });

                // Błędy z serwera: kropka na zakładce i otwarcie pierwszej zakładki z błędem.
                let start = null;
                try { start = sessionStorage.getItem(storeKey); } catch (e) {}
                if (@json($errors->any())) {
                    let firstErr = null;
                    root.querySelectorAll('p.text-red-600, p.text-red-700').forEach(function (p) {
                        const key = tabOf(p);
                        const btn = key && buttons.find(function (b) { return b.dataset.peTabBtn === key; });
                        if (! btn) return;
                        firstErr = firstErr || key;
                        if (! btn.querySelector('.pe-tab-err')) btn.insertAdjacentHTML('beforeend', '<span class="pe-tab-err" aria-hidden="true"></span><span class="sr-only">(są błędy)</span>');
                    });
                    start = firstErr || start;
                }
                syncButtons();
                activate(start || 'ogolne', false);

                // Walidacja przeglądarki (np. pusty tytuł) w ukrytej zakładce: pokaż zakładkę z tym polem.
                form.addEventListener('invalid', function (e) {
                    const key = tabOf(e.target);
                    if (key) { activate(key, false); setTimeout(function () { e.target.focus(); }, 0); }
                }, true);
            })();

            // --- Zwijane sekcje --------------------------------------------
            // Sekcja z błędem walidacji otwiera się sama (i dostaje kropkę w nagłówku).
            const hasErrors = @json($errors->any());
            document.querySelectorAll('.pe-section').forEach(function (section) {
                if (hasErrors && section.querySelector('p.text-red-600, p.text-red-700')) {
                    section.open = true;
                    const summary = section.querySelector('summary > span');
                    if (summary && ! summary.querySelector('[data-pe-error]')) {
                        summary.insertAdjacentHTML('beforeend', ' <span data-pe-error class="ml-1 inline-block h-2 w-2 rounded-full bg-red-600 align-middle" aria-hidden="true"></span><span class="sr-only">(są błędy w tej sekcji)</span>');
                    }
                }
                // Edytor uruchomiony w zwiniętej sekcji może się źle wyrysować — przerysuj po otwarciu.
                section.addEventListener('toggle', function () {
                    if (! section.open || ! window.tinymce) return;
                    section.querySelectorAll('textarea').forEach(function (ta) {
                        const ed = window.tinymce.get(ta.id);
                        if (ed) { ed.hide(); ed.show(); }
                    });
                    window.dispatchEvent(new Event('resize'));
                });
            });
        })();
    </script>

    {{-- Lekki WYSIWYG (TinyMCE) na odpowiedziach FAQ — także dla nowo dodanych wierszy. --}}
    <script>
        (function () {
            const container = document.querySelector('[data-faq-fields]');
            if (!container) return;

            function initOne(ta) {
                if (ta.dataset.mceReady) return;
                ta.dataset.mceReady = '1';
                window.tinymce.init({
                    target: ta,
                    license_key: 'gpl',
                    menubar: false,
                    statusbar: false,
                    branding: false,
                    convert_urls: false,
                    height: 200,
                    plugins: 'link lists autolink',
                    toolbar: 'bold italic | bullist numlist | link unlink | removeformat',
                    link_default_target: '_blank',
                    link_assume_external_targets: true,
                    setup: function (ed) { ed.on('change keyup', function () { ed.save(); }); },
                });
            }

            function initAll() {
                container.querySelectorAll('textarea[data-faq-answer]').forEach(initOne);
            }

            function withTiny(cb) {
                if (window.tinymce) return cb();
                window.__tinymceInitQueue = window.__tinymceInitQueue || [];
                window.__tinymceInitQueue.push(cb);
                if (!window.__tinymceLoading) {
                    window.__tinymceLoading = true;
                    const s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js';
                    s.referrerPolicy = 'origin';
                    s.onload = function () { (window.__tinymceInitQueue || []).forEach(function (f) { f(); }); window.__tinymceInitQueue = []; };
                    document.head.appendChild(s);
                }
            }

            withTiny(function () {
                initAll();
                const rows = container.querySelector('[data-repeater-rows]');
                if (rows && window.MutationObserver) {
                    new MutationObserver(initAll).observe(rows, { childList: true });
                }
            });

            // Wstawianie linku do podstrony w serwisie w aktywne pole odpowiedzi.
            const pageLink = container.querySelector('[data-faq-page-link]');
            if (pageLink) {
                pageLink.addEventListener('change', function () {
                    var url = this.value;
                    var title = this.selectedOptions[0] ? this.selectedOptions[0].dataset.title : url;
                    this.selectedIndex = 0;
                    if (!url || !window.tinymce) return;

                    var ed = window.tinymce.activeEditor;
                    if (ed && ed.targetElm && ed.targetElm.matches && ed.targetElm.matches('textarea[data-faq-answer]')) {
                        ed.insertContent('<a href="' + url + '">' + title + '</a>');
                        ed.save();
                    } else {
                        alert('Najpierw kliknij w treść odpowiedzi, w której chcesz wstawić link.');
                    }
                });
            }

            // Przepisz treść edytorów do textarea tuż przed wysłaniem formularza.
            const form = container.closest('form');
            if (form) form.addEventListener('submit', function () { if (window.tinymce) window.tinymce.triggerSave(); });
        })();

    </script>

    <script>
        // Sekcje pól typów (type_data) powtarzają nazwy pól (np. type_data[lead]) —
        // ukryte sekcje innych typów nie mogą nadpisać wartości z aktywnej sekcji
        // (PHP bierze ostatnie pole o danej nazwie). Przy wysyłce wyłączamy ich pola.
        (function () {
            const form = document.getElementById('page-edit-form');
            if (!form) return;
            form.addEventListener('submit', function () {
                form.querySelectorAll('[data-type-fields].hidden').forEach(function (section) {
                    section.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = true; el.dataset.tdDisabled = '1'; });
                });
            });
            // Powrót przyciskiem „Wstecz” (bfcache) — przywróć pola.
            window.addEventListener('pageshow', function () {
                form.querySelectorAll('[data-td-disabled]').forEach(function (el) { el.disabled = false; delete el.dataset.tdDisabled; });
            });
        })();
    </script>
@endsection
