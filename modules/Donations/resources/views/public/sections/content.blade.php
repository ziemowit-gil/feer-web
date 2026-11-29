{{-- Sekcja układu strony zbiórki: Treść: bloki z edytora blokowego albo pole „Opis zbiórki”. Nadpisanie w szablonie witryny: templates/<szablon>/donations/sections/content.blade.php --}}
@if ($blocksHtml)
    <div class="dn-blocks prose max-w-none">{!! $blocksHtml !!}</div>
@elseif ($campaign->tr('body', $locale))
    <div class="dn-body" data-dn-live="body">
        @foreach (preg_split('/\n\s*\n/', trim($campaign->tr('body', $locale))) as $para)
            <p>{!! nl2br(e($para)) !!}</p>
        @endforeach
    </div>
@endif
