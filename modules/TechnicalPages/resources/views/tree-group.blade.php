{{-- Moduł „Strony techniczne”: grupa w drzewie Stron (osobno od stron serwisu, bez przeciągania). Parametry: $technicalGroups, $inheritedDisabled. --}}
<div data-tree-technical>
    <h3 class="mx-2 mb-1 mt-3 border-t border-gray-200 pt-2 text-[11px] font-bold uppercase tracking-wide text-muted">Strony techniczne</h3>
    <ul role="list" data-tree-groups>
        @foreach ($technicalGroups as $g)
            <li data-tree-group data-title="{{ \Illuminate\Support\Str::lower($g['title'] . ' ' . $g['pages']->pluck('title')->implode(' ')) }}" x-data="{ open: {{ $g['open'] ? 'true' : 'false' }} }">
                <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-expanded="{{ $g['open'] ? 'true' : 'false' }}" aria-controls="tree-tech-{{ $g['id'] }}"
                    class="flex min-h-6 w-full items-center gap-1.5 rounded-sm py-px pr-1.5 text-left text-sm font-semibold text-ink hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                    <span class="flex w-6 flex-none justify-center text-[11px] text-muted"><i class="fa-solid fa-chevron-right transition-transform" :class="open ? 'rotate-90' : ''" aria-hidden="true"></i></span>
                    <span class="inline-flex h-4 w-4 flex-none items-center justify-center rounded-sm text-[10px] leading-none" style="background:#374151;color:#fff" aria-hidden="true"><i class="fa-solid fa-gear"></i></span>
                    <span class="min-w-0 flex-1 truncate"><span class="sr-only">Strony techniczne modułu: </span>{{ $g['title'] }}</span>
                    <span class="rounded-full bg-gray-100 px-1.5 text-[10px] font-bold text-muted"><span class="sr-only">stron: </span>{{ $g['pages']->count() }}</span>
                </button>
                <div id="tree-tech-{{ $g['id'] }}" x-show="open" @unless ($g['open']) x-cloak @endunless>
                    @include('admin.pages.partials.tree-node', ['nodes' => $g['pages'], 'depth' => 1, 'canDrag' => false, 'inheritedDisabled' => $inheritedDisabled])
                </div>
            </li>
        @endforeach
    </ul>
    </div>

<style>
    /* Strony techniczne są zawsze szkicami — „Ukryj szkice” ich nie chowa. */
    #page-tree.opt-hide-drafts [data-tree-technical] [data-tree-node][data-state] { display: list-item !important; }
</style>
