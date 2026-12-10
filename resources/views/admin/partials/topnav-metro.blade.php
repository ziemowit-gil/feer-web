{{--
    Górne menu panelu w stylu „Metro” (szeroki ekran ≥ 1024 px; na telefonie zostaje szuflada z menu bocznego).
    Ciemny pasek aplikacji z grupami menu (App\Support\AdminMenu) — kliknięcie grupy otwiera pod paskiem mega menu na całą
    szerokość: tytuł grupy i bloki (WYGLĄD, STAN WITRYNY…) w kolumnach, pozycje jako kafle jak na ekranie Start Metro UI,
    podpozycje listą pod kaflem. Za logo ikona edytowanej witryny (podpowiedź i okienko; przełączanie witryn dla admina).
    Po prawej: Skróty (szukaj w menu — klawisz „/”, ulubione, ostatnio otwarte) i konto. Wzorzec „disclosure”: przycisk z aria-expanded, panel zaraz za nim w kodzie
    (kolejność fokusu = wzrok), Escape zamyka i wraca do przycisku, kliknięcie obok zamyka. Grupa z bieżącą stroną ma
    białą kreskę u dołu i „tu jesteś” dla czytnika, bieżąca pozycja — kafel w kolorze akcentu i aria-current.
    Style: admin/partials/metro-bar-css (klasy mt-*). Dołączany w admin/layout dla schematu „metro” i na stronie publicznej
    dla zalogowanej redakcji (partials/site-admin-bar, $tnPublic = true): tam dochodzi okienko „Edytuj” ($tnEdit — edycja
    bieżącej strony, aktualności, działania, listy, strony głównej, stopki), a „Wróć do strony” w menu konta znika.
--}}
@php
    $tnUser = auth()->user();
    $tnPublic = $tnPublic ?? false;
    $tnEdit = $tnEdit ?? [];
    $tnMenu = $adminMenu ?? \App\Support\AdminMenu::for($tnUser);
    ['entries' => $tnEntries, 'current' => $tnCurrent] = \App\Support\AdminMenu::entries($tnMenu);
    $tnQuickKey = 'admin-nav-quick:'.($tnUser?->id ?? 0).':'.($siteSettings->id ?? 0);
    // Zmienne partiali wspólnych z menu bocznym (lista witryn, menu konta).
    $authUser = $tnUser;
    $roleLabel = \App\Models\User::ROLES[$tnUser?->role] ?? 'Edytor';
    $adminSites = $tnUser?->isAdmin() ? \App\Models\SiteSetting::orderBy('parent_site_id')->orderBy('id')->get() : collect();
    $tnInitial = mb_strtoupper(mb_substr($tnUser?->name ?: $tnUser?->email, 0, 1));
