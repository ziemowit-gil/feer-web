@php $mobile ??= false; $transparent ??= false; $label ??= $page->navLabel(); @endphp

<li class="relative" x-data="{ open: false }" x-id="['dropdown']"
    @mouseenter="if (!{{ $mobile ? 'true' : 'false' }}) open = true" @mouseleave="if (!{{ $mobile ? 'true' : 'false' }}) open = false"
    @focusout="if (! $el.contains($event.relatedTarget)) open = false"
    @keydown.escape="open = false; $refs.pageTrigger.focus()"
    @click.outside="open = false">
    @php
        $triggerCurrent = request()->routeIs('page.show') && (data_get(request()->route('page'), 'id') === $page->id || data_get(request()->route('page'), 'parent_id') === $page->id);
        $ob      = $onBrand ?? false;
        $hoverW  = $ob && ($siteSettings->wide_mission_nav_hover_white  ?? true);
        $activeW = $ob && ($siteSettings->wide_mission_nav_active_white ?? true);
        $iconsW  = $ob && ($siteSettings->wide_mission_nav_icons_white  ?? false);
        $hoverTxtCls = $hoverW ? 'hover:text-white hover:underline'              : 'hover:text-brand-dark';
        $activeBdr   = $ob ? ($activeW ? 'border-white' : 'border-brand text-brand-dark') : 'border-brand text-brand-dark';
        $iconCls     = $iconsW ? 'text-white hover:text-white/80' : 'text-brand-dark hover:text-brand-dark';
    @endphp
    <div class="flex items-center gap-1 border-b-2 transition-colors {{ $triggerCurrent ? $activeBdr : 'border-transparent' }} {{ $mobile ? 'w-full justify-between' : 'pb-1' }}"
        :class="open ? '{{ $activeBdr }}' : ''">
        {{-- Nagłówek działa jak zwykły link w headerze — klik prowadzi do strony. --}}
        <a href="{{ $page->navUrl() }}" x-ref="pageTrigger"
            class="uppercase transition-colors {{ $hoverTxtCls }} focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-current {{ $mobile ? 'py-2' : 'pt-2' }}">
            {{ $label }}
        </a>
        {{-- Osobna strzałka rozwija/zamyka podmenu (działa też na mobile). --}}
        <button type="button" @click="open = !open" x-ref="pageToggle"
            :aria-expanded="open.toString()" :aria-controls="$id('dropdown')" aria-label="Rozwiń podmenu: {{ $label }}"
            class="flex items-center px-1 {{ $iconCls }} focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current {{ $mobile ? 'py-2' : 'pt-2' }}">
            <i class="fa-solid fa-chevron-down text-[10px] transition-transform" :class="open ? 'rotate-180' : ''" aria-hidden="true"></i>
        </button>
    </div>

    <ul :id="$id('dropdown')" x-show="open" x-cloak x-transition role="list"
        @class([
            'z-50 rounded-lg border border-gray-200 py-2 normal-case tracking-normal shadow-lg',
            'bg-white/90 backdrop-blur-sm' => $transparent,
            'bg-white' => ! $transparent,
            'absolute left-0 top-full mt-1 w-72' => ! $mobile,
            'static mt-1 w-full' => $mobile,
        ])>
        @foreach ($page->menuChildren as $child)
            @php $isCurrentChild = request()->routeIs('page.show') && data_get(request()->route('page'), 'id') === $child->id; @endphp
            <li>
                @if ($child->isMenuHeading())
                    {{-- „Nagłówek w menu”: tytuł grupy (bez linku) i jego podstrony. --}}
                    <p class="px-5 pb-1 pt-3 text-xs font-bold uppercase tracking-wide text-muted">{{ $child->navLabel() }}</p>
                    @foreach ($child->menuChildren as $grandchild)
                        <a href="{{ $grandchild->navUrl() }}" {!! $grandchild->navLinkAttributes() !!}
                            class="block px-5 py-3 text-base font-medium normal-case text-ink hover:bg-gray-50 hover:text-brand-dark focus-visible:bg-gray-50">
                            {{ $grandchild->navLabel() }}{!! $grandchild->navNewTabNotice() !!}
                        </a>
                    @endforeach
                @else
                <a href="{{ $child->navUrl() }}" {!! $child->navLinkAttributes() !!} @if ($isCurrentChild) aria-current="page" @endif
                    class="block px-5 py-3 text-base font-medium normal-case {{ $isCurrentChild ? 'text-brand-dark' : 'text-ink' }} hover:bg-gray-50 hover:text-brand-dark focus-visible:bg-gray-50">
                    {{ $child->navLabel() }}{!! $child->navNewTabNotice() !!}
                </a>
                @endif
            </li>
        @endforeach

        {{-- Strona „O organizacji": FAQ zawsze jako pozycja submenu (gdy moduł włączony). --}}
        @if ($page->type === 'about' && $siteSettings->isModuleEnabled('faq'))
            <li>
                <a href="{{ route('faq.index') }}" @if (request()->routeIs('faq.index')) aria-current="page" @endif
                    class="block px-5 py-3 text-base font-medium normal-case {{ request()->routeIs('faq.index') ? 'text-brand-dark' : 'text-ink' }} hover:bg-gray-50 hover:text-brand-dark focus-visible:bg-gray-50">
                    Najczęstsze pytania (FAQ)
                </a>
            </li>
        @endif
    </ul>
</li>
