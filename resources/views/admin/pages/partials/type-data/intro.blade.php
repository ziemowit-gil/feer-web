{{-- ═══ INTRO: pełnoekranowy wybór z dwóch części serwisu ═══ --}}
@php
    $introColors = \App\PageTypes\Types\Intro::COLORS;
    $introDefaults = \App\PageTypes\Types\Intro::DEFAULT_COLORS;
    $introPages = collect(\App\Support\SubpageList::pickerOptions())->reject(fn ($o) => $page->exists && $o['id'] === $page->id);
    $introSides = ['left' => 'Lewa połowa (na telefonie: górna)', 'right' => 'Prawa połowa (na telefonie: dolna)'];
    // Pole obrazu: adres + przycisk otwierający wspólne okno wyboru z Multimediów.
    $introImage = function (string $key, string $label, string $help) use ($td, $inp, $lbl) {
        $id = 'td-intro-'.str_replace('_', '-', $key);

        return '<div><label for="'.$id.'" class="'.$lbl.'">'.e($label).'</label>'
            .'<div class="flex flex-wrap gap-2"><input type="text" id="'.$id.'" name="type_data['.$key.']" value="'.e($td[$key] ?? '').'" placeholder="/storage/… albo https://…" aria-describedby="'.$id.'-help" class="'.$inp.' min-w-0 flex-1" data-intro-image>'
            .'<button type="button" @click="show($el)" aria-haspopup="dialog" class="inline-flex min-h-10 items-center gap-2 rounded bg-gray-100 px-3 text-sm font-bold text-ink hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"><i class="fa-solid fa-photo-film" aria-hidden="true"></i> Wybierz z Multimediów</button></div>'
            .'<p id="'.$id.'-help" class="mt-1 text-xs text-muted">'.e($help).'</p></div>';
    };
    $introZones = \Illuminate\Support\Facades\Schema::hasTable('banner_zones') ? \App\Models\BannerZone::orderBy('label')->get(['slug', 'label']) : collect();
    $introUnsplash = (bool) \App\Models\SiteSetting::current()->unsplashAccessKey();
    $introPickBtn = 'inline-flex min-h-10 items-center gap-2 rounded bg-gray-100 px-3 text-sm font-bold text-ink hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark';
    $introLogoRow = function ($i, array $row = []) use ($inp, $rmBtn, $introPickBtn) {
        $n = 'type_data[intro_logos]['.$i.']';

        return '<div data-td-row class="grid gap-2 sm:grid-cols-[2fr_auto_1.5fr_1.5fr_auto]">'
            .'<input type="text" name="'.$n.'[image]" value="'.e($row['image'] ?? '').'" placeholder="Obraz: /storage/… albo https://…" aria-label="Obraz logotypu" class="'.$inp.'" data-intro-image>'
            .'<button type="button" @click="show($el)" aria-haspopup="dialog" class="'.$introPickBtn.'"><i class="fa-solid fa-photo-film" aria-hidden="true"></i> Wybierz</button>'
            .'<input type="text" name="'.$n.'[alt]" value="'.e($row['alt'] ?? '').'" placeholder="Nazwa (tekst alternatywny)" aria-label="Nazwa logotypu (tekst alternatywny)" class="'.$inp.'">'
            .'<input type="text" name="'.$n.'[url]" value="'.e($row['url'] ?? '').'" placeholder="Link (opcjonalnie)" aria-label="Link logotypu" class="'.$inp.'">'
            .'<button type="button" data-td-remove class="'.$rmBtn.'" aria-label="Usuń logotyp"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></div>';
    };
