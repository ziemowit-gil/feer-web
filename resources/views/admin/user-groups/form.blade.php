@extends('admin.layout')

@section('title', $group->exists ? 'Edytuj grupę' : 'Nowa grupa')

@section('content')
    @php
        // Bez modułów, których dostęp wynika z roli administratora albo z Działań (Portale).
        $allModules = array_diff_key(\App\Models\SiteSetting::MODULES, array_flip(\App\Models\SiteSetting::MODULES_WITHOUT_GROUP_ACCESS));
        // Moduły pogrupowane tematycznie; wszystko, czego tu brakuje, trafia do „Inne".
        $moduleSections = [
            'Treści i strony' => ['pages', 'news', 'podcasts', 'faq', 'timeline', 'landing', 'forms', 'polls'],
            'Wygląd strony głównej' => ['hero', 'gallery', 'quick_actions', 'feer_bands', 'partners'],
            'Szkolenia i ludzie' => ['events', 'materials', 'volunteering', 'jobs', 'cooperation', 'help_map'],
            'Organizacja i dokumenty' => ['strategy', 'authorizations', 'bip', 'reports', 'support', 'phone_book', 'contact'],
        ];
        $placed = collect($moduleSections)->flatten()->all();
        $rest = array_values(array_diff(array_keys($allModules), $placed));
        if ($rest) { $moduleSections['Inne'] = $rest; }
        $sections = collect($moduleSections)->map(fn ($keys) => collect($keys)->filter(fn ($k) => isset($allModules[$k]))->mapWithKeys(fn ($k) => [$k => $allModules[$k]])->all())->filter()->all();

        $selectedAll = array_values(old('modules', $group->modules ?? []));
        // Uprawnienia newslettera są zapisywane razem z modułami, ale w formularzu mają osobną sekcję.
        $nlPermissions = \App\Support\NewsletterPermissions::ALL;
        $selectedNewsletter = array_values(array_intersect($selectedAll, array_keys($nlPermissions)));
        $selectedModules = array_values(array_diff($selectedAll, $selectedNewsletter));
        $nlPresets = [
            'Redaktor newslettera' => \App\Support\NewsletterPermissions::ROLE_PRESETS[\App\Models\User::ROLE_NEWSLETTER_EDITOR],
            'Wydawca newslettera' => \App\Support\NewsletterPermissions::ROLE_PRESETS[\App\Models\User::ROLE_NEWSLETTER_PUBLISHER],
            'Brak' => [],
        ];
        $selCats = array_map('intval', (array) old('project_category_ids', $group->project_category_ids ?? []));
        $selPages = array_map('intval', (array) old('page_ids', $group->page_ids ?? []));
        // Drzewo stron do wyboru działów (bez stron osób, które mają własny moduł).
        $pagesAll = \App\Models\Page::forCurrentSite()->where('type', '!=', 'about_person')->orderBy('order')->orderBy('title')->get(['id', 'title', 'parent_id']);
        $pagesByParent = $pagesAll->groupBy(fn ($p) => $p->parent_id && $pagesAll->contains('id', $p->parent_id) ? $p->parent_id : 0);
        $renderPages = function ($parentId, $depth) use (&$renderPages, $pagesByParent) {
            $html = '';
            foreach ($pagesByParent->get($parentId, collect()) as $p) {
                $html .= '<li><label class="flex min-h-9 items-center gap-2 rounded px-1 text-sm hover:bg-gray-50" style="padding-left:'.(0.25 + $depth * 1.25).'rem">'
                    .'<input type="checkbox" name="page_ids[]" value="'.$p->id.'" x-model.number="pages" class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">'
                    .'<span>'.e($p->title).'</span>'
                    .($pagesByParent->has($p->id) ? '<span class="text-xs text-muted">(+ '.$pagesByParent->get($p->id)->count().' podstron)</span>' : '')
                    .'</label></li>';
                $html .= $renderPages($p->id, $depth + 1);
            }

            return $html;
        };
        // Gotowe zestawy — przyspieszają konfigurację typowych ról.
        $presets = [
            'Redaktor treści' => ['pages', 'news', 'faq', 'gallery', 'polls'],
            'Koordynator szkoleń' => ['events', 'materials', 'volunteering', 'jobs'],
            'Wszystkie' => array_keys($allModules),
            'Żadne' => [],
        ];
    @endphp

    <form method="POST" action="{{ $group->exists ? route('admin.grupy.update', $group) : route('admin.grupy.store') }}"
        x-data="{
            name: @js(old('name', $group->name)),
            modules: @js($selectedModules),
            nl: @js($selectedNewsletter),
            nlLabels: @js(collect($nlPermissions)->map(fn ($p) => $p[0])->all()),
            own: @js((bool) old('own_content_only', $group->own_content_only ?? false)),
            cats: @js($selCats),
            pages: @js($selPages),
            pageNames: @js($pagesAll->pluck('title', 'id')->all()),
            approve: @js((bool) old('can_approve', $group->can_approve ?? false)),
            labels: @js($allModules),
            total: {{ count($allModules) }},
            sections: @js(collect($sections)->map(fn ($m) => array_keys($m))->all()),
            catNames: @js($categories->pluck('name', 'id')->all()),
            has(k) { return this.modules.includes(k); },
            toggleSection(keys, on) { this.modules = on ? [...new Set([...this.modules, ...keys])] : this.modules.filter(k => ! keys.includes(k)); },
            sectionState(keys) { const n = keys.filter(k => this.has(k)).length; return n === 0 ? 'none' : (n === keys.length ? 'all' : 'some'); },
            preset(keys) { this.modules = [...keys]; },
        }"
        class="grid items-start gap-6 grp-cols">
        <style>@media (min-width: 1024px) { .grp-cols { grid-template-columns: minmax(0, 1fr) 20rem; } }</style>
        @csrf
        @if ($group->exists) @method('PUT') @endif

        <div class="space-y-6">
            {{-- ── Podstawy ── --}}
            <section class="p-6 rounded-md bg-white" aria-labelledby="g-basic">
                <h2 id="g-basic" class="mb-4 text-base font-bold text-ink">Grupa</h2>
                <label for="name" class="mb-1 block text-sm font-bold">Nazwa grupy</label>
                <input type="text" id="name" name="name" x-model="name" required placeholder="np. Redaktorzy bloga"
                    class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </section>

            {{-- ── Moduły ── --}}
            <section class="p-6 rounded-md bg-white" aria-labelledby="g-modules">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="g-modules" class="text-base font-bold text-ink">Dostępne moduły</h2>
                        <p class="text-sm text-muted">Użytkownicy tej grupy (rola: edytor) widzą w panelu tylko zaznaczone moduły.</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Gotowe zestawy modułów">
                        @foreach ($presets as $label => $keys)
                            <button type="button" @click="preset(@js($keys))"
                                class="rounded-md px-3 py-1.5 text-xs font-bold text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark bg-gray-100 hover:bg-brand-light">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-4">
                    @foreach ($sections as $title => $items)
                        @php $keys = array_keys($items); @endphp
                        <fieldset class="rounded-md bg-gray-50">
                            <legend class="sr-only">{{ $title }}</legend>
                            <div class="flex items-center justify-between gap-3 rounded-t-lg bg-gray-50 px-4 py-2.5">
                                <label class="flex items-center gap-2 text-sm font-bold text-ink">
                                    <input type="checkbox" class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark"
                                        :checked="sectionState(@js($keys)) === 'all'"
                                        x-effect="$el.indeterminate = sectionState(@js($keys)) === 'some'"
                                        @change="toggleSection(@js($keys), $event.target.checked)"
                                        aria-label="Zaznacz wszystkie moduły: {{ $title }}">
                                    {{ $title }}
                                </label>
                                <span class="text-xs text-muted" x-text="@js($keys).filter(k => has(k)).length + ' / {{ count($keys) }}'"></span>
                            </div>
                            <div class="grid gap-x-6 gap-y-2.5 p-4 sm:grid-cols-2">
                                @foreach ($items as $key => $label)
                                    <label class="flex items-start gap-2 text-sm">
                                        <input type="checkbox" name="modules[]" value="{{ $key }}" x-model="modules"
                                            class="mt-0.5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
                @error('modules') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
            </section>

            {{-- ── Newsletter ── --}}
            <section class="p-6 rounded-md bg-white" aria-labelledby="g-newsletter">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="g-newsletter" class="text-base font-bold text-ink">Newsletter</h2>
                        <p class="text-sm text-muted">Każde uprawnienie daje wejście do modułu i podgląd kampanii. Wysyłka jest osobno, bo nie da się jej cofnąć.</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Gotowe zestawy uprawnień newslettera">
                        @foreach ($nlPresets as $label => $keys)
                            <button type="button" @click="nl = [...@js($keys)]"
                                class="rounded-md px-3 py-1.5 text-xs font-bold text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark bg-gray-100 hover:bg-brand-light">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
                <fieldset class="rounded-md bg-gray-50">
                    <legend class="sr-only">Uprawnienia newslettera</legend>
                    <div class="grid gap-x-6 gap-y-3 p-4 sm:grid-cols-2">
                        @foreach ($nlPermissions as $key => [$label, $desc])
                            <label class="flex items-start gap-2 text-sm">
                                <input type="checkbox" name="modules[]" value="{{ $key }}" x-model="nl"
                                    aria-describedby="nl-desc-{{ $loop->index }}"
                                    class="mt-0.5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                                <span><span class="font-bold text-ink">{{ $label }}</span>
                                    <span id="nl-desc-{{ $loop->index }}" class="block text-xs text-muted">{{ $desc }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </section>

            {{-- ── Zakres treści ── --}}
            <section class="p-6 rounded-md bg-white" aria-labelledby="g-scope">
                <h2 id="g-scope" class="text-base font-bold text-ink">Zakres treści</h2>
                <p class="mb-4 text-sm text-muted">Dodatkowo zawęża moduły zaznaczone wyżej.</p>

                <label class="flex items-start gap-2">
                    <input type="checkbox" name="own_content_only" value="1" x-model="own" class="mt-0.5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                    <span class="text-sm font-bold">Tylko własne wpisy
                        <span class="block font-normal text-muted">Edytor widzi i edytuje tylko aktualności, strony, wydarzenia i działania, które sam utworzył. Treści dodane wcześniej (bez autora) są dla niego niewidoczne.</span>
                    </span>
                </label>

                <div class="mt-5">
                    <p class="mb-1 text-sm font-bold">Działania tylko z kategorii</p>
                    <p class="mb-2 text-xs text-muted">Bez zaznaczenia — wszystkie kategorie.</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($categories as $cat)
                            <label class="cursor-pointer">
                                <input type="checkbox" name="project_category_ids[]" value="{{ $cat->id }}" x-model.number="cats" class="peer sr-only">
                                <span class="inline-flex min-h-9 items-center rounded-full border border-gray-300 bg-white px-3 text-sm font-medium text-ink transition peer-checked:border-brand-dark peer-checked:bg-brand-dark peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-dark peer-focus-visible:ring-offset-2">{{ $cat->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('project_category_ids.*') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div class="mt-6 border-t border-gray-100 pt-5">
                    <p class="mb-1 text-sm font-bold">Strony tylko z działów</p>
                    <p class="mb-2 text-xs text-muted">Zaznacz strony (działy). Redaktor widzi i edytuje w module Strony tylko zaznaczone strony i wszystkie ich podstrony; nowe strony może dodawać tylko wewnątrz tych działów. Bez zaznaczenia — wszystkie strony.</p>
                    @if ($pagesAll->isEmpty())
                        <p class="text-xs text-muted">Brak stron w serwisie.</p>
                    @else
                        <div class="max-h-80 overflow-y-auto p-2 rounded-md bg-gray-50">
                            <ul role="list">{!! $renderPages(0, 0) !!}</ul>
                        </div>
                        <p class="mt-2 text-xs"><button type="button" @click="pages = []" class="font-bold text-brand-dark underline hover:text-ink">Wyczyść wybór</button></p>
                    @endif
                    @error('page_ids.*') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
            </section>

            {{-- ── Edytor treści: typy bloków i pola zablokowane (jak „Allowed content types” i „Exclude fields” w TYPO3) ── --}}
            @php
                $blockOpts = \App\Support\EditorPermissions::blockTypeOptions();
                $selBlocks = (array) old('block_types', $group->block_types ?? []);
                $blockMode = old('block_types_mode', empty($group->block_types) ? 'all' : 'some');
                $selLocked = (array) old('locked_fields', $group->locked_fields ?? []);
            @endphp
            <section class="p-6 rounded-md bg-white" aria-labelledby="g-editor" x-data="{ mode: @js($blockMode) }">
                <h2 id="g-editor" class="text-base font-bold text-ink">Edytor treści: bloki i pola</h2>
                @if (Route::has('admin.grupy.pomoc'))
                <p class="mt-1 text-sm"><a href="{{ route('admin.grupy.pomoc') }}#pola" class="font-bold text-brand-dark underline underline-offset-2 hover:text-ink"><i class="fa-solid fa-circle-question mr-1" aria-hidden="true"></i>Pomoc: pola, gałęzie stron i foldery</a></p>
                @endif
                <p class="mt-1 text-sm text-muted">Np. stażysta może dodawać tekst i galerię, ale nie „Własny HTML”, i nie zmieni adresu strony. Gdy osoba ma kilka grup, wygrywa szersze uprawnienie.</p>

                <fieldset class="mt-4">
                    <legend class="text-sm font-bold text-ink">Typy bloków w edytorze blokowym</legend>
                    <div class="mt-2 flex flex-wrap gap-x-6 gap-y-2">
                        <label class="flex min-h-9 items-center gap-2 text-sm"><input type="radio" name="block_types_mode" value="all" x-model="mode" class="border-gray-500 text-brand-dark focus:ring-brand-dark"> Wszystkie bloki</label>
                        <label class="flex min-h-9 items-center gap-2 text-sm"><input type="radio" name="block_types_mode" value="some" x-model="mode" class="border-gray-500 text-brand-dark focus:ring-brand-dark"> Tylko wybrane</label>
                    </div>
                    <div x-show="mode === 'some'" x-cloak class="mt-2 grid gap-x-4 rounded-md bg-gray-50 p-3 sm:grid-cols-2" role="group" aria-label="Dozwolone typy bloków">
                        @foreach ($blockOpts as $type => $label)
                            <label class="flex min-h-9 items-center gap-2 text-sm">
                                <input type="checkbox" name="block_types[]" value="{{ $type }}" @checked(in_array($type, $selBlocks, true)) class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-muted">Bloku spoza listy nie ma we wstawianiu. Taki blok, który już jest na stronie, zostaje — redaktor może go przesunąć albo usunąć, ale nie zmieni jego treści.</p>
                    @error('block_types') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </fieldset>

                <fieldset class="mt-5">
                    <legend class="text-sm font-bold text-ink">Pola, których grupa nie zmienia</legend>
                    <div class="mt-2">
                        @foreach (\App\Support\EditorPermissions::LOCKABLE_FIELDS as $key => [$label])
                            <label class="flex min-h-9 items-center gap-2 text-sm">
                                <input type="checkbox" name="locked_fields[]" value="{{ $key }}" @checked(in_array($key, $selLocked, true)) class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-muted">Formularz strony i edytor blokowy ich nie pokazują, a przy każdym zapisie strony, aktualności czy działania zostają dotychczasowe wartości. Nowa strona osoby bez prawa do publikacji powstaje jako szkic.</p>
                </fieldset>
            </section>

            {{-- ── Punkty montowania plików (jak „File mounts” w TYPO3) ── --}}
            @php
                $mountFolders = \Illuminate\Support\Facades\Schema::hasTable('media_folders')
                    ? \App\Models\MediaFolder::with('parent.parent.parent')->get()->map(fn ($f) => ['id' => $f->id, 'path' => $f->fullPath()])->sortBy('path', SORT_NATURAL | SORT_FLAG_CASE)->values()
                    : collect();
                $selMounts = array_map('intval', (array) old('media_folder_ids', $group->media_folder_ids ?? []));
            @endphp
            <section class="p-6 rounded-md bg-white" aria-labelledby="g-files">
                <h2 id="g-files" class="text-base font-bold text-ink">Pliki: foldery widoczne dla grupy</h2>
                @if (Route::has('admin.grupy.pomoc'))
                <p class="mt-1 text-sm"><a href="{{ route('admin.grupy.pomoc') }}#pliki" class="font-bold text-brand-dark underline underline-offset-2 hover:text-ink"><i class="fa-solid fa-circle-question mr-1" aria-hidden="true"></i>Pomoc: jak działają foldery plików</a></p>
                @endif
                <p class="mt-1 text-sm text-muted">Osoba z tą grupą widzi w Multimediach i w oknach wyboru pliku tylko zaznaczone foldery z podfolderami. Nie widzi katalogu głównego ani plików spoza folderów, a plik wgrany bez wskazania folderu trafia do jej pierwszego folderu. Bez zaznaczenia grupa widzi wszystkie foldery, do których ma dostęp. Gdy osoba ma kilka grup, foldery się sumują.</p>
                @if ($mountFolders->isEmpty())
                    <p class="mt-3 text-sm text-ink">W Multimediach nie ma jeszcze folderów. Utwórz je w <a href="{{ route('admin.multimedia.index') }}" class="font-bold text-brand-dark underline">Multimediach</a>.</p>
                @else
                    <fieldset class="mt-3">
                        <legend class="sr-only">Foldery plików widoczne dla grupy</legend>
                        <div class="max-h-72 overflow-y-auto rounded-md bg-gray-50 p-3">
                            @foreach ($mountFolders as $mf)
                                <label class="flex min-h-9 items-center gap-2 text-sm">
                                    <input type="checkbox" name="media_folder_ids[]" value="{{ $mf['id'] }}" @checked(in_array($mf['id'], $selMounts, true)) class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                                    <i class="fa-solid fa-folder text-muted" aria-hidden="true"></i> {{ $mf['path'] }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @error('media_folder_ids.*') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                @endif
            </section>

            {{-- ── Zatwierdzanie ── --}}
            <section class="p-6 rounded-md bg-white" aria-labelledby="g-approve">
                <h2 id="g-approve" class="mb-3 text-base font-bold text-ink">Publikowanie</h2>
                <label class="flex items-start gap-2">
                    <input type="checkbox" name="can_approve" value="1" x-model="approve" class="mt-0.5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                    <span class="text-sm font-bold">Moderator / akceptant treści
                        <span class="block font-normal text-muted">Może zatwierdzać i publikować treści. Bez tego uprawnienia treści zgłoszone przez tę grupę trafiają do kolejki „Do zatwierdzenia” i czekają na publikację.</span>
                    </span>
                </label>
            </section>
        </div>

        {{-- ── Podsumowanie (przyklejone) ── --}}
        <aside class="space-y-4 lg:sticky lg:top-6" aria-label="Podsumowanie grupy">
            <div class="p-5 rounded-md bg-white">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Podsumowanie</p>
                <p class="mt-1 truncate text-lg font-bold text-ink" x-text="name || 'Nowa grupa'"></p>

                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="font-bold text-ink">Moduły</dt>
                        <dd class="text-muted"><span x-text="modules.length"></span> z <span x-text="total"></span></dd>
                        <dd class="mt-2 flex flex-wrap gap-1" x-show="modules.length" x-cloak>
                            <template x-for="k in modules" :key="k">
                                <span class="text-xs font-bold text-ink" x-text="(labels[k] || k).split(' (')[0]"></span>
                            </template>
                        </dd>
                        <dd class="text-xs text-amber-800" x-show="! modules.length" x-cloak>Brak modułów — użytkownicy tej grupy nie zobaczą nic w panelu.</dd>
                    </div>
                    <div>
                        <dt class="font-bold text-ink">Newsletter</dt>
                        <dd class="text-muted" x-text="nl.length ? nl.map(k => nlLabels[k] || k).join(', ') : 'Brak dostępu'"></dd>
                    </div>
                    <div>
                        <dt class="font-bold text-ink">Zakres</dt>
                        <dd class="text-muted" x-text="own ? 'Tylko własne wpisy' : 'Wszystkie wpisy w modułach'"></dd>
                        <dd class="text-muted" x-text="cats.length ? 'Działania z kategorii: ' + cats.map(i => catNames[i] || '?').join(', ') : 'Działania ze wszystkich kategorii'"></dd>
                        <dd class="text-muted" x-text="pages.length ? 'Strony z działów: ' + pages.map(i => pageNames[i] || '?').join(', ') : 'Wszystkie strony'"></dd>
                    </div>
                    <div>
                        <dt class="font-bold text-ink">Publikowanie</dt>
                        <dd class="text-muted" x-text="approve ? 'Może zatwierdzać i publikować' : 'Treści idą do zatwierdzenia'"></dd>
                    </div>
                </dl>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="rounded bg-brand-dark px-5 py-2.5 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Zapisz grupę</button>
                <a href="{{ route('admin.grupy.index') }}" class="text-sm text-muted hover:text-brand-dark">Anuluj</a>
            </div>
        </aside>
    </form>
@endsection
