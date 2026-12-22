{{-- Ścieżka strony w osi logo i menu, bez osobnego paska. Zmienna: $items (jak w partials/breadcrumbs). --}}
<nav aria-label="Ścieżka nawigacyjna" class="r4-wrap r4-crumbs r4-scope">
    <ol>
        <li><a href="{{ site_route('home') }}">Strona główna</a></li>
        @foreach ($items as $item)
            <li><i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                @if ($loop->last)
                    <span aria-current="page">{{ $item['label'] }}</span>
                @elseif (! empty($item['url']))
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @else
                    <span>{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
