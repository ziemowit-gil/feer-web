@extends('admin.layout')

@section('title', 'Nowa strona')

{{--
    Krótki kreator nowej strony (przy edytorze blokowym): tylko to, czego trzeba, żeby stronę założyć — tytuł, typ,
    miejsce w serwisie, menu, publikacja i układ startowy. Zapis idzie do PageController::store (block_first=1),
    który od razu otwiera edytor blokowy. Pozostałe ustawienia (zdjęcie, terminy, dostęp, SEO) są w edycji strony
    i w panelu bocznym edytora; pełny formularz od razu: ?pelny=1.
--}}
@php
    $parentsById = $parentOptions->keyBy('id');
    // Ścieżka strony w drzewie („Fundacja › Zespół”), żeby odróżnić strony o tej samej nazwie.
    $pathOf = function ($p) use ($parentsById) {
        $parts = [$p->title];
        $seen = [$p->id => true];
        while ($p->parent_id && ($p = $parentsById->get($p->parent_id)) && ! isset($seen[$p->id])) {
            $seen[$p->id] = true;
            array_unshift($parts, $p->title);
        }

        return implode(' › ', $parts);
    };
    $parentList = $parentOptions->map(fn ($p) => ['id' => $p->id, 'label' => $pathOf($p)])->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values();
    $selectedParent = (string) old('parent_id', $page->parent_id);
    $selectedType = old('type', array_key_exists('standard', $typeOptions) ? 'standard' : array_key_first($typeOptions));
    $publishNow = old('publish', 'draft') === 'now';
    $input = 'w-full rounded border-gray-500 text-base focus:border-brand-dark focus:ring-brand-dark';
@endphp

