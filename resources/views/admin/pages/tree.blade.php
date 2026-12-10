@extends('admin.layout')

@section('title', 'Strony')

@section('content')
    @php
        $canEditSelected = $selected && (! $selected->is_locked || auth()->user()->isAdmin());
        $selectedLive = $selected && $selected->is_published && ($selected->publish_at === null || $selected->publish_at->isPast());
        $btn = 'inline-flex min-h-9 items-center gap-1.5 rounded border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-ink hover:border-brand-dark hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark';
        $tool = 'inline-flex items-center rounded-lg border border-gray-300 bg-white text-xs font-bold text-ink hover:border-brand-dark hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark';
        $toolStyle = 'min-height:2.25rem;padding:.375rem .75rem;gap:.375rem';
        // Akcje strony w karcie: lekkie przyciski bez obrysu (tło dopiero po najechaniu), żeby karta nie była ścianą ramek.
        $ghost = 'inline-flex min-h-9 items-center gap-1.5 rounded px-2.5 py-1.5 text-xs font-bold text-ink hover:bg-gray-100 hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark';
        $seg = 'inline-flex items-center text-xs font-bold text-ink hover:bg-gray-50 hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-dark';
        $segStyle = 'min-height:2.25rem;padding:.375rem .75rem;gap:.375rem;background:transparent';
    @endphp

    {{-- Stan drzewa zapamiętany w przeglądarce (jak w TYPO3): które gałęzie są rozwinięte i co jest w schowku.
         Osobno dla każdej witryny. Musi być przed drzewem — węzły czytają go w x-data. --}}
    <script>
        window.pageTreeState = (() => {
            const key = 'pageTreeOpen:' + @js(\App\Models\SiteSetting::current()->id);
            let ids;
            try { ids = new Set(JSON.parse(localStorage.getItem(key) || '[]')); } catch (e) { ids = new Set(); }
            return {
                paused: false,
                has: id => ids.has(id),
                set(id, open) {
                    if (this.paused) return;
                    open ? ids.add(id) : ids.delete(id);
                    try { localStorage.setItem(key, JSON.stringify([...ids])); } catch (e) {}
                },
            };
        })();
    </script>

    {{-- Układ dwukolumnowy jest wyliczany w JS (matchMedia + style wbudowane), a nie klasami Tailwinda:
         działa nawet wtedy, gdy po wdrożeniu nie przebudowano CSS, i nigdy nie zostawia przyklejonego
         drzewa nad treścią. Uwaga: w atrybucie x-data nie wolno używać komentarzy //. --}}
    <div x-data="{
            open: (() => { try { return localStorage.getItem('pages-tree-open') !== '0'; } catch (e) { return true; } })(),
            width: (() => { try { return parseInt(localStorage.getItem('pages-tree-w'), 10) || 320; } catch (e) { return 320; } })(),
            wide: window.matchMedia('(min-width: 768px)').matches,
            init() {
                const mq = window.matchMedia('(min-width: 768px)');
                mq.addEventListener('change', e => { this.wide = e.matches; });
            },
            full: (() => { try { return localStorage.getItem('pages-tree-full') === '1'; } catch (e) { return false; } })(),
            get twoCols() { return this.wide && this.open && ! this.full; },
            setFull(v) { this.full = v; if (v) this.open = true; this.persist('pages-tree-full', v ? '1' : '0'); },
            persist(k, v) { try { localStorage.setItem(k, v); } catch (e) {} },
            toggle() { this.open = ! this.open; this.persist('pages-tree-open', this.open ? '1' : '0'); },
            setWidth(w) { this.width = Math.min(560, Math.max(224, Math.round(w))); this.persist('pages-tree-w', this.width); },
            drag(e) {
                const startX = e.clientX, start = this.width;
                const move = ev => this.setWidth(start + ev.clientX - startX);
                const up = () => { window.removeEventListener('pointermove', move); window.removeEventListener('pointerup', up); document.body.classList.remove('select-none'); };
                document.body.classList.add('select-none');
                window.addEventListener('pointermove', move);
                window.addEventListener('pointerup', up);
            },
            resizeKey(e) {
                const step = e.shiftKey ? 48 : 16;
                if (e.key === 'ArrowLeft') this.setWidth(this.width - step);
                else if (e.key === 'ArrowRight') this.setWidth(this.width + step);
                else if (e.key === 'Home') this.setWidth(224);
                else if (e.key === 'End') this.setWidth(560);
                else return;
                e.preventDefault();
            },
         }"
         x-init="(() => { try { if (localStorage.getItem('admin-sidebar') === null) $store.adminNav.collapsed = true; } catch (e) {} })()">

    @push('content-tab-actions')
        {{-- Grupa 1: widok (co widzę) --}}
        <div role="group" aria-label="Widok i filtry" style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">
            <span class="text-muted" style="font-size:.6875rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase" aria-hidden="true">Widok</span>
            <div style="display:inline-flex;overflow:hidden;border:1px solid #d1d5db;border-radius:.5rem;background:#fff">
                <button type="button" @click="toggle()" :aria-expanded="open.toString()" aria-controls="page-tree" aria-expanded="true"
                    class="{{ $seg }}" style="{{ $segStyle }}">
                    <i class="fa-solid" :class="open ? 'fa-table-columns' : 'fa-sitemap'" aria-hidden="true"></i>
                    <span x-text="open ? 'Ukryj drzewo' : 'Pokaż drzewo'">Ukryj drzewo</span>
                </button>
                <button type="button" @click="setFull(! full)" :aria-pressed="full.toString()" aria-pressed="false"
                    class="{{ $seg }}" style="{{ $segStyle }};border-left:1px solid #d1d5db" title="Drzewo na całą szerokość ekranu, w kolumnach (bez panelu szczegółów)">
                    <i class="fa-solid" :class="full ? 'fa-compress' : 'fa-expand'" aria-hidden="true"></i>
                    <span x-text="full ? 'Drzewo i szczegóły' : 'Drzewo na całą stronę'">Drzewo na całą stronę</span>
                </button>
                <button type="button" @click="$store.adminNav.toggleCollapsed()" :aria-pressed="$store.adminNav.collapsed.toString()" aria-pressed="false"
                    class="{{ $seg }}" style="{{ $segStyle }};border-left:1px solid #d1d5db" title="Zwiń lub rozwiń menu boczne panelu">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    <span x-text="$store.adminNav.collapsed ? 'Rozwiń menu' : 'Zwiń menu'">Zwiń menu</span>
                </button>
            </div>
            <button type="button" onclick="openBulkDialog()" aria-haspopup="dialog" class="{{ $tool }}" style="{{ $toolStyle }}">
                <i class="fa-solid fa-filter" aria-hidden="true"></i> Filtry i operacje
            </button>
        </div>

        {{-- Grupa 2: akcje (co robię) --}}
        <div role="group" aria-label="Akcje strony" style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">
            <a href="{{ route('admin.podstrony.index', ['widok' => 'lista', 'status' => 'trashed']) }}" class="{{ $tool }}" style="{{ $toolStyle }}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i> Kosz
            </a>
            <a href="{{ route('admin.podstrony.eksport') }}" class="{{ $tool }}" style="{{ $toolStyle }}">
                <i class="fa-solid fa-file-csv" aria-hidden="true"></i> Eksport CSV
            </a>
        </div>
    @endpush

    {{-- Główna akcja widoku: po prawej w rzędzie zakładek --}}
    @push('content-tab-primary')
            @php $addBtn = 'inline-flex items-center bg-brand-dark text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2'; @endphp
            @if ($selected)
                {{-- Przycisk dzielony: główna część dodaje podstronę wybranej strony, strzałka rozwija obie możliwości
                     (podstrona albo strona najwyższego poziomu). Escape zamyka listę i oddaje fokus strzałce. --}}
                <div class="relative" style="display:inline-flex" x-data="{ open: false }" @keydown.escape.prevent="open = false; $refs.addToggle.focus()" @click.outside="open = false">
                    <a href="{{ route('admin.podstrony.create', ['parent_id' => $selected->id]) }}" class="{{ $addBtn }}" style="min-height:2.25rem;padding:.375rem 1rem;gap:.375rem;border-radius:.25rem 0 0 .25rem"
                        title="Nowa strona pod „{{ $selected->title }}”">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj podstronę
                    </a>
                    <button type="button" x-ref="addToggle" @click="open = ! open" :aria-expanded="open.toString()" aria-expanded="false" aria-controls="add-page-menu"
                        aria-label="Gdzie dodać nową stronę" class="{{ $addBtn }}" style="min-height:2.25rem;padding:.375rem .625rem;border-left:1px solid rgba(255,255,255,.4);border-radius:0 .25rem .25rem 0">
                        <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                    </button>
                    <div id="add-page-menu" x-show="open" x-cloak class="absolute right-0 top-full z-30 mt-1 rounded-lg border border-gray-200 bg-white py-1.5 shadow-xl" style="min-width:18rem">
                        <p class="px-3 pb-1 pt-0.5 text-xs font-bold text-muted">Dodaj nową stronę</p>
                        <a href="{{ route('admin.podstrony.create', ['parent_id' => $selected->id]) }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-ink hover:bg-gray-100 focus-visible:bg-gray-100 focus-visible:outline-none">
                            <i class="fa-solid fa-indent w-4 text-center text-gray-500" aria-hidden="true"></i><span>jako podstronę „<span class="font-bold">{{ $selected->title }}</span>”</span>
                        </a>
@unless ($mounted)
                        <a href="{{ route('admin.podstrony.create') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-ink hover:bg-gray-100 focus-visible:bg-gray-100 focus-visible:outline-none">
                            <i class="fa-solid fa-house w-4 text-center text-gray-500" aria-hidden="true"></i><span>na najwyższym poziomie</span>
                        </a>
                        @endunless
                    </div>
                </div>
            @else
                <a href="{{ route('admin.podstrony.create') }}" class="{{ $addBtn }} rounded" style="min-height:2.25rem;padding:.375rem 1rem;gap:.375rem">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj stronę
                </a>
            @endif
    @endpush

    @include('admin.partials.content-nav-tabs')

    <div class="grid items-start gap-4"
         :style="twoCols ? 'grid-template-columns:' + width + 'px 0.75rem minmax(0,1fr);column-gap:0' : ''">

        {{-- ═════════ Lewy panel: drzewo stron ═════════ --}}
        <nav aria-label="Drzewo stron" id="page-tree" x-show="open" :class="{ 'tree-full': full, 'opt-hide-drafts': opts.hideDrafts, 'opt-menu-only': opts.menuOnly, 'opt-hide-projects': opts.hideProjects, 'opt-no-chips': opts.noChips, 'opt-no-counts': opts.noCounts }" class="min-w-0 rounded-md bg-white" :style="twoCols ? 'position:sticky;top:1rem;align-self:start' : ''"
            x-data="{
                q: '',
                filterInfo: '',
                filter() {
                    const q = this.q.trim().toLowerCase();
                    if (window.pageTreeState) window.pageTreeState.paused = !! q;
                    const items = this.$root.querySelectorAll('[data-tree-node]');
                    const groups = this.$root.querySelectorAll('[data-tree-group]');
                    items.forEach(li => { li.hidden = false; });
                    groups.forEach(g => { g.hidden = false; });
                    if (! q) { this.filterInfo = ''; return; }
                    const hits = [...items].filter(li => li.dataset.title.includes(q)).length;
                    this.filterInfo = hits ? 'Pasuje stron: ' + hits + ' z ' + items.length + '.' : 'Żadna strona nie pasuje do filtru.';
                    groups.forEach(g => {
                        const hit = g.dataset.title.includes(q);
                        g.hidden = ! hit;
                        if (hit) Alpine.$data(g).open = true;
                    });
                    items.forEach(li => {
                        const self = li.dataset.title.includes(q);
                        const sub = [...li.querySelectorAll('[data-tree-node]')].some(d => d.dataset.title.includes(q));
                        li.hidden = ! (self || sub);
                        if (sub && li.hasAttribute('x-data')) Alpine.$data(li).open = true;
                    });
                },
                setAll(open) {
                    this.$root.querySelectorAll('[data-tree-node][x-data], [data-tree-group]').forEach(li => { Alpine.$data(li).open = open; });
                },
                // Opcje widoku drzewa (tylko wygląd, zapamiętane w przeglądarce): panel legendy i opcji.
                panel: '',
                opts: (() => { try { return Object.assign({ hideDrafts: false, menuOnly: false, hideProjects: false, noChips: false, noCounts: false }, JSON.parse(localStorage.getItem('pageTreeOpts') || '{}')); } catch (e) { return { hideDrafts: false, menuOnly: false, hideProjects: false, noChips: false, noCounts: false }; } })(),
                saveOpts() { try { localStorage.setItem('pageTreeOpts', JSON.stringify(this.opts)); } catch (e) {} },
                // Układ drzewa: „az” — strony z podstronami na górze, w obu grupach alfabetycznie; „order” — zapisana kolejność
                // (tylko w niej da się przeciąganiem zmieniać kolejność). Wybór zapamiętany w przeglądarce.
                sort: (() => { try { return localStorage.getItem('pageTreeSort') || 'az'; } catch (e) { return 'az'; } })(),
                setSort(mode) {
                    this.sort = mode;
                    try { localStorage.setItem('pageTreeSort', mode); } catch (e) {}
                    this.applySort();
                },
                applySort() {
                    const az = this.sort === 'az';
                    this.$root.dataset.sort = this.sort;
                    this.$root.querySelectorAll('[data-tree-sep]').forEach(n => n.remove());
                    this.$root.querySelectorAll('ul[data-tree-list]').forEach(ul => {
                        const items = [...ul.children].filter(n => n.matches('[data-tree-node]'));
                        items.sort(az
                            ? (a, b) => (b.dataset.folder - a.dataset.folder) || a.dataset.title.localeCompare(b.dataset.title, 'pl')
                            : (a, b) => a.dataset.pos - b.dataset.pos);
                        items.forEach(li => ul.appendChild(li));
                        const firstPage = items.find(li => li.dataset.folder === '0');
                        if (az && firstPage && firstPage !== items[0] && ! ul.classList.contains('tree-sub')) {
                            const sep = document.createElement('li');
                            sep.className = 'tree-sep'; sep.setAttribute('aria-hidden', 'true'); sep.dataset.treeSep = '';
                            ul.insertBefore(sep, firstPage);
                        }
                    });
                },
            }" x-init="applySort()">
            <div class="space-y-2 border-b border-gray-100 px-2.5 py-2">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="min-w-0 truncate text-sm font-bold text-ink">Struktura serwisu <span class="font-normal text-muted">({{ $total }})</span></h2>
                    <div class="flex flex-none items-center gap-0.5">
                        <div role="group" aria-label="Układ drzewa" class="mr-0.5 flex flex-none whitespace-nowrap rounded bg-gray-100 p-0.5 text-[11px] font-bold">
                            <button type="button" @click="setSort('az')" :aria-pressed="(sort === 'az').toString()" title="Strony z podstronami na górze, alfabetycznie"
                                :class="sort === 'az' ? 'bg-white text-ink shadow-sm' : 'text-muted hover:text-ink'"
                                class="rounded px-1.5 py-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">A–Z</button>
                            <button type="button" @click="setSort('order')" :aria-pressed="(sort === 'order').toString()" title="Zapisana kolejność — tylko w niej przeciąganiem zmienisz kolejność"
                                :class="sort === 'order' ? 'bg-white text-ink shadow-sm' : 'text-muted hover:text-ink'"
                                class="rounded px-1.5 py-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">Kolejność</button>
                        </div>
                        <button type="button" @click="setAll(true)" class="rounded p-1.5 text-xs text-muted hover:bg-gray-100 hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark" title="Rozwiń wszystko" aria-label="Rozwiń wszystkie gałęzie">
                            <i class="fa-solid fa-angles-down" aria-hidden="true"></i>
                        </button>
                        <button type="button" @click="setAll(false)" class="rounded p-1.5 text-xs text-muted hover:bg-gray-100 hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark" title="Zwiń wszystko" aria-label="Zwiń wszystkie gałęzie">
                            <i class="fa-solid fa-angles-up" aria-hidden="true"></i>
                        </button>
                        <button type="button" @click="panel = panel === 'legend' ? '' : 'legend'" :aria-expanded="(panel === 'legend').toString()" aria-expanded="false" aria-controls="tree-legend" title="Legenda" aria-label="Legenda"
                            :class="panel === 'legend' ? 'bg-brand-light text-ink' : 'text-muted hover:bg-gray-100 hover:text-brand-dark'" class="rounded p-1.5 text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        </button>
                        <button type="button" @click="panel = panel === 'opts' ? '' : 'opts'" :aria-expanded="(panel === 'opts').toString()" aria-expanded="false" aria-controls="tree-opts" title="Opcje widoku drzewa" aria-label="Opcje widoku drzewa"
                            :class="panel === 'opts' ? 'bg-brand-light text-ink' : 'text-muted hover:bg-gray-100 hover:text-brand-dark'" class="relative rounded p-1.5 text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                            <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                            <span x-show="Object.values(opts).some(Boolean)" x-cloak class="absolute -right-0.5 -top-0.5 rounded-full bg-brand-dark px-1 text-[9px] leading-tight text-white" x-text="Object.values(opts).filter(Boolean).length"></span>
                        </button>
                    </div>
                </div>
                <div>
                    <label for="tree-filter" class="sr-only">Filtruj drzewo po tytule</label>
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-muted" aria-hidden="true"></i>
                        <input type="search" id="tree-filter" x-model="q" @input="filter()" placeholder="Filtruj drzewo…" autocomplete="off" aria-describedby="tree-filter-status"
                            class="w-full rounded border-gray-500 py-1 pl-8 text-sm focus:border-brand-dark focus:ring-brand-dark">
                    </div>
                    {{-- Wynik filtrowania: widoczny tekst i komunikat dla czytników ekranu (element zawsze w DOM, więc aria-live działa). --}}
                    <p id="tree-filter-status" role="status" aria-live="polite" class="mt-1 text-xs text-muted" :class="filterInfo ? '' : 'sr-only'" x-text="filterInfo"></p>
                </div>
                {{-- Gałęzie redaktora (grupa albo osoba, jak „DB mounts” w TYPO3): drzewo zaczyna się od nich. --}}
                @if ($mounted)
                    <p class="flex items-start gap-2 rounded bg-gray-50 px-2.5 py-1.5 text-xs text-ink">
                        <i class="fa-solid fa-user-lock mt-0.5 text-muted" aria-hidden="true"></i>
                        <span>Widzisz tylko swoje gałęzie stron: {{ $treeRoots->pluck('title')->implode(', ') }}. Nowe strony dodasz wewnątrz nich.</span>
                    </p>
                @endif
                {{-- Gałąź: drzewo zawężone do jednej strony z podstronami (?galaz=ID, zapamiętane w sesji). --}}
                @if ($branch)
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded bg-brand-light px-2.5 py-1.5 text-xs text-ink" role="status">
                        <i class="fa-solid fa-code-branch text-brand-dark" aria-hidden="true"></i>
                        <span class="min-w-0 flex-1">Tylko gałąź:
                            @foreach ($branchRootline as $bAnc){{ $bAnc->title }} › @endforeach<strong>{{ $branch->title }}</strong></span>
                        <a href="{{ route('admin.podstrony.index', ['galaz' => 0, 'wybrana' => $selected?->id]) }}" class="font-bold text-brand-dark underline hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">Pokaż całe drzewo</a>
                    </div>
                @endif
                {{-- Schowek: strona wycięta albo skopiowana z menu strony (Ctrl+X / Ctrl+C), wklejanie z menu innej strony. --}}
                <div id="tree-clip" hidden class="flex items-center gap-2 rounded bg-gray-50 px-2.5 py-1.5 text-xs text-ink">
                    <i class="fa-solid fa-clipboard text-muted" aria-hidden="true"></i>
                    <span class="min-w-0 flex-1 truncate" data-clip-text></span>
                    <button type="button" data-clip-clear class="rounded px-1.5 py-0.5 font-bold text-brand-dark underline hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">Wyczyść</button>
                </div>
                @php
                    $usedTypes = $byParent->flatten()->pluck('type')->unique();
                    $typeLabels = \App\Models\Page::types();
                    $legendIcons = \App\Models\Page::typeIcons();
                    $legendRow = 'flex items-center gap-2';
                    $legendIcon = 'inline-flex w-4 flex-none justify-center text-[11px]';
                    $optBox = 'h-4 w-4 rounded border-gray-500 text-brand-dark focus:ring-brand-dark';
                    $panelBtn = 'inline-flex items-center gap-1.5 rounded px-2 py-1 text-xs font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark';
                @endphp

                <div id="tree-legend" x-show="panel === 'legend'" x-cloak class="rounded bg-gray-50 p-3 text-xs text-ink">
                    <h3 class="mb-1.5 font-bold">Stan strony (znaczek na ikonie)</h3>
                    <ul role="list" class="space-y-1">
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} tree-icon relative text-gray-500"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span> Bez znaczka — opublikowana</li>
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} tree-icon relative text-gray-500"><i class="fa-solid fa-file-lines" aria-hidden="true"></i><i class="tree-ov fa-solid fa-clock text-brand-dark" aria-hidden="true"></i></span> Zaplanowana (opublikuje się w ustawionym terminie)</li>
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} tree-icon relative text-gray-500"><i class="fa-solid fa-file-lines" aria-hidden="true"></i><i class="tree-ov fa-solid fa-pen text-muted" aria-hidden="true"></i></span> Szkic — niewidoczna dla odwiedzających</li>
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} tree-icon relative text-gray-500"><i class="fa-solid fa-file-lines" aria-hidden="true"></i><i class="tree-ov fa-solid fa-ban text-red-700" aria-hidden="true"></i></span> Wyłączona (sama albo przez stronę nadrzędną)</li>
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} tree-icon relative text-gray-500"><i class="fa-solid fa-file-lines" aria-hidden="true"></i><i class="tree-ov fa-solid fa-key text-ink" aria-hidden="true"></i></span> Dostęp ograniczony (np. tylko po zalogowaniu)</li>
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} tree-icon relative text-gray-500"><i class="fa-solid fa-file-lines" aria-hidden="true"></i><i class="tree-ov fa-solid fa-hourglass-half text-amber-800" aria-hidden="true"></i></span> Ma datę zdjęcia z publikacji (zniknie sama)</li>
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} tree-icon relative text-gray-500"><i class="fa-solid fa-file-lines" aria-hidden="true"></i><i class="tree-ov fa-solid fa-circle-exclamation text-amber-800" aria-hidden="true"></i></span> Do przeglądu — od roku bez zmian i bez oznaczenia „sprawdzone”</li>
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} text-muted" aria-hidden="true">Aa</span> Szary tytuł — strona niewidoczna publicznie</li>
                    </ul>
                    <h3 class="mb-1.5 mt-3 font-bold">Oznaczenia</h3>
                    <ul role="list" class="space-y-1">
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} text-gray-500"><i class="fa-solid fa-folder" aria-hidden="true"></i></span> Zwykła strona z podstronami (inne typy mają swoją ikonę)</li>
                        <li class="{{ $legendRow }}"><span class="inline-flex h-4 w-4 flex-none items-center justify-center rounded-full bg-gray-100 text-[10px] font-bold text-muted" aria-hidden="true">3</span> Liczba podstron</li>
                        <li class="{{ $legendRow }}"><span class="inline-flex h-4 w-4 flex-none items-center justify-center rounded-sm text-[10px] font-bold" style="background:#166534;color:#fff" aria-hidden="true">D</span> Podstrona działania</li>
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} text-amber-500"><i class="fa-solid fa-star" aria-hidden="true"></i></span> Wyróżniona</li>
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} text-gray-500"><i class="fa-solid fa-lock" aria-hidden="true"></i></span> Strona systemowa — nie można jej usunąć</li>
                        <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} text-gray-500"><i class="fa-solid fa-eye-slash" aria-hidden="true"></i></span> Ukryta w menu — działa pod swoim adresem, ale nie ma jej w menu i listach podstron</li>
                    </ul>
                    @if ($usedTypes->isNotEmpty())
                        <h3 class="mb-1.5 mt-3 font-bold">Typy stron</h3>
                        <ul role="list" class="space-y-1">
                            @foreach ($usedTypes->sortBy(fn ($t) => $typeLabels[$t] ?? $t) as $t)
                                <li class="{{ $legendRow }}"><span class="{{ $legendIcon }} text-gray-500"><i class="fa-solid {{ $legendIcons[$t] ?? 'fa-file-lines' }}" aria-hidden="true"></i></span> {{ \Illuminate\Support\Str::before($typeLabels[$t] ?? $t, ' (') }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="mt-3 text-muted">Przeciągnij stronę na środek innej, aby zrobić z niej podstronę; w układzie „Kolejność” także na górną lub dolną krawędź, aby zmienić kolejność. Z klawiatury: Alt+Shift+strzałki. Prawy przycisk myszy, „⋯” albo Shift+F10 otwiera menu akcji strony. Strzałki góra/dół przechodzą między stronami, w prawo/lewo rozwijają i zwijają gałąź, Home/End — pierwsza i ostatnia strona. Ctrl+X / Ctrl+C wycina lub kopiuje stronę do schowka, Ctrl+V wkleja ją za wybraną stroną, Ctrl+Shift+V — jako jej podstronę.</p>
                </div>

                <fieldset id="tree-opts" x-show="panel === 'opts'" x-cloak class="space-y-1.5 rounded bg-gray-50 p-3 text-xs text-ink">
                    <legend class="sr-only">Opcje widoku drzewa</legend>
                    <label class="flex items-center gap-2"><input type="checkbox" x-model="opts.hideDrafts" @change="saveOpts()" class="{{ $optBox }}"> Ukryj szkice i wyłączone</label>
                    <label class="flex items-center gap-2"><input type="checkbox" x-model="opts.menuOnly" @change="saveOpts()" class="{{ $optBox }}"> Na najwyższym poziomie tylko strony z menu</label>
                    <label class="flex items-center gap-2"><input type="checkbox" x-model="opts.hideProjects" @change="saveOpts()" class="{{ $optBox }}"> Ukryj podstrony działań</label>
                    <label class="flex items-center gap-2"><input type="checkbox" x-model="opts.noChips" @change="saveOpts()" class="{{ $optBox }}"> Bez znaczków stanu na ikonach</label>
                    <label class="flex items-center gap-2"><input type="checkbox" x-model="opts.noCounts" @change="saveOpts()" class="{{ $optBox }}"> Bez liczby podstron</label>
                    <p class="pt-1 text-muted">Opcje zmieniają tylko widok drzewa w tej przeglądarce — strony się nie zmieniają.</p>
                </fieldset>
            </div>
            {{-- Instrukcja przeciągania tylko dla czytników ekranu (wizualnie zbędna — przeciąganie widać po kursorze);
                 skróty klawiszowe muszą zostać dostępne dla osób bez myszy. --}}
            <p id="tree-dnd-help" class="sr-only">
                Przeciągnij stronę: na górną lub dolną krawędź innej — zmienia kolejność (tylko w układzie „Kolejność”), na środek — wkłada ją jako podstronę.
                Z klawiatury: zaznacz stronę i użyj Alt+Shift+strzałek
                (góra/dół — kolejność, w prawo — w głąb poprzedniej, w lewo — poziom wyżej).
                Shift+F10 lub klawisz Menu na stronie otwiera menu jej akcji.
                Strzałki góra i dół przechodzą między stronami, w prawo rozwija gałąź lub przechodzi do pierwszej podstrony, w lewo zwija gałąź lub wraca do strony nadrzędnej, Home i End — pierwsza i ostatnia strona.
                Ctrl+X wycina, Ctrl+C kopiuje stronę do schowka; Ctrl+V wkleja ją za stroną z fokusem, Ctrl+Shift+V — jako jej podstronę.
            </p>
            <div id="tree-dnd-status" role="status" aria-live="polite" class="sr-only"></div>
            <div class="overflow-y-auto px-1.5 py-1.5" :style="full ? '' : 'max-height:calc(100vh - 16rem)'" style="max-height:calc(100vh - 16rem)" id="tree-scroll"
                @click="if (full && $event.target.closest('a[href]')) setFull(false)">
                @if ($treeRoots->isEmpty() && $projectGroups->isEmpty() && $technicalGroups->isEmpty())
                    <p class="px-2 py-6 text-center text-sm text-muted">Brak stron. Dodaj pierwszą stronę przyciskiem powyżej.</p>
                @else
                    @include('admin.pages.partials.tree-node', ['nodes' => $treeRoots, 'depth' => 0, 'canDrag' => true, 'inheritedDisabled' => $inheritedDisabled])
                    @if ($projectGroups->isNotEmpty())
                        {{-- Podstrony działań: każda grupa zwinięta, dopóki nie jest w niej wybrana strona. --}}
                        <div data-tree-projects>
                        <h3 class="mx-2 mb-1 mt-3 border-t border-gray-200 pt-2 text-[11px] font-bold uppercase tracking-wide text-muted">Podstrony działań</h3>
                        <ul role="list" data-tree-groups>
                            @foreach ($projectGroups as $g)
                                <li data-tree-group data-title="{{ \Illuminate\Support\Str::lower($g['title'] . ' ' . $g['pages']->pluck('title')->implode(' ')) }}" x-data="{ open: {{ $g['open'] ? 'true' : 'false' }} }">
                                    <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-expanded="{{ $g['open'] ? 'true' : 'false' }}" aria-controls="tree-proj-{{ $g['id'] }}"
                                        class="flex min-h-6 w-full items-center gap-1.5 rounded-sm py-px pr-1.5 text-left text-sm font-semibold text-ink hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                                        <span class="flex w-6 flex-none justify-center text-[11px] text-muted"><i class="fa-solid fa-chevron-right transition-transform" :class="open ? 'rotate-90' : ''" aria-hidden="true"></i></span>
                                        <span class="inline-flex h-4 w-4 flex-none items-center justify-center rounded-sm text-[10px] font-bold leading-none" style="background:#166534;color:#fff" aria-hidden="true">D</span>
                                        <span class="min-w-0 flex-1 truncate"><span class="sr-only">Działanie: </span>{{ $g['title'] }}</span>
                                        <span class="rounded-full bg-gray-100 px-1.5 text-[10px] font-bold text-muted"><span class="sr-only">podstron: </span>{{ $g['pages']->count() }}</span>
                                    </button>
                                    <div id="tree-proj-{{ $g['id'] }}" x-show="open" @unless ($g['open']) x-cloak @endunless>
                                        @include('admin.pages.partials.tree-node', ['nodes' => $g['pages'], 'depth' => 1, 'canDrag' => true, 'inheritedDisabled' => $inheritedDisabled])
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        </div>
                    @endif
                    @if ($technicalGroups->isNotEmpty() && view()->exists('technical-pages::tree-group'))
                        {{-- Moduł „Strony techniczne” (modules/TechnicalPages). --}}
                        @include('technical-pages::tree-group', ['technicalGroups' => $technicalGroups, 'inheritedDisabled' => $inheritedDisabled])
                    @endif
                @endif
                <div data-tree-root-drop @if ($mounted) data-disabled @endif class="mt-2 hidden rounded border-2 border-dashed border-brand/50 px-3 py-3 text-center text-xs font-bold text-brand-dark">
                    Upuść tutaj, aby przenieść na poziom główny
                </div>
            </div>
        </nav>

        {{-- Separator: przeciąganie myszą lub strzałkami zmienia szerokość drzewa (WAI-ARIA window splitter). --}}
        <div x-show="twoCols" x-cloak role="separator" aria-orientation="vertical" tabindex="0"
             aria-label="Szerokość drzewa stron" aria-controls="page-tree"
             :aria-valuenow="width" aria-valuemin="224" aria-valuemax="560"
             @pointerdown.prevent="drag($event)" @keydown="resizeKey($event)"
             class="group flex h-full cursor-col-resize items-center justify-center self-stretch focus-visible:outline-none" style="min-height:8rem">
            <span class="h-12 w-1 rounded bg-gray-300 transition group-hover:bg-brand-dark group-focus-visible:bg-brand-dark group-focus-visible:ring-2 group-focus-visible:ring-brand-dark group-focus-visible:ring-offset-1" aria-hidden="true"></span>
        </div>

        {{-- ═════════ Prawy panel: szczegóły wybranej strony ═════════ --}}
        <section class="min-w-0 space-y-4" aria-labelledby="pane-heading" x-show="! full">
            @if ($selected)
                {{-- Ścieżka --}}
                <nav aria-label="Ścieżka strony" class="text-xs text-muted">
                    <a href="{{ route('admin.podstrony.index') }}" class="hover:text-brand-dark hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"><i class="fa-solid fa-house" aria-hidden="true"></i><span class="sr-only">Poziom główny</span></a>
                    @foreach ($rootline as $ancestor)
                        <span aria-hidden="true" class="mx-1">›</span>
                        <a href="{{ route('admin.podstrony.index', ['wybrana' => $ancestor->id]) }}" class="hover:text-brand-dark hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">{{ $ancestor->title }}</a>
                    @endforeach
                    <span aria-hidden="true" class="mx-1">›</span>
                    <span class="font-semibold text-ink" aria-current="page">{{ $selected->title }}</span>
                </nav>

                {{-- Karta strony --}}
                <div class="p-5 rounded-md bg-white">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="pane-heading" class="text-xl font-bold text-ink">{{ $selected->title }}</h2>
                            <p class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                @include('admin.pages.partials.status-chip', ['page' => $selected, 'inherited' => isset($inheritedDisabled[$selected->id])])
                                <span class="font-bold text-muted">{{ \App\Models\Page::types()[$selected->type] ?? $selected->type }}</span>
                                @if ($selected->isWip())<span class="font-bold text-ink"><i class="fa-solid fa-person-digging" aria-hidden="true"></i> WIP</span>@endif
                                @if ($selected->is_featured)<span class="font-bold text-ink"><i class="fa-solid fa-star" aria-hidden="true"></i> Wyróżniona</span>@endif
                                @if ($selected->is_system)<span class="font-bold text-muted"><i class="fa-solid fa-lock" aria-hidden="true"></i> Systemowa</span>@endif
                                @if ($selected->is_locked)<span class="font-bold text-muted"><i class="fa-solid fa-user-lock" aria-hidden="true"></i> Zablokowana</span>@endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($canEditSelected)
                                <a href="{{ route('admin.podstrony.edit', $selected) }}"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded bg-brand-dark px-4 py-1.5 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                                    <i class="fa-solid fa-pen" aria-hidden="true"></i> Edytuj
                                </a>
                            @endif
                            @php $selectedPublic = $selectedLive && ! $selected->isSysFolder(); @endphp
                            <a href="{{ $selectedPublic ? $selected->publicUrl() : $selected->previewUrl() }}" target="_blank" rel="noopener" class="{{ $btn }}">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i> {{ $selectedPublic ? 'Podgląd publiczny' : 'Podgląd roboczy' }}<span class="sr-only"> (nowa karta)</span>
                            </a>
                        </div>
                    </div>

                    @if (isset($inheritedDisabled[$selected->id]))
                        @php $disabledParent = $rootline->firstWhere('id', $inheritedDisabled[$selected->id]); @endphp
                        <p class="mt-3 rounded-md bg-red-50 px-3 py-2 text-xs text-red-800" role="status">
                            <i class="fa-solid fa-ban mr-1" aria-hidden="true"></i>
                            Ta strona jest niedostępna dla odwiedzających, bo wyłączono stronę nadrzędną
                            @if ($disabledParent)„<a href="{{ route('admin.podstrony.index', ['wybrana' => $disabledParent->id]) }}" class="font-bold underline">{{ $disabledParent->title }}</a>”@endif.
                            Włącz ją, aby przywrócić dostęp do podstron.
                        </p>
                    @endif

                    {{-- Doktypy jak w TYPO3 (skrót, link, folder systemowy) i „Ukryj w menu”: dokąd prowadzi strona i gdzie jej nie ma. --}}
                    @php
                        $selectedShortcut = $selected->isShortcut() ? $selected->shortcutTarget() : null;
                        $selectedLinkTarget = ($selected->isMenuLink() || $selected->isRedirect()) ? $selected->redirectTarget() : null;
                    @endphp
                    @if ($selected->isShortcut())
                        <p class="mt-3 rounded-md bg-gray-50 px-3 py-2 text-xs text-ink" data-doktype-note>
                            <i class="fa-solid fa-diamond-turn-right mr-1 text-brand-dark" aria-hidden="true"></i>
                            Skrót — {{ \Illuminate\Support\Str::lower(\App\Models\Page::SHORTCUT_MODES[$selected->typeData()['shortcut_mode'] ?? 'first_child'] ?? '') }}:
                            @if ($selectedShortcut)
                                odwiedzający trafiają na „<a href="{{ route('admin.podstrony.index', ['wybrana' => $selectedShortcut->id]) }}" class="font-bold text-brand-dark underline">{{ $selectedShortcut->title }}</a>” <span class="font-mono">({{ parse_url($selectedShortcut->navUrl(), PHP_URL_PATH) ?: '/' }})</span>.
                            @else
                                <strong>brak celu</strong> (nie ma opublikowanej podstrony albo wskazanej strony) — odwiedzający trafią na stronę nadrzędną.
                            @endif
                        </p>
                    @elseif ($selected->isMenuLink() || $selected->isRedirect())
                        <p class="mt-3 rounded-md bg-gray-50 px-3 py-2 text-xs text-ink" data-doktype-note>
                            <i class="fa-solid {{ $selected->isMenuLink() ? 'fa-link' : 'fa-share' }} mr-1 text-brand-dark" aria-hidden="true"></i>
                            @if ($selectedLinkTarget) Prowadzi do: <span class="break-all font-mono">{{ $selectedLinkTarget }}</span>@else <strong>Adres docelowy nie jest ustawiony.</strong>@endif
                        </p>
                    @elseif ($selected->isSysFolder())
                        <p class="mt-3 rounded-md bg-gray-50 px-3 py-2 text-xs text-ink" data-doktype-note>
                            <i class="fa-solid fa-box-archive mr-1 text-brand-dark" aria-hidden="true"></i>
                            Folder systemowy — porządkuje strony w panelu. Nie ma strony publicznej (adres daje „Nie znaleziono”), nie ma go w menu, na mapie strony ani w listach podstron; podstrony w środku działają pod swoimi adresami.
                        </p>
                    @endif
                    @if ($selected->isHiddenInMenu())
                        <p class="mt-3 rounded-md bg-gray-50 px-3 py-2 text-xs text-ink" data-hidden-in-menu-note>
                            <i class="fa-solid fa-eye-slash mr-1 text-gray-600" aria-hidden="true"></i>
                            Ukryta w menu — strona działa pod swoim adresem, ale nie ma jej w menu głównym, menu bocznym, drzewie działu ani w listach podstron.
                        </p>
                    @endif

                    {{-- Daty (jak starttime/endtime w TYPO3): zdjęcie z publikacji i przegląd treści po terminie. --}}
                    @if ($selected->is_published && $selected->unpublish_at)
                        <p class="mt-3 rounded-md bg-amber-50 px-3 py-2 text-xs text-ink" role="status">
                            <i class="fa-solid fa-hourglass-half mr-1 text-amber-800" aria-hidden="true"></i>
                            Strona zniknie ze strony publicznej <strong>{{ $selected->unpublish_at->format('d.m.Y H:i') }}</strong> ({{ $selected->unpublish_at->diffForHumans() }}). Datę zmienisz w edycji strony.
                        </p>
                    @endif
                    @if ($selectedReviewDue)
                        <div class="mt-3 flex flex-wrap items-center gap-2 rounded-md bg-amber-50 px-3 py-2 text-xs text-ink" role="status">
                            <span class="min-w-0 flex-1"><i class="fa-solid fa-circle-exclamation mr-1 text-amber-800" aria-hidden="true"></i>
                                Do przeglądu: treść bez zmian od <strong>{{ $selected->updated_at->format('d.m.Y') }}</strong>. Sprawdź, czy jest aktualna.</span>
                            <form method="POST" action="{{ route('admin.przeglad-tresci.reviewed') }}">
                                @csrf <input type="hidden" name="items[]" value="pages:{{ $selected->id }}">
                                <button type="submit" class="{{ $ghost }}"><i class="fa-solid fa-check" aria-hidden="true"></i> Oznacz jako sprawdzoną</button>
                            </form>
                        </div>
                    @endif

                    {{-- Wersja robocza zmian (Workspaces w TYPO3): kopia w edytorze blokowym, publiczna strona bez zmian do publikacji. --}}
                    @if ($selectedDraft)
                        <div id="wersja-robocza" class="mt-3 scroll-mt-24 rounded-md bg-amber-50 px-3 py-2 text-xs text-ink" role="status">
                            <p><i class="fa-solid fa-code-branch mr-1 text-amber-800" aria-hidden="true"></i>
                                <strong>Wersja robocza zmian</strong> z {{ $selectedDraft->updated_at->format('d.m.Y H:i') }}@if ($selectedDraft->user) ({{ $selectedDraft->user->name }})@endif — odwiedzający widzą poprzednią wersję.
                                @if ($selectedDraft->submitted_at)<br><i class="fa-solid fa-hourglass-half mr-1 text-amber-800" aria-hidden="true"></i>Zgłoszona do akceptacji {{ $selectedDraft->submitted_at->format('d.m.Y H:i') }}@if ($selectedDraft->submittedBy) przez {{ $selectedDraft->submittedBy->name }}@endif.@endif
                                @unless ($selectedDraft->differsFromPage())<br>Na razie nie różni się od opublikowanej strony.@endunless
                            </p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                <a href="{{ $selected->draftPreviewUrl() }}" target="_blank" rel="noopener" class="{{ $ghost }}"><i class="fa-solid fa-eye" aria-hidden="true"></i> Podgląd zmian<span class="sr-only"> (nowa karta)</span></a>
                                @if ($canEditSelected)
                                    <a href="{{ route('admin.podstrony.bloki.edit', [$selected, 'robocza' => 1]) }}" class="{{ $ghost }}"><i class="fa-solid fa-pen" aria-hidden="true"></i> Edytuj wersję roboczą</a>
                                    @if (auth()->user()->publishesWithoutApproval())
                                        <form method="POST" action="{{ route('admin.podstrony.robocza.opublikuj', $selected) }}" data-confirm="Opublikować zmiany z wersji roboczej? Odwiedzający od razu zobaczą nową treść; poprzednia zostanie w historii.">
                                            @csrf <button type="submit" class="{{ $ghost }}"><i class="fa-solid fa-upload" aria-hidden="true"></i> Opublikuj zmiany</button>
                                        </form>
                                    @elseif (! $selectedDraft->submitted_at)
                                        <form method="POST" action="{{ route('admin.podstrony.robocza.zglos', $selected) }}">
                                            @csrf <button type="submit" class="{{ $ghost }}"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Wyślij do akceptacji</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.podstrony.robocza.odrzuc', $selected) }}" data-confirm="Odrzucić wersję roboczą? Przygotowane zmiany przepadną, strona zostanie bez zmian.">
                                        @csrf @method('DELETE') <button type="submit" class="inline-flex min-h-9 items-center gap-1.5 rounded px-2.5 py-1.5 text-xs font-bold text-red-800 hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Odrzuć</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endif

                    @unless ($canEditSelected)
                        <p class="mt-3 rounded border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700">
                            <i class="fa-solid fa-user-lock mr-1" aria-hidden="true"></i> Strona jest zablokowana do edycji przez administratora.
                        </p>
                    @endunless

                    {{-- Najważniejsze: adres, menu, ostatnia zmiana; reszta (położenie, nawigacja, publikacja) w „Więcej o stronie”. --}}
                    <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                        <div><dt class="text-xs font-semibold text-muted">Adres</dt><dd class="mt-0.5 break-all font-mono text-xs">/{{ $selected->slug }}</dd></div>
                        <div><dt class="text-xs font-semibold text-muted">W menu</dt><dd class="mt-0.5">
                            @if ($selectedMenu)
                                {{ collect($selectedMenu)->map(fn ($p) => $p['location_label'].($p['parent'] ? ' › '.$p['parent'] : ''))->unique()->implode(', ') }}
                                <a href="#menu-nawigacji" onclick="document.getElementById('menu-nawigacji').open = true" class="ml-1 text-xs font-bold text-brand-dark underline">zmień</a>
                            @else
                                Nie <a href="#menu-nawigacji" onclick="document.getElementById('menu-nawigacji').open = true" class="ml-1 text-xs font-bold text-brand-dark underline">dodaj</a>
                            @endif
                        </dd></div>
                        <div><dt class="text-xs font-semibold text-muted">Ostatnia zmiana</dt><dd class="mt-0.5">{{ $selected->updated_at?->format('d.m.Y H:i') ?? '—' }}</dd></div>
                    </dl>
                    <details class="mt-3 text-sm" id="wiecej-o-stronie">
                        <summary class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 text-xs font-bold text-brand-dark hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"><i class="fa-solid fa-chevron-down text-[10px]" aria-hidden="true"></i> Więcej o stronie</summary>
                        <dl class="mt-2 grid gap-x-6 gap-y-3 sm:grid-cols-2 xl:grid-cols-3">
                        <div><dt class="text-xs font-semibold text-muted">Strona nadrzędna</dt>
                            <dd class="mt-0.5">@if ($rootline->isNotEmpty())<a href="{{ route('admin.podstrony.index', ['wybrana' => $rootline->last()->id]) }}" class="text-brand-dark hover:underline">{{ $rootline->last()->title }}</a>@else<span class="text-muted">— strona najwyższego poziomu</span>@endif</dd></div>
                        <div>
                            <dt class="text-xs font-semibold text-muted">Pozycja</dt>
                            <dd class="mt-0.5 flex flex-wrap items-center gap-2">
                                <span><span class="font-bold">{{ $position + 1 }}</span> z {{ $siblings->count() }}</span>
                                <span class="text-xs text-muted">{{ $siblingsLabel }}</span>
                                @if ($canEditSelected && $siblings->count() > 1)
                                    @include('admin.pages.partials.position-buttons', ['page' => $selected, 'parentId' => $parentKey ?: null, 'index' => $position, 'count' => $siblings->count(), 'selectedId' => $selected->id])
                                @endif
                            </dd>
                        </div>
                        <div><dt class="text-xs font-semibold text-muted">Nawigacja po podstronach</dt><dd class="mt-0.5">{{ $selected->show_side_nav ? (\App\Models\Page::SIDE_NAV_STYLES[$selected->side_nav_style] ?? 'Boczne drzewo') : 'Wyłączona' }}</dd></div>
                        <div><dt class="text-xs font-semibold text-muted">Tytuł w nawigacji</dt><dd class="mt-0.5">@if (filled($selected->nav_title)){{ $selected->nav_title }}@else<span class="text-muted">jak tytuł strony</span>@endif</dd></div>
                        {{-- Ustawienia dziedziczone w głąb drzewa (slide w TYPO3): własne, z której strony nadrzędnej albo brak. --}}
                        @foreach (\App\Models\Page::INHERITED_SETTINGS as $inhKey => $inhDef)
                            @php $inh = $selected->inheritedSetting($inhKey); @endphp
                            <div data-inherited="{{ $inhKey }}"><dt class="text-xs font-semibold text-muted">{{ $inhDef['label'] }}</dt><dd class="mt-0.5">
                                @if (! $inh)
                                    <span class="text-muted">{{ ! empty(($selected->layout_data ?? [])[$inhDef['off']]) ? 'wyłączony na tej stronie' : 'brak' }}</span>
                                @elseif ($inh['inherited'])
                                    dziedziczony z „<a href="{{ route('admin.podstrony.index', ['wybrana' => $inh['source']->id]) }}" class="text-brand-dark hover:underline">{{ $inh['source']->title }}</a>”
                                @else
                                    własny{{ $inhKey === 'contact' ? ': '.$inh['values']['contact_name'] : '' }}
                                @endif
                            </dd></div>
                        @endforeach
                        @if ($selected->publish_at && ! $selectedLive && $selected->is_published)
                            <div><dt class="text-xs font-semibold text-muted">Publikacja</dt><dd class="mt-0.5">{{ $selected->publish_at->format('d.m.Y H:i') }}</dd></div>
                        @endif
                        @if ($personsCount)
                            <div><dt class="text-xs font-semibold text-muted">Osoby</dt><dd class="mt-0.5"><a href="{{ route('admin.osoby.index') }}" class="text-brand-dark hover:underline">{{ $personsCount }} {{ trans_choice('osoba|osoby|osób', $personsCount) }}</a></dd></div>
                        @endif
                        </dl>
                    </details>
                    {{-- Menu nawigacji tej strony (Strony i nawigacja na jednym ekranie) --}}
                    @include('admin.pages.partials.page-menu', ['page' => $selected, 'positions' => $selectedMenu, 'mainMenuParents' => $mainMenuParents, 'btn' => $btn])
                    {{-- Historia zmian (jak „Historia/Cofnij” w TYPO3): ostatnie wersje treści, kto i co zmienił, przywrócenie wersji. --}}
                    @if ($selectedRevisions)
                        @php $lastRev = $selectedRevisions[0]; @endphp
                        <details class="text-sm" id="historia-strony">
                            <summary class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 text-xs font-bold text-brand-dark hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"><i class="fa-solid fa-chevron-down text-[10px]" aria-hidden="true"></i> Historia zmian
                                <span class="font-normal text-muted">— ostatnio {{ $lastRev['at']->diffForHumans() }}, {{ $lastRev['user'] }}</span></summary>
                            <ol class="mt-1 divide-y divide-gray-100 rounded-md bg-gray-50" role="list">
                                @foreach ($selectedRevisions as $rev)
                                    <li class="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-1.5">
                                        <time datetime="{{ $rev['at']->toIso8601String() }}" class="whitespace-nowrap text-xs font-bold text-ink">{{ $rev['at']->format('d.m.Y H:i') }}</time>
                                        <span class="text-xs text-ink">{{ $rev['user'] }}</span>
                                        <span class="min-w-0 flex-1 text-xs text-muted">{{ $rev['changed'] ? 'zmieniono: '.implode(', ', $rev['changed']) : 'bez zmian w treści' }}</span>
                                        @if ($rev['current'])
                                            <span class="text-xs font-bold text-muted">bieżąca</span>
                                        @elseif ($canEditSelected)
                                            <form method="POST" action="{{ route('admin.historia.restore', ['page', $selected->id, $rev['id']]) }}?wroc=drzewo"
                                                data-confirm="Przywrócić wersję z {{ $rev['at']->format('d.m.Y H:i') }}? Bieżąca treść zostanie zapisana w historii, więc da się do niej wrócić.">
                                                @csrf
                                                <button type="submit" class="{{ $ghost }}"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Przywróć<span class="sr-only"> wersję z {{ $rev['at']->format('d.m.Y H:i') }}</span></button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                            <p class="mt-1"><a href="{{ route('admin.historia.index', ['page', $selected->id]) }}" class="text-xs font-bold text-brand-dark underline hover:text-ink">Cała historia z porównaniem wersji</a></p>
                        </details>
                    @endif

                    {{-- Linki w treści (jak Linkvalidator w TYPO3, dla jednej strony). Rozwinięte, gdy są niedziałające. --}}
                    @php $lcBroken = $linkCheck['broken'] ?? []; @endphp
                    <details class="text-sm" id="linki-strony" @if ($lcBroken) open @endif>
                        <summary class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 text-xs font-bold text-brand-dark hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"><i class="fa-solid fa-chevron-down text-[10px]" aria-hidden="true"></i> Linki w treści
                            <span class="font-normal {{ $lcBroken ? 'text-red-800' : 'text-muted' }}">— @if (! $linkCheck) jeszcze nie sprawdzone @elseif ($lcBroken) nie działa: {{ count($lcBroken) }} @else działają @endif</span></summary>
                        <div class="mt-1 space-y-2 rounded-md bg-gray-50 p-3">
                            @if ($linkCheck)
                                <p class="text-xs text-muted">
                                    {{ $linkCheck['source'] === 'page' ? 'Sprawdzono '.\Illuminate\Support\Carbon::parse($linkCheck['at'])->format('d.m.Y H:i').' (linków: '.$linkCheck['checked'].').' : 'Z ostatniego skanu całej witryny ('.\Illuminate\Support\Carbon::parse($linkCheck['at'])->format('d.m.Y H:i').').' }}
                                    @if ($linkCheck['stale']) Treść zmieniła się od tego czasu — sprawdź ponownie. @endif
                                </p>
                                @if ($lcBroken)
                                    <ul class="space-y-1" role="list">
                                        @foreach ($lcBroken as $bl)
                                            <li class="text-xs"><i class="fa-solid fa-link-slash mr-1 text-red-700" aria-hidden="true"></i><span class="break-all font-mono text-ink">{{ $bl['url'] }}</span> <span class="text-muted">— {{ $bl['error'] }}</span></li>
                                        @endforeach
                                    </ul>
                                @endif
                            @endif
                            <form method="POST" action="{{ route('admin.podstrony.sprawdz-linki', $selected) }}">
                                @csrf
                                <button type="submit" class="{{ $btn }}"><i class="fa-solid fa-link" aria-hidden="true"></i> Sprawdź linki tej strony</button>
                            </form>
                        </div>
                    </details>

                    {{-- Szybkie akcje --}}
                    @if ($canEditSelected)
                        <div class="mt-5 flex flex-wrap items-center gap-1 border-t border-gray-100 pt-3" role="group" aria-label="Szybkie akcje strony">
                            <form method="POST" action="{{ route('admin.podstrony.widocznosc', $selected) }}">
                                @csrf @method('PATCH') <input type="hidden" name="wybrana" value="{{ $selected->id }}">
                                <button type="submit" class="{{ $ghost }}">
                                    <i class="fa-solid {{ $selected->is_published ? 'fa-eye-slash' : 'fa-eye text-green-600' }}" aria-hidden="true"></i> {{ $selected->is_published ? 'Cofnij publikację' : 'Opublikuj' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.podstrony.wylacz', $selected) }}">
                                @csrf @method('PATCH') <input type="hidden" name="wybrana" value="{{ $selected->id }}">
                                <button type="submit" class="{{ $ghost }}">
                                    <i class="fa-solid {{ $selected->is_disabled ? 'fa-power-off text-green-600' : 'fa-ban' }}" aria-hidden="true"></i> {{ $selected->is_disabled ? 'Włącz stronę' : 'Wyłącz stronę' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.podstrony.wyroznienie', $selected) }}">
                                @csrf @method('PATCH') <input type="hidden" name="wybrana" value="{{ $selected->id }}">
                                <button type="submit" class="{{ $ghost }}">
                                    <i class="fa-{{ $selected->is_featured ? 'solid text-amber-500' : 'regular' }} fa-star" aria-hidden="true"></i> {{ $selected->is_featured ? 'Usuń wyróżnienie' : 'Wyróżnij' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.podstrony.clone', $selected) }}" data-confirm="Zduplikować stronę „{{ $selected->title }}”? Kopia zostanie zapisana jako szkic.">
                                @csrf
                                <button type="submit" class="{{ $ghost }}"><i class="fa-solid fa-clone" aria-hidden="true"></i> Klonuj</button>
                            </form>
                            {{-- Deep Clone: cała gałąź jako szkice, z galerią i załącznikami; opcjonalna podmiana tekstu w tytułach. --}}
                            <div class="relative" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
                                <button type="button" class="{{ $ghost }}" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="duplicate-branch-panel">
                                    <i class="fa-solid fa-sitemap" aria-hidden="true"></i> Duplikuj z podstronami
                                </button>
                                <form id="duplicate-branch-panel" x-show="open" x-cloak method="POST" action="{{ route('admin.podstrony.duplikuj-galaz', $selected) }}"
                                    class="absolute left-0 z-20 mt-1 w-80 space-y-3 rounded-md bg-white p-4 shadow-lg">
                                    @csrf
                                    <p class="text-sm text-ink">Kopia strony „{{ $selected->title }}” i wszystkich podstron (z galerią i załącznikami) jako szkice, tuż za oryginałem.</p>
                                    <div>
                                        <label for="zamien_z" class="block text-sm font-bold text-ink">Zamień w tytułach <span class="font-normal text-muted">(opcjonalnie)</span></label>
                                        <input type="text" id="zamien_z" name="zamien_z" maxlength="120" placeholder="np. 2026" class="mt-1 w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                    </div>
                                    <div>
                                        <label for="zamien_na" class="block text-sm font-bold text-ink">na</label>
                                        <input type="text" id="zamien_na" name="zamien_na" maxlength="120" placeholder="np. 2027" class="mt-1 w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                    </div>
                                    <button type="submit" class="rounded bg-brand-dark px-3 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-dark">Duplikuj gałąź</button>
                                </form>
                            </div>
                            @if (\App\Models\ContentTemplate::pageBlocksOf($selected))
                                <div class="relative" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
                                    <button type="button" class="{{ $ghost }}" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="save-template-panel">
                                        <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i> Zapisz układ jako szablon
                                    </button>
                                    <form id="save-template-panel" x-show="open" x-cloak method="POST" action="{{ route('admin.podstrony.zapisz-szablon', $selected) }}"
                                        class="absolute left-0 z-20 mt-1 w-80 space-y-3 rounded-md bg-white p-4 shadow-lg">
                                        @csrf
                                        <p class="text-sm text-ink">Bloki tej strony staną się szablonem do wyboru przy tworzeniu strony i do wstawienia w edytorze blokowym.</p>
                                        <div>
                                            <label for="template_name" class="block text-sm font-bold text-ink">Nazwa szablonu</label>
                                            <input type="text" id="template_name" name="name" required maxlength="120" value="{{ $selected->title }}" class="mt-1 w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                        </div>
                                        <div>
                                            <label for="template_description" class="block text-sm font-bold text-ink">Opis <span class="font-normal text-muted">(opcjonalnie)</span></label>
                                            <input type="text" id="template_description" name="description" maxlength="300" placeholder="np. logotypy UE, cel, harmonogram, załączniki" class="mt-1 w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                        </div>
                                        <button type="submit" class="rounded bg-brand-dark px-3 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-dark">Zapisz szablon</button>
                                    </form>
                                </div>
                            @endif
                            {{-- Kopiuj do witryny: kopia trafia do wybranej witryny sieci jako szkic (bez strony nadrzędnej i powiązania z działaniem). --}}
                            @include('admin.partials.copy-to-site', ['action' => route('admin.podstrony.copy-to-site', $selected), 'siteId' => $selected->site_id, 'label' => $selected->title, 'note' => 'Kopia będzie szkicem w wybranej witrynie. Załączniki i galeria nie są kopiowane.', 'variant' => 'button', 'buttonClass' => $ghost])
                            @if ($projectOptions->isNotEmpty() && ! $selected->is_system)
                                <div class="relative" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
                                    <button type="button" class="{{ $ghost }}" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="to-project-panel">
                                        <i class="fa-solid fa-diagram-project" aria-hidden="true"></i> Przenieś do działania
                                    </button>
                                    <form id="to-project-panel" x-show="open" x-cloak method="POST" action="{{ route('admin.podstrony.do-projektu', $selected) }}"
                                        class="absolute left-0 top-full z-30 mt-2 w-80 space-y-3 rounded-lg border border-gray-200 bg-white p-4 shadow-xl">
                                        @csrf
                                        <div>
                                            <label for="to-project" class="mb-1 block text-xs font-bold text-ink">Działanie</label>
                                            <select id="to-project" name="project_id" required class="w-full rounded border-gray-500 py-1.5 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                                <option value="" disabled @selected(! $selected->project_id)>— wybierz działanie —</option>
                                                @foreach ($projectOptions as $po)
                                                    <option value="{{ $po->id }}" @selected($selected->project_id === $po->id)>{{ $po->title }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="to-project-display" class="mb-1 block text-xs font-bold text-ink">Pokaż w projekcie jako</label>
                                            <select id="to-project-display" name="project_display" class="w-full rounded border-gray-500 py-1.5 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                                @foreach (\App\Models\Page::PROJECT_DISPLAYS as $v => $l)
                                                    <option value="{{ $v }}" @selected(($selected->project_display ?? 'tab') === $v || ($v === 'tab' && ! $selected->project_id))>{{ \Illuminate\Support\Str::before($l, ' (') }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <label class="flex items-start gap-2 text-xs text-ink">
                                            <input type="checkbox" name="hide_from_menu" value="1" checked class="mt-0.5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                                            <span>Usuń z menu głównego (ukryj stronę i pozycje menu, które do niej prowadzą)</span>
                                        </label>
                                        <p class="text-xs text-muted">Strona razem z podstronami trafi do drzewa podstron projektu. Adres URL się nie zmienia.</p>
                                        <div class="flex items-center gap-2">
                                            <button type="submit" class="rounded bg-brand-dark px-4 py-1.5 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Przenieś</button>
                                            <button type="button" @click="open = false" class="text-sm text-muted hover:text-brand-dark">Anuluj</button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                            @unless ($selected->is_system)
                                <form method="POST" action="{{ route('admin.podstrony.destroy', $selected) }}" style="margin-left:auto" data-confirm="Usunąć stronę „{{ $selected->title }}”? Trafi do kosza.">
                                    @csrf @method('DELETE') <input type="hidden" name="wybrana" value="{{ $selected->id }}">
                                    <button type="submit" class="inline-flex min-h-9 items-center gap-1.5 rounded px-2.5 py-1.5 text-xs font-bold text-red-800 hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                        <i class="fa-solid fa-trash" aria-hidden="true"></i> Usuń
                                    </button>
                                </form>
                            @endunless
                        </div>

                        {{-- Przeniesienie w drzewie: nowa strona nadrzędna i miejsce wśród jej podstron (kolejność wśród
                             obecnych sąsiadów zmieniają przyciski „Wyżej / Niżej” przy pozycji oraz przeciąganie w drzewie). --}}
                        <details class="mt-1 text-sm">
                        <summary class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 text-xs font-bold text-brand-dark hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"><i class="fa-solid fa-chevron-down text-[10px]" aria-hidden="true"></i> Przenieś w drzewie</summary>
                        <form method="POST" action="{{ route('admin.podstrony.przenies', $selected) }}" class="mt-1 rounded-md bg-gray-50 p-3" aria-label="Przenieś w drzewie">
                            @csrf @method('PATCH')
                            <div class="mt-2 flex flex-wrap items-end gap-2">
                                <div class="min-w-56 flex-1">
                                    <label for="move-parent" class="mb-1 block text-xs font-bold text-ink">Pod stronę</label>
                                    <select id="move-parent" name="parent_id" class="w-full rounded border-gray-500 py-1.5 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                        @unless ($mounted)<option value="" @selected(! $selected->parent_id)>— poziom główny —</option>@endunless
                                        @foreach ($moveOptions as $opt)
                                            <option value="{{ $opt['id'] }}" @selected($selected->parent_id === $opt['id']) @disabled($opt['disabled'])>{{ $opt['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="move-position" class="mb-1 block text-xs font-bold text-ink">Umieść</label>
                                    <select id="move-position" name="position" class="rounded border-gray-500 py-1.5 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                        <option value="end">na końcu podstron</option>
                                        <option value="start">na początku podstron</option>
                                    </select>
                                </div>
                                <button type="submit" class="{{ $btn }}"><i class="fa-solid fa-arrows-up-down-left-right" aria-hidden="true"></i> Przenieś</button>
                            </div>
                            <p class="mt-2 text-xs text-muted">Adres URL strony nie zmienia się. Strona nie może trafić do samej siebie ani do własnej podstrony.</p>
                        </form>
                        </details>
                    @endif
                </div>

                {{-- Podstrony --}}
                {{-- Treść strony (jak Page module w TYPO3): bloki z edytora blokowego w kolejności, z przesuwaniem, ukrywaniem
                     i szybką poprawką tekstu bez otwierania pełnego edytora (PageBlocksController). --}}
                @if (\App\Models\SiteSetting::current()->isModuleEnabled('block_editor'))
                    @php
                        $pageBlocks = is_array($selected->blocks) ? array_values($selected->blocks) : null;
                        $blocksVersion = \App\Http\Controllers\Admin\PageBlocksController::version($selected);
                        $blkBtn = 'inline-flex h-7 min-w-7 items-center justify-center gap-1 rounded px-1.5 text-xs font-bold text-muted hover:bg-gray-100 hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark disabled:cursor-not-allowed disabled:text-gray-300 disabled:hover:bg-transparent';
                        $fieldCls = 'w-full rounded border-gray-500 py-1.5 text-sm focus:border-brand-dark focus:ring-brand-dark';
                        // Bloki wspólne witryny (ContentBlock::SHARED): do wstawiania i do opisu wstawek [blok:ID] w liście.
                        $sharedBlocks = \App\Models\ContentBlock::forCurrentSite()->where('type', \App\Models\ContentBlock::SHARED)->orderBy('name')->get();
                    @endphp
                    <section class="rounded-md bg-white" id="tresc-strony" aria-labelledby="tresc-strony-h">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-3 py-1.5">
                            <h3 id="tresc-strony-h" class="text-sm font-bold text-ink">Treść strony
                                @if ($pageBlocks !== null)<span class="font-normal text-muted">({{ count($pageBlocks) }} {{ trans_choice('blok|bloki|bloków', count($pageBlocks)) }})</span>@endif</h3>
                            @if ($canEditSelected)
                                <div class="flex flex-wrap items-center gap-1">
                                    @if ($selected->is_published && ! $selectedDraft && \Illuminate\Support\Facades\Schema::hasTable('page_drafts'))
                                        <a href="{{ route('admin.podstrony.bloki.edit', [$selected, 'robocza' => 1]) }}" class="{{ $ghost }}" title="Zmiany przygotujesz po cichu i opublikujesz naraz (albo po akceptacji)"><i class="fa-solid fa-code-branch" aria-hidden="true"></i> Przygotuj zmiany w wersji roboczej</a>
                                    @endif
                                    <a href="{{ route('admin.podstrony.bloki.edit', $selected) }}" class="{{ $ghost }}"><i class="fa-solid fa-cubes" aria-hidden="true"></i> {{ $pageBlocks !== null ? 'Otwórz w edytorze blokowym' : 'Przełącz na edytor blokowy' }}</a>
                                </div>
                            @endif
                        </div>
                        @if ($pageBlocks === null)
                            @php $classicExcerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $selected->content), ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 280); @endphp
                            <p class="px-3 py-3 text-sm text-muted">
                                @if ($classicExcerpt !== '')
                                    <span class="mb-1 block text-xs font-semibold">Treść z edytora klasycznego:</span>
                                    <span class="text-ink">{{ $classicExcerpt }}</span>
                                @else
                                    Strona nie ma jeszcze treści.
                                @endif
                            </p>
                        @elseif ($pageBlocks === [])
                            <p class="px-3 py-6 text-center text-sm text-muted">Edytor blokowy jest pusty — dodaj pierwszy blok.</p>
                        @else
                            <ol class="divide-y divide-gray-100" role="list">
                                @foreach ($pageBlocks as $bi => $blk)
                                    @php
                                        $sum = \App\Support\BlockSummary::describe($blk);
                                        $isHidden = ! empty($blk['hidden']);
                                        // Harmonogram bloku (edytor → panel bloku → „Widoczność”): poza terminem odwiedzający go nie widzą.
                                        $schedLabel = $sum['schedule'];
                                        $offNow = in_array($sum['scheduleState'], ['scheduled', 'expired'], true);
                                        // Wstawka bloku wspólnego: opis jego treści, liczba stron i szybka poprawka całego bloku wspólnego.
                                        $sharedId = \App\Support\BlockSummary::sharedId($blk);
                                        $shared = $sharedId ? $sharedBlocks->firstWhere('id', $sharedId) : null;
                                        $sharedInner = $shared ? array_values((array) ($shared->data['blocks'] ?? [])) : [];
                                        $sharedEditable = $shared && count($sharedInner) === 1 && \App\Support\BlockSummary::quickEditable($sharedInner[0]);
                                        $editBlock = $shared ? ($sharedEditable ? $sharedInner[0] : null) : ($sum['editable'] ? $blk : null);
                                        if ($shared) {
                                            $innerSum = $sharedInner ? \App\Support\BlockSummary::describe($sharedInner[0]) : null;
                                            $sharedPages = $shared->usedOnPages()->count();
                                            $sum = ['label' => 'Blok wspólny', 'icon' => 'fa-link', 'editable' => $sharedEditable,
                                                'text' => '„'.$shared->name.'” — '.($innerSum ? $innerSum['label'].($innerSum['text'] !== '' ? ': '.$innerSum['text'] : '') : 'pusty').' · na stronach: '.$sharedPages];
                                        }
                                    @endphp
                                    <li class="px-3 py-1.5 {{ $isHidden || $offNow ? 'bg-gray-50' : '' }}">
                                        <div class="flex items-center gap-2">
                                            <span class="w-5 flex-none text-right text-[11px] font-bold text-muted" aria-hidden="true">{{ $bi + 1 }}</span>
                                            <i class="fa-solid {{ $sum['icon'] }} w-4 flex-none text-center text-xs text-gray-500" aria-hidden="true"></i>
                                            <span class="min-w-0 flex-1 truncate text-sm {{ $isHidden ? 'text-muted line-through' : 'text-ink' }}">
                                                <span class="sr-only">Blok {{ $bi + 1 }}: </span><span class="font-semibold">{{ $sum['label'] }}</span>@if ($sum['text'] !== '')<span class="text-muted"> — {{ $sum['text'] }}</span>@endif
                                                @if ($isHidden)<span class="sr-only"> (ukryty na stronie)</span>@endif
                                            </span>
                                            @if ($isHidden)<span class="flex-none text-[11px] font-bold text-muted" aria-hidden="true"><i class="fa-solid fa-eye-slash"></i> ukryty</span>@endif
                                            @if ($schedLabel)<span class="flex-none text-[11px] font-bold {{ $offNow ? 'text-muted' : 'text-ink' }}"><i class="fa-solid fa-clock" aria-hidden="true"></i> {{ $schedLabel }}</span>@endif
                                            @if ($canEditSelected)
                                                <div class="flex flex-none items-center" role="group" aria-label="Akcje bloku {{ $bi + 1 }}: {{ $sum['label'] }}">
                                                    @foreach ([['gora', 'fa-arrow-up', 'Wyżej', $bi === 0], ['dol', 'fa-arrow-down', 'Niżej', $bi === count($pageBlocks) - 1]] as [$dir, $dirIcon, $dirLabel, $dirOff])
                                                        <form method="POST" action="{{ route('admin.podstrony.blok.przesun', [$selected, $bi]) }}">
                                                            @csrf <input type="hidden" name="v" value="{{ $blocksVersion }}"><input type="hidden" name="kierunek" value="{{ $dir }}">
                                                            <button type="submit" class="{{ $blkBtn }}" @disabled($dirOff) title="{{ $dirLabel }}" aria-label="{{ $dirLabel }}: blok {{ $bi + 1 }} ({{ $sum['label'] }})"><i class="fa-solid {{ $dirIcon }}" aria-hidden="true"></i></button>
                                                        </form>
                                                    @endforeach
                                                    <form method="POST" action="{{ route('admin.podstrony.blok.widocznosc', [$selected, $bi]) }}">
                                                        @csrf <input type="hidden" name="v" value="{{ $blocksVersion }}">
                                                        <button type="submit" class="{{ $blkBtn }}" title="{{ $isHidden ? 'Pokaż na stronie' : 'Ukryj na stronie' }}" aria-label="{{ $isHidden ? 'Pokaż na stronie' : 'Ukryj na stronie' }}: blok {{ $bi + 1 }} ({{ $sum['label'] }})"><i class="fa-solid {{ $isHidden ? 'fa-eye' : 'fa-eye-slash' }}" aria-hidden="true"></i></button>
                                                    </form>
                                                    @if ($shared)
                                                        <form method="POST" action="{{ route('admin.podstrony.blok.odlacz', [$selected, $bi]) }}"
                                                            data-confirm="Odłączyć blok wspólny „{{ $shared->name }}” na tej stronie? Strona dostanie jego kopię, a późniejsze zmiany bloku wspólnego jej nie obejmą.">
                                                            @csrf <input type="hidden" name="v" value="{{ $blocksVersion }}">
                                                            <button type="submit" class="{{ $blkBtn }}" title="Odłącz — zrób kopię tylko dla tej strony" aria-label="Odłącz blok wspólny {{ $bi + 1 }} ({{ $shared->name }})"><i class="fa-solid fa-link-slash" aria-hidden="true"></i></button>
                                                        </form>
                                                        <a href="{{ route('admin.edytor-blokowy.edit', ['shared', $shared->id]) }}" class="{{ $blkBtn }}" title="Edytuj blok wspólny — zmiana na wszystkich stronach" aria-label="Edytuj blok wspólny {{ $bi + 1 }} ({{ $shared->name }}) w edytorze blokowym"><i class="fa-solid fa-cubes" aria-hidden="true"></i></a>
                                                        <a href="{{ route('admin.historia.index', ['shared_block', $shared->id]) }}" class="{{ $blkBtn }}" title="Historia zmian bloku wspólnego" aria-label="Historia zmian bloku wspólnego {{ $bi + 1 }} ({{ $shared->name }})"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></a>
                                                    @elseif (! $sharedId)
                                                        <form method="POST" action="{{ route('admin.podstrony.blok.udostepnij', [$selected, $bi]) }}"
                                                            data-confirm="Zrobić z tego bloku blok wspólny? Na stronie nic się nie zmieni, a blok wstawisz też na innych stronach — poprawka w jednym miejscu zmieni go wszędzie.">
                                                            @csrf <input type="hidden" name="v" value="{{ $blocksVersion }}">
                                                            <button type="submit" class="{{ $blkBtn }}" title="Udostępnij jako blok wspólny" aria-label="Udostępnij jako blok wspólny: blok {{ $bi + 1 }} ({{ $sum['label'] }})"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i></button>
                                                        </form>
                                                    @endif
                                                    @if ($sum['editable'])
                                                        <button type="button" class="{{ $blkBtn }}" aria-expanded="false" aria-controls="blk-edit-{{ $bi }}" title="Popraw tekst"
                                                            onclick="const p = document.getElementById('blk-edit-{{ $bi }}'); p.hidden = ! p.hidden; this.setAttribute('aria-expanded', String(! p.hidden)); if (! p.hidden) p.querySelector('textarea, input[type=text]').focus();">
                                                            <i class="fa-solid fa-pen" aria-hidden="true"></i><span class="sr-only">Popraw tekst: blok {{ $bi + 1 }} ({{ $sum['label'] }})</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                        @if ($canEditSelected && $sum['editable'] && $editBlock)
                                            @php $blk = $editBlock; @endphp
                                            <form id="blk-edit-{{ $bi }}" hidden method="POST" action="{{ $shared ? route('admin.podstrony.blok-wspolny.zapisz', [$selected, $shared->id]) : route('admin.podstrony.blok.zapisz', [$selected, $bi]) }}" class="mb-1 ml-11 mt-1.5 space-y-2 rounded-md bg-gray-50 p-3">
                                                @csrf @method('PUT') <input type="hidden" name="v" value="{{ $blocksVersion }}">
                                                @if ($shared)<p class="text-xs font-bold text-ink"><i class="fa-solid fa-link mr-1 text-muted" aria-hidden="true"></i>Zmiana obejmie wszystkie strony z tym blokiem wspólnym ({{ $sharedPages }}).</p>@endif
                                                @if ($blk['type'] === 'heading')
                                                    <div class="flex flex-wrap items-end gap-2">
                                                        <div class="min-w-48 flex-1"><label for="blk-t-{{ $bi }}" class="mb-1 block text-xs font-bold text-ink">Tekst nagłówka</label>
                                                            <input type="text" id="blk-t-{{ $bi }}" name="tekst" required maxlength="500" value="{{ \App\Support\BlockSummary::editText($blk) }}" class="{{ $fieldCls }}"></div>
                                                        <div><label for="blk-l-{{ $bi }}" class="mb-1 block text-xs font-bold text-ink">Poziom</label>
                                                            <select id="blk-l-{{ $bi }}" name="poziom" class="{{ $fieldCls }}">
                                                                @foreach ([2, 3, 4] as $lv)<option value="{{ $lv }}" @selected((int) ($blk['attrs']['level'] ?? 2) === $lv)>H{{ $lv }}</option>@endforeach
                                                            </select></div>
                                                    </div>
                                                @else
                                                    <label for="blk-t-{{ $bi }}" class="block text-xs font-bold text-ink">{{ $blk['type'] === 'list' ? 'Pozycje listy (każda w osobnym wierszu)' : 'Tekst akapitu' }}</label>
                                                    <textarea id="blk-t-{{ $bi }}" name="tekst" required rows="{{ min(10, max(3, substr_count(\App\Support\BlockSummary::editText($blk), "\n") + 2)) }}" class="{{ $fieldCls }}">{{ \App\Support\BlockSummary::editText($blk) }}</textarea>
                                                @endif
                                                <p class="text-xs text-muted">Zapis tworzy nową wersję w historii. Linki i pogrubienia dodasz w edytorze blokowym.</p>
                                                <button type="submit" class="{{ $btn }}"><i class="fa-solid fa-check" aria-hidden="true"></i> Zapisz blok</button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                        @if ($canEditSelected && $pageBlocks !== null && $sharedBlocks->isNotEmpty())
                            {{-- Wstaw blok wspólny (jak „Wstaw rekord” w TYPO3): ten sam blok na wielu stronach, poprawiany w jednym miejscu. --}}
                            <form method="POST" action="{{ route('admin.podstrony.blok-wspolny.wstaw', $selected) }}" class="flex flex-wrap items-end gap-2 border-t border-gray-100 px-3 py-2">
                                @csrf <input type="hidden" name="v" value="{{ $blocksVersion }}">
                                <div class="min-w-48 flex-1">
                                    <label for="blk-shared" class="mb-1 block text-xs font-bold text-ink">Wstaw blok wspólny</label>
                                    <select id="blk-shared" name="blok" required class="{{ $fieldCls }}">
                                        <option value="">— wybierz blok —</option>
                                        @foreach ($sharedBlocks as $sb)<option value="{{ $sb->id }}">{{ $sb->name }}</option>@endforeach
                                    </select>
                                </div>
                                <button type="submit" class="{{ $btn }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Wstaw na końcu</button>
                            </form>
                        @endif
                    </section>
                @endif

                {{-- Podstrony: jeden biały blok — nagłówek z liczbą i „Dodaj podstronę”, pod nim zwarta tabela. --}}
                <div class="rounded-md bg-white">
                    <div class="flex items-center justify-between gap-2 border-b border-gray-100 px-3 py-1.5">
                        <h3 class="text-sm font-bold text-ink">Podstrony <span class="font-normal text-muted">({{ $children->count() }})</span></h3>
                        <a href="{{ route('admin.podstrony.create', ['parent_id' => $selected->id]) }}" class="{{ $ghost }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj podstronę</a>
                    </div>
                    @if ($children->isEmpty())
                        <p class="px-3 py-6 text-center text-sm text-muted">Ta strona nie ma jeszcze podstron.</p>
                    @else
                        @include('admin.pages.partials.children-table', ['children' => $children, 'selected' => $selected, 'inheritedDisabled' => $inheritedDisabled])
                    @endif
                </div>
            @else
                {{-- Serwis bez stron --}}
                <h2 id="pane-heading" class="sr-only">Szczegóły strony</h2>
                <div class="rounded-lg border border-dashed border-gray-300 bg-white px-4 py-12 text-center text-sm text-muted">
                    Nie ma jeszcze żadnych stron. Dodaj pierwszą przyciskiem „Dodaj stronę”.
                </div>
            @endif
        </section>
    </div>

    {{-- ═════════ Modal: filtry i operacje zbiorcze ═════════
         Natywny <dialog> + showModal(): przeglądarka sama zamyka go klawiszem Escape, ogranicza fokus do
         okna, oznacza tło jako nieaktywne i oddaje fokus przyciskowi, który go otworzył (WCAG 2.1.2, 2.4.3, 4.1.2). --}}
    <style>
        /* Drzewo stron: podstrony z linią pionową spod strzałki rodzica i krótkim łącznikiem do każdego wiersza. */
        #page-tree .tree-sub { margin-left: .75rem; padding-left: .5rem; border-left: 1px solid #c4c9d2; }
        #page-tree .tree-sub > li { position: relative; }
        #page-tree .tree-sub > li::before { content: ''; position: absolute; left: -.5rem; top: .75rem; width: .375rem; border-top: 1px solid #c4c9d2; }
        /* Ikona typu z nakładką stanu w prawym dolnym rogu (jak w TYPO3): białe kółko pod znaczkiem, żeby był czytelny. */
        .tree-icon .tree-ov { position: absolute; right: -.375rem; bottom: -.25rem; font-size: .5625rem; line-height: 1; padding: 1px; border-radius: 9999px; background: #fff; }
        #page-tree .tree-link.is-selected .tree-ov { background: var(--m-tile, var(--color-brand-light, #e8f0ff)); }
        /* Strona wycięta do schowka: przerywana ramka i kursywa (bez przezroczystości treści). */
        #page-tree [data-tree-node].tree-cut > [data-tree-row] > a { outline: 1px dashed #4b5563; outline-offset: -1px; font-style: italic; }
        /* Wybrana strona: jasne tło marki z kreską z lewej (zamiast pełnego paska), tekst ink ≥ 4,5:1. */
        #page-tree .tree-link.is-selected { box-shadow: inset 3px 0 0 var(--m-accent, var(--color-brand-dark, #1752bf)); background: var(--m-tile, var(--color-brand-light, #e8f0ff)); }
        /* Metro wymusza 44 px pól — w nagłówku drzewa filtr zostaje niższy (cel ≥ 24 px). */
        .admin-metro #page-tree #tree-filter { min-height: 2.25rem; border-width: 1px; }
        /* Widok „Drzewo na całą stronę”: gałęzie najwyższego poziomu w kolumnach, bez dzielenia gałęzi między kolumny. */
        #page-tree.tree-full #tree-scroll > ul { columns: 22rem; column-gap: 1.5rem; }
        #page-tree.tree-full #tree-scroll > ul > li { break-inside: avoid; }
        /* Opcje widoku drzewa (panel „Opcje”). Wybrana strona zostaje zawsze widoczna. */
        #page-tree.opt-hide-drafts [data-tree-node][data-state="draft"]:not(:has(a[aria-current])),
        #page-tree.opt-hide-drafts [data-tree-node][data-state="disabled"]:not(:has(a[aria-current])),
        #page-tree.opt-menu-only #tree-scroll > ul > [data-tree-node][data-menu="0"]:not(:has(a[aria-current])),
        #page-tree.opt-hide-projects [data-tree-projects],
        #page-tree.opt-no-chips [data-tree-chip],
        #page-tree.opt-no-counts [data-tree-count] { display: none !important; }
        #page-tree .tree-sep { margin: .375rem .5rem; border-top: 1px solid #e5e7eb; }
        /* Menu kontekstowe drzewa: przycisk „⋯” widać po najechaniu na wiersz, a na ekranach dotykowych zawsze. */
        @media (hover: none) { #page-tree [data-tree-menu-btn] { opacity: 1; } }
        #page-tree [data-tree-row].tree-ctx-on [data-tree-menu-btn] { opacity: 1; }
        #tree-ctx:focus { outline: none; }
        #tree-ctx [role="menuitem"]:focus-visible { outline: 2px solid var(--color-brand-dark, #1752bf); outline-offset: -2px; }
        #tree-ctx [role="menuitem"][aria-disabled="true"] { color: #6b7280; cursor: default; }
        #tree-ctx [role="menuitem"][aria-disabled="true"]:hover { background: transparent; }
        #bulk-dialog::backdrop { background: rgba(17, 24, 39, .55); }
        #bulk-dialog { margin: auto; }
    </style>
    <dialog id="bulk-dialog" aria-labelledby="bulk-title" aria-describedby="bulk-desc"
        class="rounded-xl border border-gray-200 bg-white p-0 text-ink shadow-2xl"
        style="width: min(60rem, calc(100vw - 2rem)); max-height: calc(100vh - 2rem); overflow: hidden"
        x-data="{
            count: 0,
            action: 'publish',
            confirming: false,
            labels: { publish: 'Opublikuj', unpublish: 'Cofnij publikację (szkic)', disable: 'Wyłącz (wraz z podstronami)', enable: 'Włącz', feature: 'Wyróżnij', unfeature: 'Cofnij wyróżnienie', trash: 'Przenieś do kosza' },
            update() { this.count = this.$root.querySelectorAll('input[name=\'ids[]\']:checked').length; this.confirming = false; },
            setAll(on) {
                this.$root.querySelectorAll('[data-bulk-item]:not([hidden]) > label input[name=\'ids[]\']:not(:disabled)').forEach(c => { c.checked = on; });
                this.update();
            },
            filterList(q) {
                q = q.trim().toLowerCase();
                this.$root.querySelectorAll('[data-bulk-item]').forEach(li => {
                    const self = li.dataset.title.includes(q);
                    const sub = [...li.querySelectorAll('[data-bulk-item]')].some(d => d.dataset.title.includes(q));
                    li.hidden = q !== '' && ! (self || sub);
                });
            },
            ask() { if (this.count > 0) { this.confirming = true; this.$nextTick(() => this.$refs.confirmBtn.focus()); } },
         }"
        @click="if ($event.target === $el) $el.close()">
        <div style="display: flex; flex-direction: column; max-height: calc(100vh - 2rem)">
            <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-6 py-4">
                <div>
                    <h2 id="bulk-title" class="text-lg font-bold">Filtry i operacje zbiorcze</h2>
                    <p id="bulk-desc" class="mt-0.5 text-sm text-muted">Przefiltruj strony w widoku listy albo zmień status wielu stron naraz. Klawisz Escape zamyka okno.</p>
                </div>
                <button type="button" onclick="this.closest('dialog').close()"
                    class="inline-flex min-h-9 flex-none items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-bold hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark bg-white hover:bg-brand-light text-ink">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i> Zamknij
                </button>
            </div>

            <div class="overflow-y-auto px-6 py-5" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(19rem, 100%), 1fr)); gap: 2rem; align-items: start; overflow-x: hidden">

                {{-- Filtry: przechodzą do zakładki „Strony lista” z gotowymi parametrami --}}
                <form method="GET" action="{{ route('admin.podstrony.index') }}" class="space-y-4" style="min-width: 0">
                    <input type="hidden" name="widok" value="lista">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-muted">Filtry</h3>
                    <div>
                        <label for="bulk-q" class="mb-1 block text-sm font-bold">Szukaj w tytule lub adresie</label>
                        <input type="search" id="bulk-q" name="q" autocomplete="off" autofocus
                            class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                    </div>
                    <div>
                        <label for="bulk-status" class="mb-1 block text-sm font-bold">Status</label>
                        <select id="bulk-status" name="status" class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                            <option value="">Wszystkie</option>
                            <option value="published">Opublikowane</option>
                            <option value="draft">Szkice</option>
                            <option value="trashed">Kosz</option>
                        </select>
                    </div>
                    <div>
                        <label for="bulk-sort" class="mb-1 block text-sm font-bold">Sortowanie</label>
                        <select id="bulk-sort" name="sort" class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                            <option value="default">Domyślne (kolejność)</option>
                            <option value="title_asc">Tytuł A–Z</option>
                            <option value="title_desc">Tytuł Z–A</option>
                        </select>
                    </div>
                    <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Pokaż wyniki w liście
                    </button>
                </form>

                {{-- Operacje zbiorcze: własna lista stron z polami wyboru --}}
                <form method="POST" action="{{ route('admin.podstrony.bulk') }}" class="space-y-4" style="min-width: 0" @submit="if (! confirming) { $event.preventDefault(); ask(); }">
                    @csrf
                    <h3 class="text-sm font-bold uppercase tracking-wide text-muted">Operacje zbiorcze</h3>
                    <fieldset class="space-y-2">
                        <legend class="mb-1 text-sm font-bold">Wybierz strony</legend>
                        <label for="bulk-list-filter" class="sr-only">Filtruj listę stron po tytule</label>
                        <input type="search" id="bulk-list-filter" placeholder="Filtruj listę stron…" autocomplete="off" @input="filterList($event.target.value)"
                            class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <button type="button" @click="setAll(true)" class="rounded-md px-2.5 py-1 font-bold hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark bg-white hover:bg-brand-light text-ink">Zaznacz widoczne</button>
                            <button type="button" @click="setAll(false)" class="rounded-md px-2.5 py-1 font-bold hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark bg-white hover:bg-brand-light text-ink">Odznacz</button>
                            <span class="ml-auto font-bold" role="status" aria-live="polite">Zaznaczono: <span x-text="count">0</span></span>
                        </div>
                        <div class="overflow-y-auto p-1 rounded-md bg-white" style="max-height: 18rem" tabindex="0" aria-label="Lista stron do zaznaczenia">
                            @include('admin.pages.partials.bulk-node', ['nodes' => $byParent->get(0, collect()), 'depth' => 0])
                        </div>
                    </fieldset>

                    <div>
                        <label for="bulk-action" class="mb-1 block text-sm font-bold">Operacja</label>
                        <select id="bulk-action" name="action" x-model="action" @change="confirming = false"
                            class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                            <option value="publish">Opublikuj</option>
                            <option value="unpublish">Cofnij publikację (szkic)</option>
                            <option value="disable">Wyłącz (wraz z podstronami)</option>
                            <option value="enable">Włącz (przywróć dostępność)</option>
                            <option value="feature">Wyróżnij</option>
                            <option value="unfeature">Cofnij wyróżnienie</option>
                            <option value="trash">Przenieś do kosza</option>
                        </select>
                    </div>

                    <div x-show="! confirming">
                        <button type="submit" :disabled="count === 0" :aria-disabled="(count === 0).toString()"
                            class="inline-flex min-h-10 items-center gap-2 rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                            <i class="fa-solid fa-play" aria-hidden="true"></i> Wykonaj
                        </button>
                        <p class="mt-1 text-xs text-muted" x-show="count === 0">Zaznacz co najmniej jedną stronę.</p>
                    </div>

                    {{-- Potwierdzenie w oknie (bez drugiego modala nad natywnym dialogiem) --}}
                    <div x-show="confirming" x-cloak role="alertdialog" aria-labelledby="bulk-confirm-text" class="rounded-md bg-amber-50 p-4">
                        <p id="bulk-confirm-text" class="text-sm font-bold text-amber-900">
                            Wykonać operację „<span x-text="labels[action]"></span>” na <span x-text="count"></span> zaznaczonych stronach?
                        </p>
                        <p class="mt-1 text-xs text-amber-900" x-show="action === 'disable'">Wyłączenie obejmuje też wszystkie podstrony zaznaczonych stron.</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="submit" x-ref="confirmBtn"
                                class="inline-flex min-h-10 items-center gap-2 rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                                Tak, wykonaj
                            </button>
                            <button type="button" @click="confirming = false"
                                class="inline-flex min-h-10 items-center rounded-md px-4 py-2 text-sm font-bold hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark bg-white hover:bg-brand-light text-ink">
                                Anuluj
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </dialog>

    <script>
        // Otwarcie modala z blokadą przewijania tła; zamknięcie (przycisk, Escape, kliknięcie tła) ją zdejmuje.
        function openBulkDialog() {
            const dialog = document.getElementById('bulk-dialog');
            if (! dialog || dialog.open) return;
            document.documentElement.style.overflow = 'hidden';
            dialog.showModal();
        }
        document.getElementById('bulk-dialog')?.addEventListener('close', function () {
            document.documentElement.style.overflow = '';
        });
    </script>
    </div>

    {{-- ═════════ Menu kontekstowe drzewa ═════════
         Jedno menu dla wszystkich wierszy: prawy przycisk myszy, przycisk „⋯” albo Shift+F10 / klawisz Menu na linku strony.
         WAI-ARIA menu: strzałki, Home/End i pierwsza litera przenoszą fokus, Escape i Tab zamykają i oddają fokus wierszowi. --}}
    <div id="tree-ctx" role="menu" aria-label="Akcje strony" hidden tabindex="-1"
        class="rounded-lg border border-gray-200 bg-white py-1.5 shadow-xl"
        style="position:fixed;z-index:60;min-width:15rem;max-width:calc(100vw - 1rem)">
        <p data-ctx-title class="truncate px-3 pb-1.5 pt-0.5 text-xs font-bold text-muted" aria-hidden="true"></p>
        <button type="button" role="menuitem" tabindex="-1" data-act="edit" data-needs-edit class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-pen w-4 text-center text-gray-500" aria-hidden="true"></i> Edytuj</button>
        <button type="button" role="menuitem" tabindex="-1" data-act="view" class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-eye w-4 text-center text-gray-500" aria-hidden="true"></i> <span data-ctx-view>Zobacz na stronie</span><span class="sr-only"> (nowa karta)</span></button>
        <button type="button" role="menuitem" tabindex="-1" data-act="add" class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-plus w-4 text-center text-gray-500" aria-hidden="true"></i> Dodaj podstronę</button>
        <button type="button" role="menuitem" tabindex="-1" data-act="clone" data-needs-edit class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-clone w-4 text-center text-gray-500" aria-hidden="true"></i> Duplikuj</button>
        <button type="button" role="menuitem" tabindex="-1" data-act="publish" data-needs-edit class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-eye-slash w-4 text-center text-gray-500" aria-hidden="true" data-ctx-publish-icon></i> <span data-ctx-publish>Cofnij publikację</span></button>
        <button type="button" role="menuitem" tabindex="-1" data-act="branch" class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-code-branch w-4 text-center text-gray-500" aria-hidden="true"></i> Pokaż tylko tę gałąź</button>
        <div role="separator" class="my-1 border-t border-gray-100"></div>
        <button type="button" role="menuitem" tabindex="-1" data-act="cut" data-needs-edit class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-scissors w-4 text-center text-gray-500" aria-hidden="true"></i> Wytnij <kbd class="ml-auto text-[10px] text-muted">Ctrl+X</kbd></button>
        <button type="button" role="menuitem" tabindex="-1" data-act="copy-page" data-needs-edit class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-copy w-4 text-center text-gray-500" aria-hidden="true"></i> Kopiuj stronę <kbd class="ml-auto text-[10px] text-muted">Ctrl+C</kbd></button>
        <button type="button" role="menuitem" tabindex="-1" data-act="copy-tree" data-needs-edit data-needs-kids class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-folder-tree w-4 text-center text-gray-500" aria-hidden="true"></i> Kopiuj z podstronami</button>
        <button type="button" role="menuitem" tabindex="-1" data-act="paste-after" data-paste hidden class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-paste w-4 text-center text-gray-500" aria-hidden="true"></i> <span data-paste-after>Wklej za tą stroną</span></button>
        <button type="button" role="menuitem" tabindex="-1" data-act="paste-into" data-paste hidden class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-turn-down w-4 text-center text-gray-500" aria-hidden="true"></i> <span data-paste-into>Wklej jako podstronę</span></button>
        <div role="separator" class="my-1 border-t border-gray-100"></div>
        <button type="button" role="menuitem" tabindex="-1" data-act="up" data-needs-edit class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-arrow-up w-4 text-center text-gray-500" aria-hidden="true"></i> Przenieś wyżej</button>
        <button type="button" role="menuitem" tabindex="-1" data-act="down" data-needs-edit class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-arrow-down w-4 text-center text-gray-500" aria-hidden="true"></i> Przenieś niżej</button>
        <button type="button" role="menuitem" tabindex="-1" data-act="move" data-needs-edit class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-arrows-up-down-left-right w-4 text-center text-gray-500" aria-hidden="true"></i> Przenieś do…</button>
        <div role="separator" class="my-1 border-t border-gray-100"></div>
        <button type="button" role="menuitem" tabindex="-1" data-act="copy-url" class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-link w-4 text-center text-gray-500" aria-hidden="true"></i> Kopiuj adres strony</button>
        <button type="button" role="menuitem" tabindex="-1" data-act="copy-id" class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-ink hover:bg-gray-100 focus-visible:outline-none"><i class="fa-solid fa-hashtag w-4 text-center text-gray-500" aria-hidden="true"></i> Kopiuj ID</button>
        <div role="separator" data-ctx-del-sep class="my-1 border-t border-gray-100"></div>
        <button type="button" role="menuitem" tabindex="-1" data-act="delete" data-needs-edit class="flex w-full items-center gap-2.5 rounded px-3 py-1.5 text-left text-sm text-red-800 hover:bg-red-50 focus-visible:outline-none"><i class="fa-solid fa-trash w-4 text-center" aria-hidden="true"></i> Usuń</button>
    </div>

    <script>
        // Przeciąganie stron w drzewie. Upuszczenie na górną/dolną czwartą część wiersza
        // ustawia stronę przed/za nią (to samo rodzeństwo), na środek — jako ostatnią podstronę.
        // Serwer (PageController::reorder) jest źródłem prawdy: po sukcesie przeładowujemy widok.
        (function () {
            const tree = document.querySelector('nav[aria-label="Drzewo stron"]');
            if (! tree) return;

            const url = @js(route('admin.podstrony.uloz'));
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const status = document.getElementById('tree-dnd-status');
            const rootDrop = tree.querySelector('[data-tree-root-drop]');
            const selectedId = @js($selected?->id);
            let dragLi = null, hoverTimer = null;

            const rowOf = el => el.closest('[data-tree-row]');
            const liOf = el => el.closest('[data-tree-node]');
            const idOf = li => parseInt(li.dataset.pageId, 10);
            const parentIdOf = li => { const p = li.parentElement.closest('[data-tree-node]'); return p ? idOf(p) : 0; };
            const siblingsOf = (li, exceptId) => [...li.parentElement.children].filter(n => n.matches('[data-tree-node]') && idOf(n) !== exceptId);
            // Na najwyższym poziomie kolejność liczy się w obrębie działania (grupy „Podstrony działań”): przed/za stroną
            // z innego działania (albo bez działania) upuścić się nie da — „do środka” zawsze można.
            const crossGroup = (li, zone) => zone !== 'inside' && parentIdOf(li) === 0 && dragLi.dataset.project !== li.dataset.project;
            const clearMarks = () => tree.querySelectorAll('[data-drop]').forEach(r => {
                r.removeAttribute('data-drop');
                r.classList.remove('bg-brand-light', 'ring-2', 'ring-brand-dark', 'border-t-2', 'border-b-2', 'border-brand-dark');
            });
            const announce = msg => { status.textContent = ''; setTimeout(() => status.textContent = msg, 30); };

            async function send(id, parentId, position) {
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ id, parent_id: parentId || null, position }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (! res.ok || ! json.ok) {
                        announce(json.message || 'Nie udało się przenieść strony.');
                        alert(json.message || 'Nie udało się przenieść strony.');
                        return;
                    }
                    const target = new URL(location.href);
                    target.searchParams.set('wybrana', selectedId || id);
                    location.href = target.toString();
                } catch (e) {
                    announce('Brak połączenia z serwerem.');
                    alert('Brak połączenia z serwerem. Spróbuj ponownie.');
                }
            }

            // W układzie A–Z kolejność na ekranie nie jest zapisaną kolejnością — przeciąganie tylko zmienia rodzica.
            const azMode = () => tree.dataset.sort === 'az';

            function zoneOf(row, e) {
                if (azMode()) return 'inside';
                const r = row.getBoundingClientRect();
                const y = (e.clientY - r.top) / r.height;
                return y < 0.25 ? 'before' : (y > 0.75 ? 'after' : 'inside');
            }

            tree.addEventListener('dragstart', e => {
                const row = e.target.closest ? rowOf(e.target) : null;
                if (! row || ! row.dataset.draggable) { e.preventDefault(); return; }
                dragLi = liOf(row);
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', String(idOf(dragLi)));
                dragLi.classList.add('opacity-50');
                if (! rootDrop.hasAttribute('data-disabled')) rootDrop.classList.remove('hidden');
            });

            tree.addEventListener('dragend', () => {
                if (dragLi) dragLi.classList.remove('opacity-50');
                dragLi = null; clearTimeout(hoverTimer);
                clearMarks(); rootDrop.classList.add('hidden');
            });

            tree.addEventListener('dragover', e => {
                if (! dragLi) return;
                if (e.target.closest('[data-tree-root-drop]')) { e.preventDefault(); clearMarks(); rootDrop.classList.add('bg-brand-light'); return; }
                const row = rowOf(e.target);
                if (! row) return;
                const li = liOf(row);
                if (dragLi.contains(li)) { clearMarks(); return; }          // nie na siebie ani własnego potomka
                const zone = zoneOf(row, e);
                if (crossGroup(li, zone)) { clearMarks(); return; }
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                clearMarks();
                row.dataset.drop = zone;
                if (zone === 'inside') row.classList.add('bg-brand-light', 'ring-2', 'ring-brand-dark');
                else row.classList.add(zone === 'before' ? 'border-t-2' : 'border-b-2', 'border-brand-dark');

                // Zwinięta gałąź rozwija się po chwili zawisu nad jej środkiem.
                clearTimeout(hoverTimer);
                if (zone === 'inside' && li.hasAttribute('x-data') && ! Alpine.$data(li).open) {
                    hoverTimer = setTimeout(() => { Alpine.$data(li).open = true; }, 700);
                }
            });

            tree.addEventListener('dragleave', e => { if (! tree.contains(e.relatedTarget)) clearMarks(); });

            tree.addEventListener('drop', e => {
                if (! dragLi) return;
                e.preventDefault();
                const id = idOf(dragLi);
                if (e.target.closest('[data-tree-root-drop]')) {
                    const roots = siblingsOf(tree.querySelector('[data-tree-node]'), id);
                    clearMarks(); send(id, 0, roots.length); return;
                }
                const row = rowOf(e.target);
                if (! row) return;
                const li = liOf(row);
                if (dragLi.contains(li)) return;
                const zone = zoneOf(row, e);
                clearMarks();
                if (crossGroup(li, zone)) return;
                if (zone === 'inside') {
                    send(id, idOf(li), 100000);                              // na koniec podstron
                } else {
                    const sibs = siblingsOf(li, id);
                    const idx = sibs.indexOf(li) + (zone === 'after' ? 1 : 0);
                    send(id, parentIdOf(li), idx);
                }
            });

            // ── Menu kontekstowe ────────────────────────────────────────────────
            const ctx = document.getElementById('tree-ctx');
            const ctxItems = () => [...ctx.querySelectorAll('[role=menuitem]')].filter(b => ! b.hidden);
            const routes = {
                edit: @js(route('admin.podstrony.edit', '__ID__')),
                add: @js(route('admin.podstrony.create', ['parent_id' => '__ID__'])),
                clone: @js(route('admin.podstrony.clone', '__ID__')),
                publish: @js(route('admin.podstrony.widocznosc', '__ID__')),
                destroy: @js(route('admin.podstrony.destroy', '__ID__')),
                select: @js(route('admin.podstrony.index', ['wybrana' => '__ID__'])),
                branch: @js(route('admin.podstrony.index', ['galaz' => '__ID__', 'wybrana' => '__ID__'])),
                pasteCopy: @js(route('admin.podstrony.wklej-kopie', '__ID__')),
            };
            const urlFor = (name, id) => routes[name].replace('__ID__', id);
            let ctxLi = null;

            // Pozycja wśród rodzeństwa w zapisanej kolejności (niezależnie od układu A–Z na ekranie).
            const savedSiblings = li => siblingsOf(li, 0).sort((a, b) => a.dataset.pos - b.dataset.pos);

            // ── Schowek stron (Wytnij / Kopiuj / Wklej) ─────────────────────────
            // Zapamiętany w przeglądarce dla witryny: { mode: 'cut' | 'copy', id, label }. Wycięta strona po wklejeniu
            // znika ze schowka (przenosi ją ta sama trasa co przeciąganie), skopiowana zostaje — można wkleić kilka kopii.
            const nodeById = id => tree.querySelector('[data-tree-node][data-page-id="' + id + '"]');
            const clipBox = document.getElementById('tree-clip');
            const clip = {
                key: 'pageTreeClip:' + @js(\App\Models\SiteSetting::current()->id),
                get() { try { return JSON.parse(localStorage.getItem(this.key) || 'null'); } catch (e) { return null; } },
                put(mode, li, withChildren = false) {
                    try { localStorage.setItem(this.key, JSON.stringify({ mode, id: idOf(li), label: li.dataset.label, tree: withChildren })); } catch (e) {}
                    this.render();
                    announce((mode === 'cut' ? 'Wycięto' : 'Skopiowano') + ' stronę „' + li.dataset.label + '”' + (withChildren ? ' z podstronami' : '') + '. Wklej ją z menu innej strony albo skrótem Ctrl+V.');
                },
                clear() { try { localStorage.removeItem(this.key); } catch (e) {} this.render(); },
                render() {
                    const c = this.get();
                    tree.querySelectorAll('.tree-cut').forEach(n => n.classList.remove('tree-cut'));
                    clipBox.hidden = ! c;
                    if (! c) return;
                    clipBox.querySelector('[data-clip-text]').textContent = 'W schowku: „' + c.label + '” (' + (c.mode === 'cut' ? 'wycięta' : (c.tree ? 'kopia z podstronami' : 'kopia')) + ')';
                    if (c.mode === 'cut') nodeById(c.id)?.classList.add('tree-cut');
                },
            };
            clipBox.querySelector('[data-clip-clear]').addEventListener('click', () => { clip.clear(); announce('Wyczyszczono schowek.'); });
            clip.render();

            function paste(target, into) {
                const c = clip.get();
                if (! c) { announce('Schowek jest pusty.'); return; }
                const cutLi = c.mode === 'cut' ? nodeById(c.id) : null;
                if (String(c.id) === target.dataset.pageId || (cutLi && cutLi.contains(target))) { announce('Nie można wkleić strony w nią samą ani w jej podstronę.'); return; }
                let parentId, position;
                if (into) { parentId = idOf(target); position = 100000; }
                else {
                    parentId = parentIdOf(target);
                    const sibs = savedSiblings(target).filter(n => String(idOf(n)) !== String(c.id));
                    position = sibs.indexOf(target) + 1;
                }
                if (c.mode === 'cut') { clip.clear(); send(c.id, parentId, position); return; }
                const f = document.createElement('form');
                f.method = 'POST'; f.action = urlFor('pasteCopy', c.id); f.hidden = true;
                f.innerHTML = '<input type="hidden" name="_token"><input type="hidden" name="parent_id"><input type="hidden" name="position"><input type="hidden" name="z_podstronami">';
                f.elements._token.value = csrf;
                f.elements.z_podstronami.value = c.tree ? '1' : '0';
                f.elements.parent_id.value = parentId || '';
                f.elements.position.value = position;
                document.body.appendChild(f);
                f.submit();
            }

            function openCtx(li, x, y, focusFirst) {
                ctxLi = li;
                const d = li.dataset, canEdit = d.canEdit === '1', sibs = savedSiblings(li), idx = sibs.indexOf(li);
                ctx.querySelector('[data-ctx-title]').textContent = d.label;
                ctx.setAttribute('aria-label', 'Akcje strony: ' + d.label);
                ctx.querySelector('[data-ctx-view]').textContent = d.viewUrl === d.publicUrl ? 'Zobacz na stronie' : 'Podgląd roboczy';
                ctx.querySelector('[data-ctx-publish]').textContent = d.published === '1' ? 'Cofnij publikację' : 'Opublikuj';
                ctx.querySelector('[data-ctx-publish-icon]').className = 'fa-solid w-4 text-center text-gray-500 ' + (d.published === '1' ? 'fa-eye-slash' : 'fa-eye');
                ctx.querySelectorAll('[data-needs-edit]').forEach(b => { b.hidden = ! canEdit; });
                ctx.querySelectorAll('[data-needs-kids]').forEach(b => { b.hidden = b.hidden || d.folder !== '1'; });
                const del = ctx.querySelector('[data-act=delete]');
                del.hidden = ! canEdit || d.system === '1';
                ctx.querySelector('[data-ctx-del-sep]').hidden = del.hidden;
                ctx.querySelector('[data-act=up]').setAttribute('aria-disabled', String(idx <= 0));
                // Wklejanie: tylko gdy coś jest w schowku; wyciętej strony nie da się wkleić w nią samą ani w jej podstronę.
                const c = clip.get(), cutLi = c && c.mode === 'cut' ? nodeById(c.id) : null;
                const pasteOff = ! c || String(c.id) === d.pageId || (cutLi && cutLi.contains(li));
                ctx.querySelectorAll('[data-paste]').forEach(b => { b.hidden = pasteOff; });
                if (! pasteOff) {
                    ctx.querySelector('[data-paste-after]').textContent = (c.mode === 'cut' ? 'Wklej „' : (c.tree ? 'Wklej kopię gałęzi „' : 'Wklej kopię „')) + c.label + '” za tą stroną';
                    ctx.querySelector('[data-paste-into]').textContent = (c.mode === 'cut' ? 'Wklej „' : (c.tree ? 'Wklej kopię gałęzi „' : 'Wklej kopię „')) + c.label + '” jako podstronę';
                }
                ctx.querySelector('[data-act=down]').setAttribute('aria-disabled', String(idx >= sibs.length - 1));

                tree.querySelectorAll('.tree-ctx-on').forEach(r => r.classList.remove('tree-ctx-on'));
                li.querySelector('[data-tree-row]').classList.add('tree-ctx-on');
                ctx.hidden = false;
                const w = ctx.offsetWidth, h = ctx.offsetHeight;
                ctx.style.left = Math.max(8, Math.min(x, window.innerWidth - w - 8)) + 'px';
                ctx.style.top = Math.max(8, Math.min(y, window.innerHeight - h - 8)) + 'px';
                const items = ctxItems();
                (focusFirst ? items[0] : ctx).focus({ preventScroll: true });
            }

            function closeCtx(returnFocus) {
                if (ctx.hidden) return;
                ctx.hidden = true;
                tree.querySelectorAll('.tree-ctx-on').forEach(r => r.classList.remove('tree-ctx-on'));
                if (returnFocus && ctxLi) ctxLi.querySelector('[data-tree-row] > a')?.focus();
            }

            // Formularz POST/PATCH/DELETE z tokenem; data-confirm obsługuje wspólne okno potwierdzenia (app.js).
            function submitForm(action, method, confirmText) {
                const f = document.createElement('form');
                f.method = 'POST'; f.action = action; f.hidden = true;
                f.innerHTML = '<input type="hidden" name="_token"><input type="hidden" name="_method"><input type="hidden" name="wybrana">';
                f.elements._token.value = csrf;
                f.elements._method.value = method;
                f.elements.wybrana.value = selectedId || ctxLi.dataset.pageId;
                if (confirmText) f.dataset.confirm = confirmText;
                document.body.appendChild(f);
                f.requestSubmit();
            }

            async function copy(text, what) {
                try { await navigator.clipboard.writeText(text); announce('Skopiowano ' + what + '.'); }
                catch (e) { window.prompt('Skopiuj ' + what + ':', text); }
            }

            function run(act) {
                const li = ctxLi, d = li.dataset, id = d.pageId;
                const btn = ctx.querySelector('[data-act="' + act + '"]');
                if (btn?.getAttribute('aria-disabled') === 'true') return;
                closeCtx(! ['edit', 'add', 'move', 'view'].includes(act));
                if (act === 'edit') location.href = urlFor('edit', id);
                else if (act === 'view') window.open(d.viewUrl, '_blank', 'noopener');
                else if (act === 'add') location.href = urlFor('add', id);
                else if (act === 'clone') submitForm(urlFor('clone', id), 'POST', 'Zduplikować stronę „' + d.label + '”? Kopia zostanie zapisana jako szkic.');
                else if (act === 'publish') submitForm(urlFor('publish', id), 'PATCH');
                else if (act === 'delete') submitForm(urlFor('destroy', id), 'DELETE', 'Usunąć stronę „' + d.label + '”? Trafi do kosza.');
                else if (act === 'up' || act === 'down') {
                    const sibs = savedSiblings(li), idx = sibs.indexOf(li);
                    send(idOf(li), parentIdOf(li), act === 'up' ? idx - 1 : idx + 1);
                }
                // „Przenieś do…”: panel szczegółów strony ma listę stron nadrzędnych (z wyłączoną nią samą i jej podstronami).
                else if (act === 'move') location.href = urlFor('select', id) + '#move-parent';
                else if (act === 'branch') location.href = urlFor('branch', id);
                else if (act === 'cut' || act === 'copy-page') clip.put(act === 'cut' ? 'cut' : 'copy', li);
                else if (act === 'copy-tree') clip.put('copy', li, true);
                else if (act === 'paste-after') paste(li, false);
                else if (act === 'paste-into') paste(li, true);
                else if (act === 'copy-url') copy(d.publicUrl, 'adres strony');
                else if (act === 'copy-id') copy(id, 'ID strony');
            }

            tree.addEventListener('contextmenu', e => {
                const row = e.target.closest ? rowOf(e.target) : null;
                if (! row) return;
                e.preventDefault();
                openCtx(liOf(row), e.clientX, e.clientY, false);
            });
            tree.addEventListener('click', e => {
                const btn = e.target.closest('[data-tree-menu-btn]');
                if (! btn) return;
                e.preventDefault();
                const r = btn.getBoundingClientRect();
                openCtx(liOf(btn), r.left, r.bottom + 4, false);
            });
            tree.addEventListener('keydown', e => {
                if (! (e.key === 'ContextMenu' || (e.shiftKey && e.key === 'F10'))) return;
                const row = e.target.closest ? rowOf(e.target) : null;
                if (! row) return;
                e.preventDefault();
                const r = row.getBoundingClientRect();
                openCtx(liOf(row), r.left + 32, r.bottom + 2, true);
            });

            ctx.addEventListener('click', e => { const b = e.target.closest('[role=menuitem]'); if (b) run(b.dataset.act); });
            ctx.addEventListener('keydown', e => {
                const items = ctxItems(), i = items.indexOf(document.activeElement);
                if (e.key === 'Escape') { e.preventDefault(); closeCtx(true); }
                else if (e.key === 'Tab') { e.preventDefault(); closeCtx(true); }
                else if (e.key === 'ArrowDown') { e.preventDefault(); items[(i + 1) % items.length].focus(); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); items[(i - 1 + items.length) % items.length].focus(); }
                else if (e.key === 'Home') { e.preventDefault(); items[0].focus(); }
                else if (e.key === 'End') { e.preventDefault(); items[items.length - 1].focus(); }
                else if (e.key.length === 1 && /\S/.test(e.key)) {
                    const k = e.key.toLowerCase();
                    const next = [...items.slice(i + 1), ...items.slice(0, i + 1)].find(b => b.textContent.trim().toLowerCase().startsWith(k));
                    if (next) { e.preventDefault(); next.focus(); }
                }
            });
            document.addEventListener('pointerdown', e => { if (! ctx.hidden && ! ctx.contains(e.target) && ! e.target.closest('[data-tree-menu-btn]')) closeCtx(false); });
            window.addEventListener('scroll', () => closeCtx(false), true);
            window.addEventListener('resize', () => closeCtx(false));

            // Po „Przenieś do…” fokus od razu na liście stron nadrzędnych.
            if (location.hash === '#move-parent') document.getElementById('move-parent')?.focus();

            // Klawiatura w drzewie (jak drzewo stron TYPO3): strzałki bez modyfikatorów przenoszą fokus między widocznymi
            // stronami i grupami działań, w prawo/lewo rozwijają i zwijają gałąź; Ctrl+X / C / V — schowek.
            const focusables = () => [...tree.querySelectorAll('#tree-scroll [data-tree-row] > a, #tree-scroll [data-tree-group] > button')]
                .filter(el => el.offsetParent !== null && ! el.closest('[hidden]'));
            tree.addEventListener('keydown', e => {
                const el = e.target;
                if (! el.matches || ! el.matches('[data-tree-row] > a, [data-tree-group] > button')) return;
                const li = el.closest('[data-tree-node]');
                const groupLi = el.matches('[data-tree-group] > button') ? el.parentElement : null;
                const holder = groupLi || li;

                if ((e.ctrlKey || e.metaKey) && ! e.altKey && li && ! groupLi) {
                    const k = e.key.toLowerCase();
                    const canEdit = li.dataset.canEdit === '1';
                    if (k === 'x' && canEdit) { e.preventDefault(); clip.put('cut', li); return; }
                    if (k === 'c' && canEdit && ! window.getSelection().toString()) { e.preventDefault(); clip.put('copy', li); return; }
                    if (k === 'v' && clip.get()) { e.preventDefault(); paste(li, e.shiftKey); return; }
                }
                if (e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
                if (! ['ArrowDown', 'ArrowUp', 'ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(e.key)) return;
                e.preventDefault();
                const list = focusables(), i = list.indexOf(el);
                const state = holder && holder.hasAttribute('x-data') ? Alpine.$data(holder) : null;
                if (e.key === 'ArrowDown') list[i + 1]?.focus();
                else if (e.key === 'ArrowUp') list[i - 1]?.focus();
                else if (e.key === 'Home') list[0]?.focus();
                else if (e.key === 'End') list[list.length - 1]?.focus();
                else if (e.key === 'ArrowRight') {
                    if (state && ! state.open) state.open = true;
                    else if (state) Alpine.nextTick(() => focusables()[focusables().indexOf(el) + 1]?.focus());
                } else if (e.key === 'ArrowLeft') {
                    if (state && state.open) state.open = false;
                    else {
                        const up = holder.parentElement.closest('[data-tree-node], [data-tree-group]');
                        up?.querySelector(':scope > [data-tree-row] > a, :scope > button')?.focus();
                    }
                }
            });

            // Klawiatura: Alt+Shift+strzałki na linku strony w drzewie.
            tree.addEventListener('keydown', e => {
                if (! (e.altKey && e.shiftKey) || ! ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.key)) return;
                const row = e.target.closest ? rowOf(e.target) : null;
                if (! row || ! row.dataset.draggable) return;
                e.preventDefault();
                const li = liOf(row), id = idOf(li), parentId = parentIdOf(li);
                const sibs = siblingsOf(li, 0), idx = sibs.indexOf(li);
                if (azMode() && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) { announce('Kolejność zmienisz w układzie „Kolejność” (przełącznik nad drzewem).'); return; }
                if (e.key === 'ArrowUp' && idx > 0) send(id, parentId, idx - 1);
                else if (e.key === 'ArrowDown' && idx < sibs.length - 1) send(id, parentId, idx + 1);
                else if (e.key === 'ArrowRight' && idx > 0) send(id, idOf(sibs[idx - 1]), 100000);   // w głąb poprzedniej
                else if (e.key === 'ArrowLeft' && parentId) {                                         // poziom wyżej, tuż za rodzicem
                    const parentLi = li.parentElement.closest('[data-tree-node]');
                    send(id, parentIdOf(parentLi), parseInt(parentLi.dataset.pos, 10) + 1);
                } else announce('Nie można przesunąć strony w tym kierunku.');
            });
        })();
    </script>
@endsection
