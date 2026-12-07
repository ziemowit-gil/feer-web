@if (\App\Models\News::hasPinColumns() && $item->isPinned())
    <span class="font-medium text-muted"> · <i class="fa-solid fa-thumbtack" aria-hidden="true"></i> Przypięty</span>
@endif