@section('content')
    <div class="mx-auto max-w-3xl">
        <header class="mb-6">
            <p class="text-xs font-bold uppercase tracking-widest text-muted">Strony</p>
            <h1 class="mt-1 text-3xl font-bold text-ink">Nowa strona</h1>
            <p class="mt-2 text-sm text-gray-700">Podaj nazwę i miejsce strony. Treść dodasz zaraz w edytorze blokowym, a zdjęcie, terminy, dostęp i SEO ustawisz później w edycji strony.</p>
        </header>

        @if ($errors->any())
            <div role="alert" class="mb-6 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-bold">Popraw zaznaczone pola:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.podstrony.store') }}" class="space-y-8" data-page-quick-create>
            @csrf
            <input type="hidden" name="block_first" value="1">
            @if ($page->project_id)
                <input type="hidden" name="project_id" value="{{ $page->project_id }}">
                <input type="hidden" name="project_display" value="{{ $page->project_display }}">
            @endif

            {{-- 1. Nazwa --}}
            <section class="bg-white p-5 sm:p-6" aria-labelledby="qc-name-h">
                <h2 id="qc-name-h" class="text-lg font-bold text-ink"><span class="text-brand-dark">1.</span> Nazwa strony</h2>
                <div class="mt-4">
                    <label for="title" class="mb-1 block text-sm font-bold">Tytuł</label>
                    <input type="text" id="title" name="title" value="{{ old('title', $page->title) }}" required maxlength="255" autofocus
                        class="{{ $input }}" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                    @error('title') <p id="title-error" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="mt-4">
                    <label for="slug" class="mb-1 block text-sm font-bold">Adres strony <span class="font-normal text-gray-700">(opcjonalnie)</span></label>
                    <div class="flex items-center gap-2">
                        <span class="text-gray-700" aria-hidden="true">/</span>
                        <input type="text" id="slug" name="slug" value="{{ old('slug') }}" maxlength="255" placeholder="zostanie utworzony z tytułu"
                            aria-describedby="slug-help" class="{{ $input }}">
                    </div>
                    <p id="slug-help" class="mt-1 text-xs text-gray-700">Zostaw puste, a adres powstanie z tytułu, np. „O nas” → /o-nas.</p>
                </div>
            </section>

            {{-- 2. Rodzaj i miejsce --}}
            <section class="bg-white p-5 sm:p-6" aria-labelledby="qc-place-h">
                <h2 id="qc-place-h" class="text-lg font-bold text-ink"><span class="text-brand-dark">2.</span> Rodzaj i miejsce w serwisie</h2>
                @php
                    // Wybór typu jak w pełnym formularzu: okno z kartami (ikona, nazwa, opis), grupami i wyszukiwarką.
                    // Natywny <select> zostaje ukryty i niesie wartość formularza.
                    $typeCards = [];
                    foreach ($typeOptions as $value => $label) {
                        $typeCards[$value] = [
                            'full' => $label,
                            'name' => trim(\Illuminate\Support\Str::before($label, ' (')),
                            'desc' => \Illuminate\Support\Str::contains($label, ' (') ? rtrim(\Illuminate\Support\Str::after($label, ' ('), ')') : '',
                            'icon' => \App\Models\Page::typeIcons()[$value] ?? 'fa-file-lines',
                        ];
                    }
                    $typeGroups = array_filter(array_map(fn ($keys) => array_values(array_filter($keys, fn ($k) => isset($typeCards[$k]))), \App\Models\Page::typeGroups()));
                @endphp
                <div class="mt-4" data-quick-type-picker>
                    <select id="type" name="type" class="sr-only" tabindex="-1" aria-hidden="true">
                        @foreach ($typeCards as $value => $card)
                            <option value="{{ $value }}" @selected($selectedType === $value)>{{ $card['full'] }}</option>
                        @endforeach
                    </select>
                    @include('admin.partials.modal-picker', [
                        'pickerId' => 'type-picker', 'title' => 'Typ strony', 'options' => $typeCards, 'groups' => $typeGroups,
                        'current' => $selectedType, 'carrier' => ['select' => 'type'],
                    ])
                    <p id="type-help" class="mt-1 text-xs text-gray-700">Zwykle „Standardowa”. „Zmień” otwiera okno z typami w grupach i wyszukiwarką. Pola typu (np. termin wydarzenia) uzupełnisz w edytorze.</p>
                    @error('type') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="parent_id" class="mb-1 block text-sm font-bold">Strona nadrzędna</label>
                        <select id="parent_id" name="parent_id" aria-describedby="parent-help" class="{{ $input }}" @unless ($topLevelAllowed) required @endunless>
                            @if ($topLevelAllowed)
                                <option value="">Brak: najwyższy poziom</option>
                            @else
                                <option value="" disabled @selected($selectedParent === '')>Wybierz stronę z Twojego działu</option>
                            @endif
                            @foreach ($parentList as $p)
                                <option value="{{ $p['id'] }}" @selected($selectedParent === (string) $p['id'])>{{ $p['label'] }}</option>
                            @endforeach
                        </select>
                        <p id="parent-help" class="mt-1 text-xs text-gray-700">Pod którą stroną ma się znaleźć (np. „Fundacja”).</p>
                        @error('parent_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-4 flex items-start gap-3">
                    <input type="checkbox" id="show_in_menu" name="show_in_menu" value="1" @checked(old('show_in_menu', true))
                        class="mt-1 h-5 w-5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                    <label for="show_in_menu" class="text-sm"><span class="font-bold">Pokaż w menu</span> <span class="block text-gray-700">Strona pojawi się w menu pod stroną nadrzędną.</span></label>
                </div>
            </section>

            {{-- 3. Treść na start --}}
            <section class="bg-white p-5 sm:p-6" aria-labelledby="qc-start-h">
                <h2 id="qc-start-h" class="text-lg font-bold text-ink"><span class="text-brand-dark">3.</span> Treść na start</h2>
                @include('admin.pages.partials.start-layout')
            </section>

            {{-- 4. Publikacja --}}
            <fieldset class="bg-white p-5 sm:p-6">
                <legend class="float-left mb-3 w-full text-lg font-bold text-ink"><span class="text-brand-dark">4.</span> Publikacja</legend>
                <div class="clear-both space-y-3">
                    <label class="flex items-start gap-3 text-sm">
                        <input type="radio" name="publish" value="draft" @checked(! $publishNow) class="mt-1 h-5 w-5 border-gray-500 text-brand-dark focus:ring-brand-dark">
                        <span><span class="font-bold">Szkic</span> <span class="block text-gray-700">Niewidoczna dla odwiedzających, dopóki jej nie opublikujesz. Dobre na początek, gdy strona jest pusta.</span></span>
                    </label>
                    <label class="flex items-start gap-3 text-sm">
                        <input type="radio" name="publish" value="now" @checked($publishNow) class="mt-1 h-5 w-5 border-gray-500 text-brand-dark focus:ring-brand-dark">
                        <span><span class="font-bold">Opublikuj od razu</span> <span class="block text-gray-700">Strona będzie dostępna pod swoim adresem zaraz po utworzeniu.</span></span>
                    </label>
                </div>
            </fieldset>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <button type="submit" class="inline-flex min-h-12 items-center gap-2 bg-brand-dark px-6 text-base font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                    <i class="fa-solid fa-cubes" aria-hidden="true"></i> Utwórz i otwórz edytor
                </button>
                <a href="{{ request()->fullUrlWithQuery(['pelny' => 1]) }}" class="inline-flex min-h-11 items-center font-bold text-brand-dark underline underline-offset-2 hover:text-ink">Pełny formularz ze wszystkimi ustawieniami</a>
                <a href="{{ route('admin.podstrony.index') }}" class="inline-flex min-h-11 items-center text-gray-700 underline underline-offset-2 hover:text-ink">Anuluj</a>
            </div>
        </form>
    </div>
@endsection