@endphp
<div data-type-fields="intro" class="space-y-5 border-t border-gray-100 pt-5 {{ $currentType === 'intro' ? '' : 'hidden' }}"
    x-data="{
        open: false, loading: false, items: [], q: '', error: '', input: null, opener: null, tab: 'library',
        uq: '', uItems: [], uLoading: false, uError: '', uBusy: false,
        async searchUnsplash() {
            if (! this.uq.trim()) return;
            this.uLoading = true; this.uError = ''; this.uItems = [];
            try {
                const r = await fetch(@js(route('admin.multimedia.unsplash.search')) + '?q=' + encodeURIComponent(this.uq), { headers: { Accept: 'application/json' } });
                if (! r.ok) throw new Error();
                this.uItems = await r.json();
                if (! this.uItems.length) this.uError = 'Brak wyników dla tej frazy.';
            } catch (e) { this.uError = 'Nie udało się połączyć z Unsplash.'; }
            this.uLoading = false;
        },
        async pickUnsplash(photo) {
            if (this.uBusy) return;
            this.uBusy = true; this.uError = '';
            try {
                const r = await fetch(@js(route('admin.multimedia.unsplash.import')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || document.querySelector('input[name=_token]')?.value },
                    body: JSON.stringify({ full_url: photo.full_url, download_location: photo.download_location, author_name: photo.author_name }),
                });
                if (! r.ok) throw new Error();
                const image = await r.json();
                this.items = [];
                this.pick(image);
            } catch (e) { this.uError = 'Nie udało się pobrać zdjęcia z Unsplash.'; }
            this.uBusy = false;
        },
        async load() {
            if (this.items.length) return;
            this.loading = true;
            try { const r = await fetch(@js(route('admin.multimedia.images')), { headers: { Accept: 'application/json' } }); this.items = await r.json(); }
            catch (e) { this.error = 'Nie udało się wczytać Multimediów.'; }
            this.loading = false;
        },
        get filtered() { const q = this.q.toLowerCase().trim(); return q ? this.items.filter(i => (i.file_name + ' ' + (i.alt || '')).toLowerCase().includes(q)) : this.items; },
        show(opener) { this.input = opener.parentElement.querySelector('[data-intro-image]'); this.opener = opener; this.tab = 'library'; this.open = true; this.load(); this.$nextTick(() => this.$refs.search?.focus()); },
        close() { this.open = false; this.opener?.focus(); },
        pick(item) {
            let url = item.url;
            try { const u = new URL(item.url, location.href); if (u.origin === location.origin) url = u.pathname; } catch (e) {}
            const input = this.input;
            if (input) { input.value = url; input.dispatchEvent(new Event('input', { bubbles: true })); }
            this.close();
        }
    }" @keydown.escape.window="if (open) close()">
    <p class="text-sm font-bold uppercase tracking-wide text-muted">Intro</p>
    <p class="text-sm text-ink">Ekran na całą wysokość okna, podzielony na dwie połowy. Każda połowa to jeden duży link. Strona nie pokazuje nagłówka, menu ani stopki witryny. Bez zdjęć połowy mają płaskie kolory.</p>

    <div class="{{ $box }}">
        <label class="flex items-start gap-3 text-sm">
            <input type="checkbox" name="type_data[as_home]" value="1" @checked(! empty($td['as_home'])) aria-describedby="td-intro-as-home-help" class="mt-0.5 h-5 w-5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
            <span class="font-bold text-ink">Pokazuj tę stronę jako stronę główną witryny</span>
        </label>
        <p id="td-intro-as-home-help" class="text-xs text-muted">Po opublikowaniu ten ekran stoi pod głównym adresem witryny. Zwykła strona główna zostaje pod adresem <code class="rounded bg-white px-1 font-mono">/?{{ \App\PageTypes\Types\Intro::SITE_HOME_QUERY }}</code> — wpisz go jako „inny adres” połowy albo zostaw cel połowy pusty. Żeby wrócić do zwykłej strony głównej, odznacz to pole.</p>
    </div>

    @php $introLayout = isset(\App\PageTypes\Types\Intro::LAYOUTS[$td['intro_layout'] ?? '']) ? $td['intro_layout'] : 'split'; @endphp
    <fieldset class="{{ $box }}">
        <legend class="text-xs font-bold uppercase text-muted">Układ ekranu</legend>
        @foreach (\App\PageTypes\Types\Intro::LAYOUTS as $value => $layoutLabel)
            <label class="flex items-start gap-2 text-sm">
                <input type="radio" name="type_data[intro_layout]" value="{{ $value }}" @checked($introLayout === $value) class="mt-0.5 border-gray-500 text-brand-dark focus:ring-brand-dark">
                <span>{{ $layoutLabel }}</span>
            </label>
        @endforeach
        {!! $introImage('bg_image', 'Zdjęcie na cały ekran (układ z jednym zdjęciem)', 'Z Multimediów albo z Unsplash. Bez zdjęcia tło jest ciemne. Logo stoi bezpośrednio na zdjęciu, więc wybierz wersję logo czytelną na tym tle (np. białą). W tym układzie zdjęcia połówek nie są używane, a bez własnego logo w nagłówku stoi logo witryny.') !!}
    </fieldset>

    <fieldset class="{{ $box }}">
        <legend class="text-xs font-bold uppercase text-muted">Logo i nagłówek</legend>
        {!! $introImage('intro_logo', 'Logo (opcjonalnie)', 'Logo stoi na białym polu na środku. Bez logo pokazujemy nagłówek tekstem (w układzie z jednym zdjęciem: logo witryny).') !!}
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="td-intro-heading" class="{{ $lbl }}">Nagłówek</label>
                <input type="text" id="td-intro-heading" name="type_data[intro_heading]" value="{{ $td['intro_heading'] ?? '' }}" maxlength="120" placeholder="Domyślnie tytuł strony" class="{{ $inp }}">
                <p class="mt-1 text-xs text-muted">Z logo: nagłówek jest tekstem alternatywnym logo, jeśli nie podasz innego.</p>
            </div>
            <div>
                <label for="td-intro-logo-alt" class="{{ $lbl }}">Tekst alternatywny logo</label>
                <input type="text" id="td-intro-logo-alt" name="type_data[intro_logo_alt]" value="{{ $td['intro_logo_alt'] ?? '' }}" maxlength="200" placeholder="np. Fundacja FEER" class="{{ $inp }}">
            </div>
        </div>
        <div>
            <label for="td-intro-tagline" class="{{ $lbl }}">Zdanie pod spodem (opcjonalnie)</label>
            <input type="text" id="td-intro-tagline" name="type_data[intro_tagline]" value="{{ $td['intro_tagline'] ?? '' }}" maxlength="300" placeholder="np. Wybierz, dokąd chcesz przejść" class="{{ $inp }}">
        </div>
    </fieldset>

    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($introSides as $side => $sideLabel)
            @php
                $sidePage = (int) ($td[$side.'_page_id'] ?? 0);
                $sideColor = isset($introColors[$td[$side.'_color'] ?? '']) ? $td[$side.'_color'] : $introDefaults[$side];
            @endphp
            <fieldset class="{{ $box }}">
                <legend class="text-xs font-bold uppercase text-muted">{{ $sideLabel }}</legend>
                <div>
                    <label for="td-intro-{{ $side }}-label" class="{{ $lbl }}">Podpis</label>
                    <input type="text" id="td-intro-{{ $side }}-label" name="type_data[{{ $side }}_label]" value="{{ $td[$side.'_label'] ?? '' }}" maxlength="80" placeholder="{{ $side === 'left' ? 'np. Dla turystów' : 'np. Dla mieszkańców' }}" class="{{ $inp }}">
                    <p class="mt-1 text-xs text-muted">Bez podpisu bierzemy tytuł wybranej strony.</p>
                </div>
                <div>
                    <label for="td-intro-{{ $side }}-button" class="{{ $lbl }}">Tekst przycisku</label>
                    <input type="text" id="td-intro-{{ $side }}-button" name="type_data[{{ $side }}_button]" value="{{ $td[$side.'_button'] ?? '' }}" maxlength="40" placeholder="Wejdź" class="{{ $inp }}">
                </div>
                <div>
                    <label for="td-intro-{{ $side }}-page" class="{{ $lbl }}">Dokąd prowadzi: strona</label>
                    <select id="td-intro-{{ $side }}-page" name="type_data[{{ $side }}_page_id]" class="{{ $inp }}">
                        <option value="">— inny adres (pole niżej) —</option>
                        @foreach ($introPages as $o)
                            <option value="{{ $o['id'] }}" @selected($sidePage === $o['id'])>{{ str_repeat('— ', $o['depth']) }}{{ $o['title'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="td-intro-{{ $side }}-url" class="{{ $lbl }}">Dokąd prowadzi: inny adres</label>
                    <input type="text" id="td-intro-{{ $side }}-url" name="type_data[{{ $side }}_url]" value="{{ $td[$side.'_url'] ?? '' }}" placeholder="/aktualnosci albo https://…" aria-describedby="td-intro-{{ $side }}-url-help" class="{{ $inp }}"
                        @error('type_data.'.$side.'_url') aria-invalid="true" @enderror>
                    <p id="td-intro-{{ $side }}-url-help" class="mt-1 text-xs text-muted">Używany, gdy nie wybierzesz strony. Ścieżka od / albo pełny adres http(s). Puste = strona główna witryny.</p>
                    @error('type_data.'.$side.'_url') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                {!! $introImage($side.'_image', 'Zdjęcie tła (opcjonalnie)', 'Z Multimediów albo z Unsplash (przycisk obok). Zdjęcie jest ozdobą: nie potrzebuje opisu. Napisy stoją na jednolitym polu, więc zawsze są czytelne.') !!}
                <fieldset>
                    <legend class="{{ $lbl }}">Kolor połowy</legend>
                    <div class="flex flex-wrap gap-x-5 gap-y-2">
                        @foreach ($introColors as $value => $c)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" name="type_data[{{ $side }}_color]" value="{{ $value }}" @checked($sideColor === $value) class="border-gray-500 text-brand-dark focus:ring-brand-dark">
                                <span class="inline-block h-4 w-4 rounded-sm" style="background: {{ $c['bg'] }}" aria-hidden="true"></span> {{ $c['label'] }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-muted">Tło połowy bez zdjęcia, a ze zdjęciem: barwa nakładki i pole pod napisami.</p>
                </fieldset>
            </fieldset>
        @endforeach
    </div>

    <fieldset class="{{ $box }}">
        <legend class="text-xs font-bold uppercase text-muted">Znak w prawym górnym rogu (opcjonalnie)</legend>
        {!! $introImage('badge_image', 'Obraz znaku', 'Np. znak „Dofinansowane przez Unię Europejską”. Stoi na białym polu.') !!}
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="td-intro-badge-alt" class="{{ $lbl }}">Tekst alternatywny znaku</label>
                <input type="text" id="td-intro-badge-alt" name="type_data[badge_alt]" value="{{ $td['badge_alt'] ?? '' }}" maxlength="200" placeholder="np. Dofinansowane przez Unię Europejską" class="{{ $inp }}"
                    @error('type_data.badge_alt') aria-invalid="true" @enderror>
                @error('type_data.badge_alt') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="td-intro-badge-url" class="{{ $lbl }}">Link znaku (opcjonalnie)</label>
                <input type="text" id="td-intro-badge-url" name="type_data[badge_url]" value="{{ $td['badge_url'] ?? '' }}" placeholder="/projekty-ue albo https://…" class="{{ $inp }}">
            </div>
        </div>
    </fieldset>
    <div class="{{ $box }}" data-td-repeater>
        <p class="text-xs font-bold uppercase text-muted">Logotypy na dole ekranu (opcjonalnie)</p>
        <p class="text-xs text-muted">Pas na białym tle pod połówkami, np. partnerzy albo znaki funduszy. Każdy logotyp potrzebuje nazwy: to jego tekst alternatywny.</p>
        <div data-td-rows class="space-y-2">
            @foreach ($tdRows('intro_logos') as $i => $row)
                {!! $introLogoRow($i, $row) !!}
            @endforeach
        </div>
        <button type="button" data-td-add class="{{ $addBtn }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj logotyp</button>
        <template data-td-template>{!! $introLogoRow('__INDEX__') !!}</template>
    </div>

    <div>
        <label for="td-intro-banner-zone" class="{{ $lbl }}">Banery pod połówkami (opcjonalnie)</label>
        <select id="td-intro-banner-zone" name="type_data[banner_zone]" aria-describedby="td-intro-banner-zone-help" class="{{ $inp }} sm:w-1/2">
            <option value="">— bez banerów —</option>
            @foreach ($introZones as $zone)
                <option value="{{ $zone->slug }}" @selected(($td['banner_zone'] ?? '') === $zone->slug)>{{ $zone->label ?: $zone->slug }}</option>
            @endforeach
        </select>
        <p id="td-intro-banner-zone-help" class="mt-1 text-xs text-muted">Strefa z modułu Banery. Jej aktywne banery pokażą się w pasie pod połówkami.</p>
    </div>
    <p class="text-xs text-muted">Tytuł strony i opis (SEO) trafiają do karty przeglądarki i wyszukiwarek. Treść z edytora nie jest na tej stronie pokazywana.</p>

    {{-- Wspólne okno wyboru obrazu z Multimediów --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-ink/60 p-4" role="dialog" aria-modal="true" aria-labelledby="td-intro-picker-title" @click.self="close()">
        <div class="flex max-h-[85vh] w-full max-w-3xl flex-col rounded-md bg-white shadow-2xl">
            <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-3">
                <h2 id="td-intro-picker-title" class="text-base font-bold text-ink">Wybierz obraz z Multimediów</h2>
                <button type="button" @click="close()" class="rounded-md p-2 text-ink hover:bg-gray-100" aria-label="Zamknij"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            @if ($introUnsplash)
                <div class="flex gap-2 px-5 pt-4" role="group" aria-label="Źródło obrazu">
                    <button type="button" @click="tab = 'library'" :aria-pressed="tab === 'library'" :class="tab === 'library' ? 'bg-brand-dark text-white' : 'bg-gray-100 text-ink'" class="rounded px-3 py-1.5 text-sm font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Multimedia</button>
                    <button type="button" @click="tab = 'unsplash'; $nextTick(() => $refs.usearch?.focus())" :aria-pressed="tab === 'unsplash'" :class="tab === 'unsplash' ? 'bg-brand-dark text-white' : 'bg-gray-100 text-ink'" class="rounded px-3 py-1.5 text-sm font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Unsplash</button>
                </div>
                <div x-show="tab === 'unsplash'" x-cloak class="flex min-h-0 flex-1 flex-col">
                    <div class="flex gap-2 px-5 pt-4">
                        <label for="td-intro-unsplash-search" class="sr-only">Szukaj zdjęć na Unsplash</label>
                        <input id="td-intro-unsplash-search" x-ref="usearch" type="search" x-model="uq" @keydown.enter.prevent="searchUnsplash()" placeholder="Szukaj zdjęć na Unsplash, np. góry" class="w-full rounded-md border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                        <button type="button" @click="searchUnsplash()" class="flex-none rounded bg-brand-dark px-4 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Szukaj</button>
                    </div>
                    <div class="flex-1 overflow-y-auto p-5">
                        <p role="status" class="text-sm text-ink"><span x-show="uLoading">Szukam…</span><span x-show="uBusy">Pobieram zdjęcie do Multimediów…</span><span x-text="uError"></span></p>
                        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4" role="list">
                            <template x-for="photo in uItems" :key="photo.id">
                                <li>
                                    <button type="button" @click="pickUnsplash(photo)" :disabled="uBusy" class="block w-full rounded-md bg-gray-50 p-2 text-left hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                        <img :src="photo.thumb_url" :alt="photo.alt" class="aspect-[4/3] w-full rounded object-cover" loading="lazy">
                                        <span class="mt-1 block truncate text-xs text-ink" x-text="'Zdjęcie: ' + photo.author_name"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                        <p class="mt-3 text-xs text-muted">Wybrane zdjęcie zapisujemy w Multimediach z podpisem autora.</p>
                    </div>
                </div>
            @endif
            <div class="px-5 pt-4" x-show="tab === 'library'">
                <label for="td-intro-picker-search" class="sr-only">Szukaj w Multimediach</label>
                <input id="td-intro-picker-search" x-ref="search" type="search" x-model="q" placeholder="Szukaj po nazwie lub opisie…" class="w-full rounded-md border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
            </div>
            <div class="flex-1 overflow-y-auto p-5" x-show="tab === 'library'">
                <p x-show="loading" class="text-sm text-ink" role="status">Wczytywanie…</p>
                <p x-show="error" class="text-sm text-ink" x-text="error"></p>
                <p x-show="! loading && ! filtered.length && ! error" class="text-sm text-ink">Brak obrazów. Nowy plik dodasz w Multimediach.</p>
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4" role="list">
                    <template x-for="item in filtered" :key="item.id">
                        <li>
                            <button type="button" @click="pick(item)" class="block w-full rounded-md bg-gray-50 p-2 text-left hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                <span class="flex aspect-[4/3] items-center justify-center overflow-hidden rounded bg-white"><img :src="item.url" alt="" class="h-full w-full object-contain" loading="lazy"></span>
                                <span class="mt-1 block truncate text-xs font-bold text-ink" x-text="item.file_name"></span>
                                <span class="sr-only" x-text="item.alt ? 'Opis: ' + item.alt : ''"></span>
                            </button>
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </div>
</div>
