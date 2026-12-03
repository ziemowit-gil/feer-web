<li>
    <a href="{{ $node->url() }}" class="bm-link" @if ($node->id === $current) aria-current="page" @endif>
        @if (! $node->parent_id)<i class="fa-solid fa-folder" aria-hidden="true"></i>@endif<span class="min-w-0 flex-1">{{ $node->name }}</span>
    </a>
    @if ($node->children->isNotEmpty())
        <ul class="bm-sub">
            @foreach ($node->children as $child)
                @include('bip::partials.subject-menu-item', ['node' => $child, 'current' => $current])
            @endforeach
        </ul>
    @endif
</li>
