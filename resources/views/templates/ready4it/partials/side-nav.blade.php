{{--
    Menu boczne działu w szablonie „ready4it”: granatowy panel z pierścieniem, nazwa działu jako link w górę, pozycje jak
    w kapsule nagłówka (bieżąca na białym tle). Zmienne: $page, $menuSiblings, $localHeading, $localUp (partials/page-local-nav).
--}}
<nav class="r4-side r4-dark r4-scope" aria-labelledby="r4-side-title">
    <span class="r4-ring" aria-hidden="true"></span>
    <p id="r4-side-title" class="r4-side-title">
        @if ($localUp && empty($localUp['current']))
            <a href="{{ $localUp['url'] }}">{{ $localHeading }}</a>
        @else
            {{ $localHeading }}
        @endif
    </p>
    <ul role="list">
        @foreach ($menuSiblings as $sibling)
            @php
                $r4Kids = $sibling->menuChildren;
                $r4Open = $r4Kids->isNotEmpty() && ($sibling->isMenuHeading() || $sibling->is($page) || $r4Kids->contains(fn ($k) => $k->is($page)));
            @endphp
            <li>
                @if ($sibling->isMenuHeading())
                    <p class="r4-side-group">{{ $sibling->navLabel() }}</p>
                @else
                    <a href="{{ $sibling->navUrl() }}" {!! $sibling->navLinkAttributes() !!} @if ($sibling->is($page)) aria-current="page" @endif>{{ $sibling->navLabel() }}{!! $sibling->navNewTabNotice() !!}</a>
                @endif
                @if ($r4Open)
                    <ul role="list">
                        @foreach ($r4Kids as $child)
                            <li><a href="{{ $child->navUrl() }}" {!! $child->navLinkAttributes() !!} @if ($child->is($page)) aria-current="page" @endif>{{ $child->navLabel() }}{!! $child->navNewTabNotice() !!}</a></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