@endphp
<nav id="mt-nav" class="mt-nav" aria-label="Menu panelu" x-data="megaNav()"
     @keydown.escape="close(true)" @click.outside="close(false)"
     @keydown.window="if ($event.key === '/' && (! $store.adminNav || $store.adminNav.topActive()) && ! $event.ctrlKey && ! $event.metaKey && ! $event.altKey && ! /^(input|textarea|select)$/i.test($event.target.tagName) && ! $event.target.isContentEditable) { $event.preventDefault(); open = 'skroty'; $nextTick(() => document.getElementById('mt-search')?.focus()); }">
    <div class="mt-bar">
        <a href="{{ route('admin.dashboard') }}" class="mt-brand" title="Pulpit">
            @if ($siteSettings->logoUrl())
                <img src="{{ $siteSettings->logoUrl() }}" alt="" class="mt-brand-logo">
            @else
                <span class="mt-brand-logo mt-brand-initial" aria-hidden="true">{{ mb_substr($siteSettings->site_name, 0, 1) }}</span>
            @endif
            <span class="mt-brand-name"><span style="font-family:'Pacifico',cursive">Sektor</span><span style="font-family:'Pacifico',cursive;font-weight:300">CMS</span><span class="sr-only"> — pulpit</span></span>
        </a>

        {{-- Edytowana witryna: ikona zaraz za logo (dawny pasek „Edytujesz: …” nad treścią). Po najechaniu albo fokusie
             podpowiedź „Edytujesz: nazwa (witryna główna / w sieci)” — zostaje, gdy najedziesz na nią myszą, Esc ją chowa
             (WCAG 1.4.13). Kliknięcie otwiera okienko z nazwą i rodzajem witryny, a administratorowi przy kilku witrynach
             także z listą do przełączania (admin/partials/site-switch-list). Witryna w sieci ma ikonę sieci w kolorze
             pomarańczowym, żeby od razu było widać, że to nie witryna główna. --}}
        @php
            $tnSiteIsSub = (bool) $siteSettings->parent_site_id;
            $tnSiteKind = $tnSiteIsSub ? 'witryna w sieci' : 'witryna główna';
            $tnSiteName = $siteSettings->site_name ?: ($siteSettings->slug ?: 'Witryna '.$siteSettings->id);
        @endphp
        <div class="mt-site-slot mt-rel" x-data="{ tip: false, tipTimer: null }"
             @mouseenter="clearTimeout(tipTimer); tip = true" @mouseleave="tipTimer = setTimeout(() => tip = false, 200)"
             @focusin="tip = true" @focusout="tip = false" @keydown.escape="tip = false">
            <button type="button" id="mt-btn-witryna" class="mt-tool mt-site{{ $tnSiteIsSub ? ' is-sub' : '' }}" :class="{ 'is-open': open === 'witryna' }"
                    @click="tip = false; toggle('witryna')" aria-expanded="false" :aria-expanded="(open === 'witryna').toString()"
                    aria-controls="mt-panel-witryna" aria-describedby="mt-tip-witryna">
                <i class="fa-solid {{ $tnSiteIsSub ? 'fa-sitemap' : 'fa-house' }} mt-site-icon" aria-hidden="true"></i>
                <span class="sr-only">Edytowana witryna</span>
                <i class="fa-solid fa-chevron-down mt-chev" aria-hidden="true"></i>
            </button>
            <div id="mt-tip-witryna" class="mt-tip" role="tooltip" x-show="tip && open !== 'witryna'" x-cloak>
                Edytujesz: <strong>{{ $tnSiteName }}</strong> ({{ $tnSiteKind }})
            </div>
            <div id="mt-panel-witryna" class="mt-drop mt-drop--left" x-show="open === 'witryna'" x-cloak role="region" aria-labelledby="mt-site-now-h">
                <p class="mt-drop-title" id="mt-site-now-h">Edytujesz</p>
                <p class="mt-site-now">
                    <i class="fa-solid {{ $tnSiteIsSub ? 'fa-sitemap' : 'fa-house' }}" aria-hidden="true"></i>
                    <span><strong>{{ $tnSiteName }}</strong><span class="mt-site-kind">{{ $tnSiteKind }}</span></span>
                </p>
                @if ($adminSites->count() > 1)
                    <div class="mt-site-switch">
                        @include('admin.partials.site-switch-list')
                    </div>
                @endif
            </div>
        </div>

        <ul class="mt-groups" role="list">
            @foreach ($tnMenu as $group)
                @php $tnKey = $group['key']; @endphp
                <li class="mt-item">
                    <button type="button" id="mt-btn-{{ $tnKey }}" class="mt-group{{ $group['active'] ? ' is-current' : '' }}{{ ($group['premium'] ?? false) ? ' tm-premium' : '' }}"
                            :class="{ 'is-open': open === @js($tnKey) }" @click="toggle(@js($tnKey))"
                            aria-expanded="false" :aria-expanded="(open === @js($tnKey)).toString()" aria-controls="mt-panel-{{ $tnKey }}">
                        <i class="fa-solid {{ $group['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $group['label'] }}@if ($group['premium'] ?? false)<span class="sr-only"> (moduł premium)</span>@endif @if ($group['active'])<span class="sr-only"> (tu jesteś)</span>@endif</span>
                        @if ($group['badge'])
                            <span class="mt-badge" aria-label="{{ $group['badge'] }} do obsłużenia">{{ $group['badge'] > 99 ? '99+' : $group['badge'] }}</span>
                        @endif
                        <i class="fa-solid fa-chevron-down mt-chev" aria-hidden="true"></i>
                    </button>

                    <div id="mt-panel-{{ $tnKey }}" class="mt-mega" x-show="open === @js($tnKey)" x-cloak role="region" aria-labelledby="mt-btn-{{ $tnKey }}">
                        <div class="mt-mega-inner">
                            <p class="mt-mega-title" aria-hidden="true">{{ $group['label'] }}</p>
                            <div class="mt-blocks">
                                @foreach ($group['blocks'] as $block)
                                    @php $tnBlockId = 'mt-b-'.$tnKey.'-'.$loop->index; @endphp
                                    <div class="mt-block">
                                        @if ($block['heading'])<p class="mt-block-title" id="{{ $tnBlockId }}">{{ $block['heading'] }}</p>@endif
                                        <ul class="mt-tiles" role="list" @if ($block['heading']) aria-labelledby="{{ $tnBlockId }}" @endif>
                                            @foreach ($block['items'] as $item)
                                                <li class="mt-cell{{ $item['children'] !== [] ? ' has-children' : '' }}">
                                                    <a href="{{ $item['url'] }}" class="mt-tile{{ $item['active'] ? ' is-current' : '' }}{{ ($item['premium'] ?? false) ? ' tm-premium' : '' }}"
                                                       @if ($item['active'] && $item['children'] === []) aria-current="page" @endif>
                                                        <i class="mt-tile-icon fa-solid {{ $item['icon'] }}" aria-hidden="true"></i>
                                                        <span class="mt-tile-label">{{ $item['label'] }}@if ($item['premium'] ?? false)<span class="sr-only"> (moduł premium)</span>@endif</span>
                                                        @if ($item['badge'])
                                                            <span class="mt-tile-badge{{ $item['badge_tone'] === 'muted' ? ' is-muted' : '' }}" aria-label="{{ $item['badge'] }} do obsłużenia">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                                        @endif
                                                    </a>
                                                    @if ($item['children'] !== [])
                                                        <ul class="mt-children" role="list" aria-label="{{ $item['label'] }}: podpozycje">
                                                            @foreach ($item['children'] as $child)
                                                                <li><a href="{{ $child['url'] }}" @class(['is-current' => $child['active']]) @if ($child['active']) aria-current="page" @endif>{{ $child['label'] }}</a></li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-tools">
            {{-- Edytuj (tylko strona publiczna): edycja tego, co widać — na stronie (wysyła zdarzenie do edytora na stronie,
                 pozycja widoczna tylko, gdy taki edytor jest), w edytorze blokowym, w panelu; listy, strona główna, stopka. --}}
            @if ($tnEdit !== [])
                <div class="mt-item mt-rel" x-data="{ inline: false, layout: false }"
                     x-init="inline = !! document.querySelector('[data-inline-edit]'); layout = !! document.querySelector('[data-layout-edit]')">
                    <button type="button" id="mt-btn-edytuj" class="mt-tool" :class="{ 'is-open': open === 'edytuj' }" @click="toggle('edytuj')"
                            aria-expanded="false" :aria-expanded="(open === 'edytuj').toString()" aria-controls="mt-panel-edytuj">
                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span class="mt-tool-text">Edytuj</span>
                        <i class="fa-solid fa-chevron-down mt-chev" aria-hidden="true"></i>
                    </button>
                    <div id="mt-panel-edytuj" class="mt-drop" x-show="open === 'edytuj'" x-cloak role="region" aria-labelledby="mt-btn-edytuj">
                        @foreach ($tnEdit as $tnSection)
                            <p class="mt-drop-title" id="mt-edit-h-{{ $loop->index }}">{{ $tnSection['title'] }}</p>
                            <ul class="mt-list" role="list" aria-labelledby="mt-edit-h-{{ $loop->index }}">
                                @foreach ($tnSection['items'] as $tnIt)
                                    @if (isset($tnIt['event']))
                                        <li x-show="{{ $tnIt['event'] === 'site-admin-layout' ? 'layout' : 'inline' }}" x-cloak>
                                            <button type="button" class="mt-list-btn" @click="close(false); $dispatch(@js($tnIt['event']))">
                                                <i class="fa-solid {{ $tnIt['icon'] }}" aria-hidden="true"></i> <span>{{ $tnIt['label'] }}</span>
                                            </button>
                                        </li>
                                    @else
                                        <li><a href="{{ $tnIt['url'] }}" @foreach ($tnIt['attrs'] ?? [] as $tnAttr) {{ $tnAttr }} @endforeach><i class="fa-solid {{ $tnIt['icon'] }}" aria-hidden="true"></i> <span>{{ $tnIt['label'] }}</span></a></li>
                                    @endif
                                @endforeach
                            </ul>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Skróty: szukaj w menu, ulubione, ostatnio otwarte (te same dane w localStorage co w menu bocznym). --}}
            <div class="mt-item mt-rel" x-data="navQuick(@js($tnQuickKey), @js($tnCurrent))">
                <button type="button" id="mt-btn-skroty" class="mt-tool" :class="{ 'is-open': open === 'skroty' }" @click="toggle('skroty'); if (open === 'skroty') $nextTick(() => document.getElementById('mt-search')?.focus())"
                        aria-expanded="false" :aria-expanded="(open === 'skroty').toString()" aria-controls="mt-panel-skroty">
                    <i class="fa-solid fa-star" aria-hidden="true"></i><span class="mt-tool-text">Skróty</span>
                </button>
                <div id="mt-panel-skroty" class="mt-drop" x-show="open === 'skroty'" x-cloak role="region" aria-labelledby="mt-btn-skroty"
                     x-data="{
                        q: '',
                        entries: @js($tnEntries),
                        norm(s) { return (s || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ł/g, 'l'); },
                        get results() { const n = this.norm(this.q).trim(); return n === '' ? [] : this.entries.filter(e => this.norm(e.label + ' ' + e.path).includes(n)).slice(0, 20); },
                     }">
                    <label for="mt-search" class="mt-drop-title">Szukaj w menu <span class="mt-kbd">/</span></label>
                    <input id="mt-search" type="search" x-model="q" autocomplete="off" aria-controls="mt-search-results" placeholder="np. kolory, kontakt"
                           @keydown.enter.prevent="results[0] && (window.location.href = results[0].url)" class="mt-search">
                    <div id="mt-search-results" x-show="q.trim() !== ''" role="region" aria-label="Wyniki wyszukiwania w menu">
                        <p class="sr-only" aria-live="polite" x-text="results.length + ' wyników'"></p>
                        <ul class="mt-list" role="list">
                            <template x-for="r in results" :key="r.url + r.label + r.path">
                                <li><a :href="r.url"><span class="mt-list-label" x-text="r.label"></span><span class="mt-list-path" x-text="r.path"></span></a></li>
                            </template>
                        </ul>
                        <p x-show="results.length === 0" class="mt-empty">Brak pozycji menu dla „<span x-text="q"></span>”.</p>
                    </div>
                    <div x-show="q.trim() === ''">
                        <template x-if="pins.length > 0">
                            <div>
                                <p class="mt-drop-title" id="mt-pins-h">Ulubione</p>
                                <ul class="mt-list" role="list" aria-labelledby="mt-pins-h">
                                    <template x-for="p in pins" :key="p.url">
                                        <li class="mt-list-row">
                                            <a :href="p.url"><i class="fa-solid fa-star" aria-hidden="true"></i> <span x-text="p.label"></span></a>
                                            <button type="button" @click="unpin(p.url)" class="mt-unpin"><i class="fa-solid fa-xmark" aria-hidden="true"></i><span class="sr-only" x-text="'Usuń z ulubionych: ' + p.label"></span></button>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                        <template x-if="visibleRecents.length > 0">
                            <div>
                                <p class="mt-drop-title" id="mt-recent-h">Ostatnio otwarte</p>
                                <ul class="mt-list" role="list" aria-labelledby="mt-recent-h">
                                    <template x-for="r in visibleRecents" :key="r.url">
                                        <li><a :href="r.url"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> <span x-text="r.label"></span></a></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                        <button type="button" x-show="current" @click="togglePin()" :aria-pressed="isPinned.toString()" class="mt-pin">
                            <i class="fa-star" :class="isPinned ? 'fa-solid' : 'fa-regular'" aria-hidden="true"></i>
                            <span x-text="isPinned ? 'Usuń tę stronę z ulubionych' : 'Dodaj tę stronę do ulubionych'"></span>
                        </button>
                    </div>
                    <p class="sr-only" role="status" aria-live="polite" x-text="status"></p>
                </div>
            </div>

            <div class="mt-item mt-rel">
                <button type="button" id="mt-btn-konto" class="mt-tool mt-user" :class="{ 'is-open': open === 'konto' }" @click="toggle('konto')"
                        aria-expanded="false" :aria-expanded="(open === 'konto').toString()" aria-controls="mt-panel-konto" title="{{ $tnUser?->name ?: $tnUser?->email }}">
                    <span class="mt-avatar" aria-hidden="true">{{ $tnInitial }}</span>
                    <span class="sr-only">Menu użytkownika: {{ $tnUser?->name ?: $tnUser?->email }}</span>
                </button>
                <div id="mt-panel-konto" class="mt-drop mt-drop--menu" x-show="open === 'konto'" x-cloak role="menu" aria-label="Menu użytkownika">
                    @include('admin.partials.user-menu-items')
                </div>
            </div>
        </div>
    </div>
</nav>
<script>
    document.addEventListener('alpine:init', () => {
        // Górne menu Metro: otwarty jest jeden panel naraz (grupa, Skróty, witryna albo konto).
        Alpine.data('megaNav', () => ({
            open: '',
            toggle(key) { this.open = this.open === key ? '' : key; },
            close(focusButton) {
                const key = this.open;
                this.open = '';
                if (focusButton && key) document.getElementById('mt-btn-' + key)?.focus();
            },
        }));
    });
</script>
