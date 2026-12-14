<?php

namespace App\Http\Controllers\Admin;

use App\Services\Content\ContentA11yChecker;
use App\Http\Controllers\Concerns\HandlesContentApproval;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Project;
use App\Models\SiteSetting;
use App\PageTypes\PageTypeRegistry;
use App\Support\PageTypeFields;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Panel admin: zarządzanie podstronami z rozbudowanym formularzem (wiele typów treści,
 * harmonogram, sekcje „O organizacji", kontrola dostępu) i operacjami zbiorczymi.
 *
 * Metody: index(), create(), store(), edit(), update(), destroy(), toggleVisibility(),
 *         toggleFeatured(), toggleDisabled(), updateOrder(), bulk(), clone().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class PageController extends Controller
{
    use HandlesContentApproval;
    use \App\Http\Controllers\Concerns\CopiesToSite;

    /** Wyświetla listę podstron z wyszukiwaniem i filtrowaniem statusu. */
    public function index(Request $request)
    {
        $search = $request->query('q', '');
        $status = $request->query('status', '');
        $sort = $request->query('sort', 'default');
        $type = (string) $request->query('type', '');
        if (! array_key_exists($type, Page::types())) { $type = ''; }

        // Domyślnie dwupanelowy widok w stylu TYPO3 (drzewo + szczegóły). Lista
        // tabelaryczna — na żądanie (?widok=lista) oraz zawsze, gdy użyte są
        // filtry serwerowe: wyszukiwanie, status, sortowanie lub kosz.
        // Zakładka „Strony techniczne” (?grupa=techniczne): tylko strony modułów; zwykła lista bez nich (wyszukiwarka je znajduje).
        $technical = $request->query('grupa') === 'techniczne';
        $techIds = \App\Support\TechnicalPages::ids();
        $filtered = $technical || $search !== '' || $status !== '' || $type !== '' || $sort !== 'default';
        $view = $request->query('widok');
        if ($view === 'drzewo' || ($view === null && ! $filtered)) {
            return $this->tree($request);
        }

        $pages = Page::forCurrentSite()->with('parent')
            ->when($status === 'trashed', fn ($q) => $q->onlyTrashed())
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%")))
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($technical, fn ($q) => $q->whereIn('id', $techIds ?: [0]))
            ->when(! $technical && $search === '' && $techIds !== [], fn ($q) => $q->whereNotIn('id', $techIds))
            ->when($status === 'published', fn ($q) => $q->where('is_published', true))
            ->when($status === 'draft', fn ($q) => $q->where('is_published', false))
            ->when($sort === 'title_asc', fn ($q) => $q->orderBy('title'))
            ->when($sort === 'title_desc', fn ($q) => $q->orderByDesc('title'))
            ->when($sort === 'default', fn ($q) => $q->orderByDesc('is_featured')->orderBy('order')->orderBy('title'))
            ->paginate(30)
            ->withQueryString();

        return view('admin.pages.index', [
            'pages'  => $pages,
            'q'      => $search,
            'status' => $status,
            'sort'   => $sort,
            'type'   => $type,
            'technical' => $technical,
            'technicalGroups' => $technical ? \App\Support\TechnicalPages::groups() : [],
            'projectOptions' => Project::orderBy('title')->get(['id', 'title']),
        ]);
    }

    /**
     * Dwupanelowy widok stron (jak moduł „Strona” w TYPO3): po lewej drzewo całego
     * serwisu, po prawej szczegóły wybranej strony (`?wybrana=ID`), jej podstrony,
     * szybkie akcje i przeniesienie w inne miejsce drzewa. Osoby (about_person)
     * mają własny moduł i nie są częścią drzewa.
     */
    private function tree(Request $request)
    {
        $all = Page::forCurrentSite()
            ->where('type', '!=', 'about_person')
            ->orderBy('order')->orderBy('title')
            ->get();

        // Strony techniczne modułów (App\Support\TechnicalPages) nie wchodzą do drzewa serwisu — mają własną grupę na dole.
        $techGroupsRaw = \App\Support\TechnicalPages::groups();
        $techIds = array_merge([], ...array_column($techGroupsRaw, 'ids'));
        $treeAll = $techIds === [] ? $all : $all->reject(fn (Page $p) => in_array($p->id, $techIds, true))->values();
        $byParent = $treeAll->groupBy(fn (Page $p) => $p->parent_id && $treeAll->contains('id', $p->parent_id) ? $p->parent_id : 0);

        // „Pokaż tylko tę gałąź” (jak tymczasowy punkt montowania drzewa w TYPO3): ?galaz=ID zawęża drzewo do jednej
        // strony z podstronami, ?galaz=0 wraca do całego drzewa. Wybór trzymamy w sesji; gałąź spoza bieżącej witryny
        // (albo usunięta) jest pomijana.
        if ($request->has('galaz')) {
            (int) $request->query('galaz') > 0
                ? session(['pages_tree_branch' => (int) $request->query('galaz')])
                : session()->forget('pages_tree_branch');
        }
        $branch = session('pages_tree_branch') ? $all->firstWhere('id', (int) session('pages_tree_branch')) : null;

        $selected = $request->filled('wybrana') ? $all->firstWhere('id', (int) $request->query('wybrana')) : null;
        // Bez wyboru (albo ze starym identyfikatorem) otwieramy pierwszą stronę najwyższego poziomu (w gałęzi: jej stronę) —
        // prawy panel zawsze pokazuje konkretną stronę, nie zbiorczy przegląd.
        $selected ??= $branch ?? $byParent->get(0, collect())->first();

        // Identyfikatory przodków wybranej strony — te gałęzie są rozwinięte.
        $openIds = [];
        $rootline = collect();
        for ($node = $selected; $node && $node->parent_id; ) {
            $node = $all->firstWhere('id', $node->parent_id);
            if (! $node || in_array($node->id, $openIds, true)) {
                break;
            }
            $openIds[] = $node->id;
            $rootline->prepend($node);
        }

        $moveOptions = [];
        if ($selected) {
            $descendantIds = $this->descendantIds($byParent, $selected->id);
            $walk = function ($parentId, $depth) use (&$walk, &$moveOptions, $byParent, $selected, $descendantIds) {
                foreach ($byParent->get($parentId, collect()) as $node) {
                    $moveOptions[] = [
                        'id' => $node->id,
                        'label' => str_repeat('— ', $depth).$node->title,
                        'disabled' => $node->id === $selected->id || in_array($node->id, $descendantIds, true),
                    ];
                    $walk($node->id, $depth + 1);
                }
            };
            $walk(0, 0);
        }

        // Strony najwyższego poziomu podpięte pod działania — w drzewie zebrane w zwinięte grupy „D” zamiast luzem wśród stron głównych.
        $roots = $byParent->get(0, collect());
        $projectTitles = Project::whereIn('id', $roots->pluck('project_id')->filter()->unique())->pluck('title', 'id');
        $projectGroups = $roots->filter(fn (Page $p) => $p->project_id && isset($projectTitles[$p->project_id]))
            ->groupBy('project_id')
            ->map(fn ($pages, $pid) => ['id' => (int) $pid, 'title' => $projectTitles[$pid], 'pages' => $pages->values(),
                'open' => $selected && $pages->contains(fn ($p) => $p->id === $selected->id || in_array($p->id, $openIds, true))])
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)->values();
        $treeRoots = $roots->reject(fn (Page $p) => $p->project_id && isset($projectTitles[$p->project_id]))->values();
        $technicalGroups = collect($techGroupsRaw)->map(function (array $g, int $i) use ($all, $selected) {
            $pages = $all->filter(fn (Page $p) => in_array($p->id, $g['ids'], true))->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)->values();

            return ['id' => $i, 'title' => $g['label'], 'pages' => $pages, 'open' => $selected && $pages->contains('id', $selected->id)];
        })->filter(fn ($g) => $g['pages']->isNotEmpty())->values();

        // Rodzeństwo wybranej strony w zapisanej kolejności — tak samo liczy je placePage(): podstrony tej samej
        // strony nadrzędnej, a na najwyższym poziomie strony tego samego działania (albo bez działania).
        $siblings = collect();
        $position = 0;
        $siblingsLabel = '';
        $parentKey = 0;
        if ($selected) {
            $parentKey = $selected->parent_id && $all->contains('id', $selected->parent_id) ? $selected->parent_id : 0;
            $techGroup = $technicalGroups->first(fn ($g) => $g['pages']->contains('id', $selected->id));
            if ($techGroup) {
                $parentKey = 0;
                $siblings = $techGroup['pages'];
                $siblingsLabel = 'wśród stron technicznych „'.$techGroup['title'].'”';
            } elseif ($parentKey) {
                $siblings = $byParent->get($parentKey, collect());
                $siblingsLabel = 'wśród podstron „'.$all->firstWhere('id', $parentKey)->title.'”';
            } elseif ($selected->project_id && isset($projectTitles[$selected->project_id])) {
                $siblings = $projectGroups->firstWhere('id', $selected->project_id)['pages'];
                $siblingsLabel = 'wśród podstron działania „'.$projectTitles[$selected->project_id].'”';
            } else {
                $siblings = $treeRoots;
                $siblingsLabel = 'na poziomie głównym';
            }
            $position = max(0, (int) $siblings->search(fn (Page $p) => $p->id === $selected->id));
        }

        // Gałąź: w drzewie tylko ona (rozwinięta), bez grup działań. Pozycja wybranej strony liczona wyżej na pełnym drzewie.
        if ($branch) {
            $treeRoots = collect([$branch]);
            $projectGroups = collect();
            $technicalGroups = collect();
            $openIds[] = $branch->id;
        }

        return view('admin.pages.tree', [
            'treeRoots' => $treeRoots,
            'branch' => $branch,
            // Redaktor z przypisanymi gałęziami: drzewo zaczyna się od nich (zakres zapytań), bez poziomu głównego.
            'mounted' => $request->user()->allowedPageIds() !== null,
            'branchRootline' => $branch ? $this->rootlineOf($all, $branch) : collect(),
            'projectGroups' => $projectGroups,
            'technicalGroups' => $technicalGroups,
            'byParent' => $byParent,
            'total' => $all->count(),
            'selected' => $selected,
            'inheritedDisabled' => Page::inheritedDisabledMap($all),
            'openIds' => $openIds,
            'rootline' => $rootline,
            'children' => $selected ? $byParent->get($selected->id, collect()) : collect(),
            'siblings' => $siblings,
            'position' => $position,
            'siblingsLabel' => $siblingsLabel,
            'parentKey' => $parentKey,
            'moveOptions' => $moveOptions,
            'projectOptions' => Project::orderBy('title')->get(['id', 'title']),
            // „Strony i nawigacja”: gdzie w menu jest każda strona (znacznik w drzewie, karta w panelu strony).
            'menuPositions' => $menuPositions = \App\Support\PageMenuPositions::forPages($all),
            'selectedMenu' => $selected ? ($menuPositions[$selected->id] ?? []) : [],
            'mainMenuParents' => \App\Models\NavItem::forCurrentSite()->where('location', 'main')->whereNull('parent_id')->orderBy('order')->get(['id', 'label']),
            // Historia w karcie strony: ostatnie wersje treści (pierwsza = bieżąca), z autorem i zmienionymi polami.
            'selectedRevisions' => $selected ? $this->recentRevisions($selected) : [],
            // Linki tej strony: własne sprawdzenie z karty albo jej pozycje z ostatniego skanu całej witryny.
            'linkCheck' => $selected ? \App\Support\PageLinkCheck::last($selected) : null,
            'selectedReviewDue' => $selected && \App\Support\ContentReview::pageDue($selected),
            // Wersja robocza zmian (Workspaces) — ramka w karcie z podglądem, publikacją / zgłoszeniem i odrzuceniem.
            'selectedDraft' => $selected && \Illuminate\Support\Facades\Schema::hasTable('page_drafts')
                ? $selected->draft()->with(['user', 'submittedBy'])->first() : null,
            'personsCount' => $selected && $selected->isAbout()
                ? Page::where('type', 'about_person')->where('parent_id', $selected->id)->count()
                : 0,
        ]);
    }

    /**
     * Przenosi stronę (razem z jej podstronami) do działania: strona zostaje powiązana z działaniem
     * i pojawia się w jego drzewie podstron (zakładka / sekcja / odnośnik). Adres URL strony się nie zmienia.
     */
    public function moveToProject(Request $request, Page $page): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'project_display' => ['required', Rule::in(array_keys(Page::PROJECT_DISPLAYS))],
            'parent_page_id' => ['nullable', 'integer', 'exists:pages,id'],
            'hide_from_menu' => ['sometimes', 'boolean'],
        ]);

        $project = Project::findOrFail($data['project_id']);
        $moved = $this->attachPagesToProject(collect([$page]), $project, $data['project_display'], $data['parent_page_id'] ?? null, $request->boolean('hide_from_menu'));

        if ($moved === 0) {
            return redirect()->back()->with('error', 'Tej strony nie można przenieść do działania (strona systemowa albo wskazano niewłaściwą stronę nadrzędną).');
        }

        return redirect()->route('admin.podstrony.index', ['wybrana' => $page->id])
            ->with('status', "Przeniesiono stronę „{$page->title}” do działania „{$project->title}”.");
    }

    /**
     * Wspólna logika przenoszenia stron do działania (pojedyncza i zbiorcza).
     *
     * @return int liczba przeniesionych stron
     */
    private function attachPagesToProject($pages, Project $project, string $display, ?int $parentPageId, bool $hideFromMenu): int
    {
        $parent = $parentPageId ? Page::find($parentPageId) : null;
        $moved = 0;

        foreach ($pages as $page) {
            if ($page->is_system || $page->is_locked) {
                continue;
            }
            // Strona nadrzędna musi należeć do działania i nie może być samą stroną ani jej potomkiem.
            if ($parent && ($parent->id === $page->id || $parent->project_id !== $project->id || in_array($parent->id, $this->descendantIds(Page::all()->groupBy('parent_id'), $page->id), true))) {
                continue;
            }

            // Bez wskazanej strony nadrzędnej: zostaje dotychczasowa, o ile już leży w tym projekcie (nie rozrywamy drzewa).
            $keepParent = ! $parent && $page->parent_id && Page::whereKey($page->parent_id)->where('project_id', $project->id)->exists();

            $page->forceFill([
                'project_id' => $project->id,
                'project_display' => $display,
                'parent_id' => $parent ? $parent->id : ($keepParent ? $page->parent_id : null),
            ]);
            if ($hideFromMenu) {
                $page->show_in_menu = false;
            }
            $page->save();

            if ($hideFromMenu) {
                // Pozycje menu głównego prowadzące do tej strony zostają ukryte (można je przywrócić w Menu).
                \App\Models\NavItem::where('location', 'main')
                    ->whereIn('url', ['/'.$page->slug, $page->publicUrl()])
                    ->update(['is_active' => false]);
            }
            $moved++;
        }

        return $moved;
    }

    /** @return int[] identyfikatory wszystkich potomków strony (z zabezpieczeniem przed cyklem). */
    private function descendantIds($byParent, int $id, array $seen = []): array
    {
        $ids = [];
        foreach ($byParent->get($id, collect()) as $child) {
            if (in_array($child->id, $seen, true)) {
                continue;
            }
            $ids[] = $child->id;
            $ids = array_merge($ids, $this->descendantIds($byParent, $child->id, array_merge($seen, [$id, $child->id])));
        }

        return $ids;
    }

    /** Przekierowanie po akcji z widoku drzewa — zachowuje wybraną stronę; poza drzewem zwykły indeks. */
    private function indexRedirect(?int $fallbackSelected = null): \Illuminate\Http\RedirectResponse
    {
        $selected = request()->input('wybrana', $fallbackSelected);

        return redirect()->route('admin.podstrony.index', filled($selected) ? ['wybrana' => $selected] : []);
    }

    /** „Na koniec rodzeństwa” — więcej niż podstron ma którakolwiek strona (tę samą liczbę wysyła skrypt drzewa). */
    private const LAST_POSITION = 100000;

    /**
     * Ułożenie strony w drzewie: ustawia ją pod wskazanym rodzicem na wskazanej pozycji
     * (0 = pierwsza, LAST_POSITION = ostatnia) i przenumerowuje rodzeństwo kolejnymi
     * wartościami `order`. Woła je skrypt drzewa (przeciąganie, Alt+Shift+strzałki, menu
     * kontekstowe — odpowiedź JSON) oraz zwykłe formularze „Wyżej / Niżej” w panelu
     * szczegółów i w tabeli podstron (przekierowanie z komunikatem).
     */
    public function reorder(Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $json = $request->expectsJson();
        $fail = fn (string $message, int $code) => $json
            ? response()->json(['ok' => false, 'message' => $message], $code)
            : $this->indexRedirect()->with('error', $message);

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'id' => ['required', 'integer'],
            'parent_id' => ['nullable', 'integer'],
            'position' => ['required', 'integer', 'min:0', 'max:'.self::LAST_POSITION],
        ]);
        if ($validator->fails()) {
            return $fail($validator->errors()->first(), 422);
        }

        $page = $this->treeQuery()->find((int) $request->input('id'));
        if (! $page) {
            return $fail('Nie znaleziono strony.', 404);
        }
        if ($page->is_locked && ! $request->user()->isAdmin()) {
            return $fail("Strona „{$page->title}” jest zablokowana do edycji przez administratora.", 403);
        }

        $parentId = (int) $request->input('parent_id', 0) ?: null;
        if ($parentId) {
            $parent = $this->treeQuery()->find($parentId);
            if (! $parent) {
                return $fail('Wybrana strona nadrzędna nie istnieje.', 422);
            }
            if ($parent->id === $page->id || $parent->ancestors()->contains('id', $page->id)) {
                return $fail('Nie można przenieść strony do niej samej ani do jej podstrony.', 422);
            }
        }

        if ($denied = $this->placementDenied($parentId)) {
            return $fail($denied, 403);
        }

        [$at, $of] = $this->placePage($page, $parentId, (int) $request->input('position'));
        $message = "Przeniesiono stronę „{$page->title}” na pozycję {$at} z {$of}.";

        if ($json) {
            session()->flash('status', $message);

            return response()->json(['ok' => true, 'message' => $message]);
        }

        return $this->indexRedirect($page->id)->with('status', $message);
    }

    /**
     * Redaktor z przypisanymi gałęziami (grupa albo osoba) nie może wynieść strony poza nie: na poziom główny
     * ani pod stronę spoza swoich gałęzi. Zwraca komunikat błędu albo null, gdy miejsce jest dozwolone.
     */
    private function placementDenied(?int $parentId): ?string
    {
        $allowed = request()->user()?->allowedPageIds();
        if ($allowed === null || ($parentId && in_array($parentId, $allowed, true))) {
            return null;
        }

        return 'Masz dostęp tylko do swoich gałęzi stron — stronę możesz umieścić wyłącznie wewnątrz nich.';
    }

    /** Strony należące do drzewa bieżącej witryny (osoby mają własny moduł i nie są częścią drzewa). */
    private function treeQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return Page::forCurrentSite()->where('type', '!=', 'about_person');
    }

    /**
     * Rodzeństwo w zapisanej kolejności: podstrony tej samej strony nadrzędnej, a na najwyższym
     * poziomie — strony tego samego działania (albo bez działania). Tak grupuje je drzewo
     * w panelu („Podstrony działań”) i tak porządkuje je strona działania.
     */
    private function siblingsQuery(?int $parentId, ?int $projectId): \Illuminate\Database\Eloquent\Builder
    {
        return $this->treeQuery()
            ->when($parentId,
                fn ($q) => $q->where('parent_id', $parentId),
                fn ($q) => $q->whereNull('parent_id')->when($projectId, fn ($q) => $q->where('project_id', $projectId), fn ($q) => $q->whereNull('project_id')))
            ->orderBy('order')->orderBy('title');
    }

    /**
     * Ustawia stronę pod wskazanym rodzicem na wskazanej pozycji wśród rodzeństwa (0 = pierwsza,
     * za duża liczba = ostatnia) i przenumerowuje rodzeństwo kolejnymi wartościami `order`.
     *
     * @return array{int, int} pozycja strony po zmianie (od 1) i liczba stron w rodzeństwie
     */
    private function placePage(Page $page, ?int $parentId, int $position): array
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($page, $parentId, $position) {
            $siblings = $this->siblingsQuery($parentId, $page->project_id)
                ->where('id', '!=', $page->id)
                ->pluck('id')->all();

            $index = min(max($position, 0), count($siblings));
            array_splice($siblings, $index, 0, [$page->id]);

            if ((int) $page->parent_id !== (int) $parentId) {
                $page->update(['parent_id' => $parentId]);
            }

            foreach ($siblings as $i => $id) {
                Page::whereKey($id)->where('order', '!=', $i)->update(['order' => $i]);
            }

            return [$index + 1, count($siblings)];
        });
    }

    /**
     * Przenosi stronę w inne miejsce drzewa (zmiana strony nadrzędnej) bez zmiany adresu URL strony.
     * Strona trafia na koniec (domyślnie) albo na początek nowego rodzeństwa, które dostaje kolejne numery.
     */
    public function move(Request $request, Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $data = $request->validate([
            'parent_id' => ['nullable', 'integer'],
            'position' => ['nullable', Rule::in(['start', 'end'])],
        ]);
        $parentId = $data['parent_id'] ?? null;
        $parent = null;

        if ($parentId) {
            $parent = $this->treeQuery()->find($parentId);
            if (! $parent) {
                return $this->indexRedirect($page->id)->with('error', 'Wybrana strona nadrzędna nie istnieje.');
            }
            if ($parent->id === $page->id || $parent->ancestors()->contains('id', $page->id)) {
                return $this->indexRedirect($page->id)->with('error', 'Nie można przenieść strony do niej samej ani do jej podstrony.');
            }
        }

        if ($denied = $this->placementDenied($parent?->id)) {
            return $this->indexRedirect($page->id)->with('error', $denied);
        }

        $atStart = ($data['position'] ?? 'end') === 'start';
        $this->placePage($page, $parent?->id, $atStart ? 0 : self::LAST_POSITION);

        // Przeniesienie z mapy zależności (rekomendacja dla strony bez wejścia) wraca na mapę.
        if ($request->input('wroc') === 'mapa') {
            return redirect()->route('admin.podstrony.mapa')->with('status', "Strona „{$page->title}” jest teraz podstroną innej strony.");
        }

        $where = $parent ? "pod stronę „{$parent->title}”" : 'na poziom główny';

        return redirect()->route('admin.podstrony.index', ['wybrana' => $page->id])
            ->with('status', "Strona „{$page->title}” została przeniesiona {$where} (na ".($atStart ? 'początek' : 'koniec').').');
    }

    /** Eksport listy stron do CSV. */
    public function export()
    {
        $pages = Page::orderBy('order')->orderBy('title')
            ->get(['id', 'title', 'slug', 'type', 'order', 'is_published', 'is_system', 'content_image', 'content_image_alt']);

        $rows = [['ID', 'Tytuł', 'Slug', 'Typ', 'Kolejność', 'Status', 'Ma zdjęcie', 'Alt zdjęcia']];
        foreach ($pages as $page) {
            $status = $page->is_published ? 'Opublikowana' : 'Szkic';
            $rows[] = [
                $page->id,
                $page->title,
                '/' . $page->slug,
                Page::types()[$page->type] ?? $page->type,
                $page->order,
                $status,
                filled($page->content_image) ? 'Tak' : 'Nie',
                $page->content_image_alt ?? '',
            ];
        }

        $csv = collect($rows)->map(fn ($r) => implode(';', array_map(fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"', $r)))->implode("\n");

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="strony-' . now()->format('Y-m-d') . '.csv"',
        ]);
    }

    /** Lista osób (about_person) — widok tabelaryczny. */
    public function persons(Request $request)
    {
        $search = $request->query('q', '');
        $dept   = $request->query('dept', '');

        $persons = Page::with('parent')
            ->where('type', 'about_person')
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->when($dept !== '', fn ($q) => $q->whereJsonContains('person_department', $dept))
            ->orderBy('order')
            ->orderBy('title')
            ->paginate(50)
            ->withQueryString();

        $departments = Page::where('type', 'about_person')
            ->whereNotNull('person_department')
            ->pluck('person_department')
            ->flatten()
            ->unique()
            ->sort()
            ->values();

        return view('admin.pages.persons', [
            'persons'     => $persons,
            'q'           => $search,
            'dept'        => $dept,
            'departments' => $departments,
        ]);
    }

    /** Kreator scalania dwóch stron about_person. */
    public function showMergePerson(Page $page, Request $request)
    {
        abort_if($page->type !== 'about_person', 404);

        $targetId = (int) $request->query('with', 0);
        $target   = $targetId ? Page::where('type', 'about_person')->where('id', '!=', $page->id)->find($targetId) : null;

        $candidates = Page::where('type', 'about_person')
            ->where('id', '!=', $page->id)
            ->orderBy('title')
            ->get(['id', 'title', 'person_role', 'parent_id']);

        return view('admin.pages.persons-merge', compact('page', 'target', 'candidates'));
    }

    /** Wykonuje scalanie: przenosi wybrane pola do $page i usuwa duplikat. */
    public function performMergePerson(Page $page, Request $request)
    {
        abort_if($page->type !== 'about_person', 404);

        $target = Page::where('type', 'about_person')
            ->where('id', '!=', $page->id)
            ->findOrFail($request->input('target_id'));

        $fields = [
            'title', 'person_role', 'person_bio', 'person_email',
            'person_phone', 'person_member_label', 'person_social',
            'person_department', 'content', 'content_image', 'content_image_alt',
        ];

        $updates = [];
        foreach ($fields as $field) {
            $keep = $request->input("keep.{$field}", 'base');
            if ($keep === 'target') {
                $updates[$field] = $target->{$field};
            }
        }

        if ($request->boolean('is_featured')) {
            $updates['is_featured'] = true;
            Page::where('type', 'about_person')
                ->where('parent_id', $page->parent_id)
                ->where('id', '!=', $page->id)
                ->update(['is_featured' => false]);
        } else {
            $updates['is_featured'] = false;
        }

        if (! empty($updates)) {
            $page->update($updates);
        }

        $targetTitle = $target->title;
        $target->delete();

        return redirect()->route('admin.osoby.index')
            ->with('status', 'Scalono: "' . $targetTitle . '" zostala polaczona ze strona "' . $page->fresh()->title . '".');
    }

    /** Raport stron i newsów bez alt-tekstów zdjęć. */
    public function missingAltReport()
    {
        $newsNoAlt = \App\Models\News::whereNotNull('image_url')
            ->where('image_url', '!=', '')
            ->where(fn ($q) => $q->whereNull('image_alt')->orWhere('image_alt', ''))
            ->orderByDesc('published_at')
            ->get(['id', 'title', 'slug', 'image_url', 'published_at']);

        $pagesNoAlt = Page::where(fn ($q) =>
                $q->whereNotNull('content_image')->where('content_image', '!=', '')
            )
            ->where(fn ($q) => $q->whereNull('content_image_alt')->orWhere('content_image_alt', ''))
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'content_image', 'content_image_alt']);

        return view('admin.reports.missing-alt', compact('newsNoAlt', 'pagesNoAlt'));
    }

    /** Wyświetla formularz tworzenia nowej podstrony. */
    public function create(Request $request)
    {
        $page = new Page;
        if ($request->filled('project_id') && Project::whereKey($request->query('project_id'))->exists()) {
            $page->project_id = (int) $request->query('project_id');
            $page->project_display = array_key_exists((string) $request->query('project_display'), Page::PROJECT_DISPLAYS)
                ? $request->query('project_display') : 'tab';
        }
        if (array_key_exists((string) $request->query('type'), Page::types())) {
            $page->type = $request->query('type');
            $page->title = match ($request->query('type')) {
                'contact' => 'Kontakt',
                'contact_book' => 'Nasze numery telefonów', // adres: /nasze-numery-telefonow
                default => null,
            };
        }
        if ($request->filled('parent_id') && Page::whereKey($request->query('parent_id'))->exists()) {
            $page->parent_id = (int) $request->query('parent_id');
        }

        // Krótki kreator (domyślnie przy edytorze blokowym): tytuł, typ, miejsce w serwisie, układ startowy — reszta
        // ustawień po utworzeniu. Pełny formularz: ?pelny=1, ?klasyczny=1 albo typ podany w adresie (np. Kontakt).
        $blockFirst = ! $request->boolean('klasyczny') && $request->user()->prefersBlockEditor();
        if ($blockFirst && ! $request->boolean('pelny') && ! $request->filled('type')) {
            $allowed = $request->user()->allowedPageIds();
            $blocked = SiteSetting::current()->blocked_options['page_types'] ?? [];

            return view('admin.pages.create-quick', [
                'page' => $page,
                'typeOptions' => collect(Page::types())
                    ->reject(fn ($label, $type) => in_array($type, $blocked, true) || in_array($type, Page::NON_CONTENT_TYPES, true)
                        || (! PageTypeFields::hasFreeContent(new Page(['type' => $type])) && $type !== 'intro') || $type === 'about_person')
                    ->all(),
                'parentOptions' => Page::query()->when($allowed !== null, fn ($q) => $q->whereIn('id', $allowed))->orderBy('title')->get(['id', 'title', 'parent_id']),
                'topLevelAllowed' => $allowed === null,
            ]);
        }

        return view('admin.pages.form', [
            'page' => $page,
            'isPersonForm' => false,
            'parentOptions' => Page::orderBy('title')->get(),
            'projectOptions' => Project::orderBy('title')->get(),
            'partnerOptions' => \App\Models\Partner::forCurrentSite()->orderBy('order')->orderBy('name')->get(),
            // Domyślny edytor blokowy: nowa strona bez pola treści, po zapisie otwiera się w edytorze blokowym (?klasyczny=1 — formularz).
            'blockFirst' => $blockFirst,
        ]);
    }

    /** Wyświetla formularz tworzenia nowej osoby (moduł Osoby). */
    public function createPerson()
    {
        $page = new Page;
        $page->type = 'about_person';

        return view('admin.pages.person-form', [
            'page' => $page,
            'parentOptions' => Page::where('type', 'about')->orderBy('title')->get(),
        ]);
    }

    /** Zapisuje nową podstronę z unikalnym slugiem. */
    public function store(Request $request)
    {
        // Krótki kreator (create-quick): wybór „Szkic” / „Opublikuj od razu” zamiast przełącznika i przycisku wersji roboczej.
        if ($request->has('publish')) {
            $request->merge($request->input('publish') === 'now' ? ['is_published' => 1, 'draft' => 0] : ['is_published' => 0, 'draft' => 1]);
        }
        $data = $this->validated($request);

        // Redaktor z zakresem stron może dodawać nowe strony tylko wewnątrz swoich działów.
        if (($allowedPages = $request->user()->allowedPageIds()) !== null && ! in_array((int) ($data['parent_id'] ?? 0), $allowedPages, true)) {
            abort(403, 'Możesz dodawać strony tylko w działach przypisanych do Twojej grupy — wybierz stronę nadrzędną z Twojego działu.');
        }
        $data['slug'] = $data['type'] === 'about_person'
            ? $this->personSlug($data['title'], $data['parent_id'] ?? null)
            : $this->uniqueSlug($data['slug'] !== '' ? $data['slug'] : $data['title']);

        $page = Page::create($this->withoutMissingColumns($data));
        $notice = $this->saveContactSettings($request, $page);

        if ($page->isAbout() && $request->has('team')) {
            $this->syncTeamPersons($page, $request->input('team', []));
        }

        $route = $page->isAboutPerson() ? 'admin.osoby.index' : 'admin.podstrony.index';

        // Formularz „najpierw ustawienia, treść w edytorze blokowym”: strona z treścią otwiera się od razu w edytorze blokowym.
        if ($request->boolean('block_first') && $request->user()->prefersBlockEditor()
            && PageTypeFields::hasFreeContent($page) && ! in_array($page->type, Page::NON_CONTENT_TYPES, true)) {
            $layout = $this->applyStartLayout($request, $page);

            return redirect()->route('admin.podstrony.bloki.edit', $page)
                ->with('status', 'Strona „' . $page->title . '” została utworzona' . ($request->boolean('draft') ? ' jako wersja robocza' : '')
                    . ($layout ? ' z układem „' . $layout . '” — podmień teksty zastępcze w edytorze blokowym.' : ' — dodaj treść w edytorze blokowym.') . $notice);
        }

        // „Intro” z krótkiego kreatora: nie ma treści do edytora blokowego — od razu formularz z ustawieniami ekranu.
        if ($request->boolean('block_first') && $page->isIntro()) {
            return redirect()->route('admin.podstrony.edit', $page)
                ->with('status', 'Strona „' . $page->title . '” została utworzona' . ($request->boolean('draft') ? ' jako wersja robocza' : '') . ' — ustaw obie połowy ekranu w sekcji „Intro”.' . $notice);
        }

        return redirect()->route($route)
            ->with('status', $page->isAboutPerson() ? 'Osoba „' . $page->title . '” została dodana.' : 'Strona „' . $page->title . '” została utworzona' . ($request->boolean('draft') ? ' jako wersja robocza.' : '.') . $notice . ContentA11yChecker::saveNotice($page->content))
            ->with('reload_url', $page->publicUrl());
    }

    /**
     * Układ startowy nowej strony (formularz „najpierw ustawienia”): wzorzec edytora blokowego (`wzor:klucz`)
     * albo zapisany szablon stron (`szablon:ID`) staje się blokami strony, zanim otworzy się edytor blokowy.
     * Szablon z klasycznego edytora (sam HTML) trafia jako blok „Własny HTML”. Zwraca nazwę układu albo null.
     */
    private function applyStartLayout(Request $request, Page $page): ?string
    {
        $choice = (string) $request->input('start_layout', '');
        if (! preg_match('/^(wzor:[a-z0-9-]{1,60}|szablon:\d{1,10})$/', $choice)) {
            return null;
        }
        [$kind, $ref] = explode(':', $choice, 2);

        if ($kind === 'wzor') {
            $pattern = \App\Support\BlockPatterns::find($ref);
            [$name, $blocks, $meta] = $pattern ? [$pattern['title'], $pattern['blocks'], null] : [null, [], null];
        } else {
            $template = \App\Models\ContentTemplate::where('type', 'page')->find((int) $ref);
            $data = (array) ($template?->data ?? []);
            $blocks = is_array($data['blocks'] ?? null) ? $data['blocks']
                : (trim((string) ($data['content'] ?? '')) !== '' ? [['type' => 'html', 'attrs' => ['html' => (string) $data['content']]]] : []);
            [$name, $meta] = [$template?->name, $data['meta_description'] ?? null];
        }

        $blocks = \App\Support\EditorPermissions::enforceBlockTypes(
            \App\Support\BlockRenderer::normalize($blocks), [], \App\Support\EditorPermissions::allowedBlockTypes($request->user())
        );
        if (! $name || ! $blocks) {
            return null;
        }

        $attributes = ['blocks' => $blocks, 'content' => \App\Support\BlockRenderer::render($blocks)];
        if (is_string($meta) && trim($meta) !== '' && blank($page->meta_description)) {
            $attributes['meta_description'] = mb_substr(trim($meta), 0, 500);
        }
        $page->updateFromBlockEditor($attributes);

        return $name;
    }

    /** Do czasu migracji (nowe kolumny) zapis strony nie może padać — pomijamy kolumny, których jeszcze nie ma w bazie. */
    private function withoutMissingColumns(array $data): array
    {
        foreach (['about_sections_hidden', 'metka_author', 'published_by_id'] as $column) {
            if (array_key_exists($column, $data) && ! \Illuminate\Support\Facades\Schema::hasColumn('pages', $column)) {
                unset($data[$column]);
            }
        }

        return $data;
    }

    /** Strona typu „Kontakt” zapisuje swoje opcje w ustawieniach witryny; zwraca komunikat o powiadomieniu (jeśli było). */
    private function saveContactSettings(Request $request, Page $page): string
    {
        return $page->type === 'contact' ? \App\Support\ContactSettings::save($request) : '';
    }

    /** Wyświetla formularz edycji podstrony (zablokowaną stronę może edytować tylko admin). */
    public function edit(Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }
        // Strona techniczna modułu: bez formularza ustawień, tylko treść w edytorze blokowym.
        if (\App\Support\TechnicalPages::isTechnical($page)) {
            return redirect()->route('admin.podstrony.bloki.edit', $page)
                ->with('status', 'To strona techniczna modułu: edytujesz tylko jej treść. Publikacji i ustawień nie da się zmienić.');
        }

        // Domyślny edytor blokowy (Mój profil) — tylko strony ze swobodną treścią; ?klasyczny=1 wymusza formularz.
        if (! request()->boolean('klasyczny') && auth()->user()->prefersBlockEditor()
            && PageTypeFields::hasFreeContent($page)) {
            return redirect()->route('admin.podstrony.bloki.edit', $page);
        }

        if ($page->isAboutPerson()) {
            return view('admin.pages.person-form', [
                'page' => $page,
                'parentOptions' => Page::where('type', 'about')->orderBy('title')->get(),
            ]);
        }

        return view('admin.pages.form', [
            'page' => $page,
            'isPersonForm' => false,
            'parentOptions' => Page::where('id', '!=', $page->id)->orderBy('title')->get(),
            'projectOptions' => Project::orderBy('title')->get(),
            'partnerOptions' => \App\Models\Partner::forCurrentSite()->orderBy('order')->orderBy('name')->get(),
        ]);
    }

    /**
     * „Przenieś typ menu na podstrony”: kopiuje styl nawigacji tej strony (boczne drzewo, akordeon, zakładki…)
     * na wszystkie jej podstrony, także zagnieżdżone. Nic poza stylem nie zmienia.
     */
    public function copyNavStyleToChildren(Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $style = array_key_exists((string) $page->side_nav_style, Page::SIDE_NAV_STYLES) ? $page->side_nav_style : 'sidebar';
        $ids = [];
        $level = [$page->id];
        for ($depth = 0; $depth < 10 && $level !== []; $depth++) {
            $level = Page::forCurrentSite()->whereIn('parent_id', $level)->pluck('id')->all();
            $ids = array_merge($ids, $level);
        }

        if ($ids !== []) {
            Page::whereIn('id', $ids)->update(['side_nav_style' => $style]);
        }

        return back()->with('status', $ids === []
            ? 'Ta strona nie ma podstron.'
            : 'Styl menu („'.Page::SIDE_NAV_STYLES[$style].'”) przeniesiono na '.count($ids).' '.(count($ids) === 1 ? 'podstronę' : 'podstron').'.');
    }

    /** Kolumny strony przenoszone przez „Przenieś ustawienia na podstrony”. */
    private const CONFIG_FIELDS = ['show_side_nav', 'side_nav_style', 'page_template', 'show_gallery', 'hide_in_sitemap', 'tiles_enabled', 'tiles_content_position', 'content_image_width'];

    /** Klucze `layout_data` (ustawienia wyglądu) przenoszone razem z kolumnami. */
    private const CONFIG_LAYOUT_KEYS = ['hide_attachments', 'hide_meta'];

    /**
     * „Przenieś ustawienia na podstrony”: kopiuje konfigurację wyglądu tej strony (menu boczne, szablon, galeria,
     * kafelki, ukrywanie plików i metadanych) na wszystkie jej podstrony, także zagnieżdżone. Treści, adresów,
     * widoczności i dostępu nie rusza.
     */
    public function copySettingsToChildren(Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $ids = [];
        $level = [$page->id];
        for ($depth = 0; $depth < 10 && $level !== []; $depth++) {
            $level = Page::forCurrentSite()->whereIn('parent_id', $level)->pluck('id')->all();
            $ids = array_merge($ids, $level);
        }

        if ($ids === []) {
            return back()->with('status', 'Ta strona nie ma podstron.');
        }

        $columns = array_values(array_filter(self::CONFIG_FIELDS, fn ($f) => \Illuminate\Support\Facades\Schema::hasColumn('pages', $f)));
        $values = collect($columns)->mapWithKeys(fn ($f) => [$f => $page->getAttribute($f)])->all();
        $layout = Arr::only((array) $page->layout_data, self::CONFIG_LAYOUT_KEYS);

        foreach (Page::forCurrentSite()->whereIn('id', $ids)->get() as $child) {
            $merged = Arr::except((array) $child->layout_data, self::CONFIG_LAYOUT_KEYS) + $layout;
            $child->forceFill($values + ['layout_data' => $merged ?: null])->save();
        }

        return back()->with('status', 'Ustawienia wyglądu przeniesiono na '.count($ids).' '.(count($ids) === 1 ? 'podstronę' : 'podstron').'.');
    }

    /** Zapisuje zmiany podstrony z walidacją i blokowaniem dostępu do zablokowanych stron. */
    public function update(Request $request, Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $data = $this->validated($request, $page);

        // Treść w blokach: formularz klasyczny jej nie zmienia (edycja tylko w edytorze blokowym).
        if ($page->hasLockedBlockContent()) {
            unset($data['content']);
        }

        if ($data['type'] === 'about_person') {
            $titleChanged  = Str::slug($data['title']) !== Str::slug($page->title);
            $parentChanged = (int) ($data['parent_id'] ?? 0) !== (int) $page->parent_id;
            $data['slug']  = ($titleChanged || $parentChanged)
                ? $this->personSlug($data['title'], $data['parent_id'] ?? null, $page->id)
                : $page->slug;
        } else {
            $data['slug'] = $this->uniqueSlug($data['slug'] !== '' ? $data['slug'] : $data['title'], $page->id);
        }

        $page->update($this->withoutMissingColumns($data));
        $notice = $this->saveContactSettings($request, $page);

        if ($page->isAbout() && $request->has('team')) {
            $this->syncTeamPersons($page, $request->input('team', []));
        }

        $route = $page->isAboutPerson() ? 'admin.osoby.index' : 'admin.podstrony.index';
        // „Zapisz” (stay=1) zostaje w edytorze; „Zapisz i zamknij” wraca do listy.
        $target = ($request->boolean('stay') || $request->boolean('draft')) ? redirect()->route('admin.podstrony.edit', [$page, 'klasyczny' => 1]) : redirect()->route($route);

        return $target
            ->with('status', $page->isAboutPerson() ? 'Osoba „' . $page->title . '" została zaktualizowana.' : ($request->boolean('draft') ? 'Zapisano wersję roboczą — strona nie jest opublikowana.' : 'Strona została zaktualizowana.') . $notice . ContentA11yChecker::saveNotice($page->content))
            ->with('reload_url', $page->publicUrl());
    }

    /** Usuwa podstronę (stron systemowych nie można usunąć). */
    public function destroy(Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        if ($page->is_system) {
            return redirect()->route('admin.podstrony.index')->with('error', 'Strony systemowej nie można usunąć.');
        }

        $title = $page->title;
        $isPerson = $page->isAboutPerson();
        $parentId = $page->parent_id;
        $page->delete();

        if ($isPerson) {
            return redirect()->route('admin.osoby.index')->with('status', 'Usunięto „' . $title . '”.');
        }

        // Z widoku drzewa wracamy do strony nadrzędnej usuniętej strony.
        return redirect()->route('admin.podstrony.index', (request()->filled('wybrana') && $parentId ? ['wybrana' => $parentId] : []))
            ->with('status', 'Usunięto „' . $title . '”.');
    }

    /** Przełącza widoczność podstrony (publikuj / ukryj). */
    public function toggleVisibility(Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $page->update(['is_published' => ! $page->is_published]);

        $message = $page->is_published
            ? "Strona „{$page->title}” została opublikowana."
            : "Strona „{$page->title}” została ukryta.";

        return $this->indexRedirect()->with('status', $message);
    }

    /** Przełącza wyróżnienie podstrony. */
    public function toggleFeatured(Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $page->update(['is_featured' => ! $page->is_featured]);

        $message = $page->is_featured
            ? "Strona „{$page->title}” została wyróżniona."
            : "Usunięto wyróżnienie strony „{$page->title}”.";

        return $this->indexRedirect()->with('status', $message);
    }

    /** Przełącza tryb wyłączenia podstrony (wyłącz / włącz ponownie). */
    public function toggleDisabled(Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $page->update(['is_disabled' => ! $page->is_disabled]);

        // Wyłączenie dotyczy też wszystkich podstron (dziedziczone) — mówimy o tym wprost.
        $descendants = $page->is_disabled ? count($this->descendantIds(Page::query()->get(['id', 'parent_id'])->groupBy('parent_id'), $page->id)) : 0;

        $message = $page->is_disabled
            ? "Strona „{$page->title}” została wyłączona".($descendants > 0 ? ' wraz z podstronami (' . $descendants . ').' : '.')
            : "Strona „{$page->title}” została ponownie włączona (podstrony wyłączone osobno pozostają wyłączone).";

        return $this->indexRedirect()->with('status', $message);
    }

    /** Zmienia kolejność wyświetlania podstrony w menu/liście. */
    public function updateOrder(Request $request, Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $data = $request->validate([
            'order' => ['required', 'integer', 'min:0'],
        ]);

        $page->update(['order' => $data['order']]);

        return $this->indexRedirect()->with('status', "Zmieniono kolejność strony „{$page->title}”.");
    }

    /** Wykonuje zbiorczą operację (publikuj / cofnij / kosz) na zaznaczonych podstronach. */
    public function bulk(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:publish,unpublish,disable,enable,feature,unfeature,trash,restore,move_to_project,nav_style'],
            'nav_style' => ['required_if:action,nav_style', 'nullable', Rule::in(array_keys(Page::SIDE_NAV_STYLES))],
            'project_id' => ['required_if:action,move_to_project', 'nullable', 'integer', 'exists:projects,id'],
            'project_display' => ['nullable', Rule::in(array_keys(Page::PROJECT_DISPLAYS))],
            'hide_from_menu' => ['sometimes', 'boolean'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer'],
        ]);

        // „Przywróć z kosza" działa na miękko usuniętych stronach — pozostałe
        // operacje na aktywnych. Filtr is_system chroni strony systemowe.
        $query = $data['action'] === 'restore'
            ? Page::onlyTrashed()->whereIn('id', $data['ids'])
            : Page::whereIn('id', $data['ids']);

        $pages = $query->where('is_system', false)
            // Strony techniczne modułów są poza operacjami zbiorczymi (publikacja, przeniesienie, usunięcie).
            ->whereNotIn('id', \App\Support\TechnicalPages::ids() ?: [0])
            ->get();

        if ($pages->isEmpty()) {
            return redirect()->back()->with('error', 'Nie znaleziono stron do przetworzenia.');
        }

        $count = $pages->count();
        $ids = $pages->pluck('id');

        if ($data['action'] === 'move_to_project') {
            $project = Project::findOrFail($data['project_id']);
            $moved = $this->attachPagesToProject($pages, $project, $data['project_display'] ?? 'tab', null, $request->boolean('hide_from_menu'));

            return redirect()->back()->with($moved ? 'status' : 'error', $moved
                ? "Przeniesiono do działania „{$project->title}” stron: {$moved}."
                : 'Nie przeniesiono żadnej strony (strony systemowe są pomijane).');
        }

        if ($data['action'] === 'nav_style') {
            // Styl menu (boczne drzewo, akordeon, zakładki…) na zaznaczonych stronach; pomijamy zablokowane (is_locked).
            $n = $pages->reject(fn (Page $p) => $p->is_locked)->each(fn (Page $p) => $p->update(['side_nav_style' => $data['nav_style']]))->count();

            return redirect()->back()->with($n ? 'status' : 'error', $n
                ? 'Zmieniono styl menu („'.Page::SIDE_NAV_STYLES[$data['nav_style']].'”) na '.$n.' '.($n === 1 ? 'stronie' : 'stronach').'.'
                : 'Nie zmieniono stylu menu — wybrane strony są zablokowane.');
        }

        match ($data['action']) {
            'publish'   => Page::whereIn('id', $ids)->update(['is_published' => true]),
            'unpublish' => Page::whereIn('id', $ids)->update(['is_published' => false]),
            'disable'   => Page::whereIn('id', $ids)->update(['is_disabled' => true]),
            'enable'    => Page::whereIn('id', $ids)->update(['is_disabled' => false]),
            'feature'   => Page::whereIn('id', $ids)->update(['is_featured' => true]),
            'unfeature' => Page::whereIn('id', $ids)->update(['is_featured' => false]),
            'trash'     => $pages->each->delete(),
            'restore'   => Page::onlyTrashed()->whereIn('id', $ids)->restore(),
        };

        $message = match ($data['action']) {
            'publish'   => "Opublikowano stron: {$count}.",
            'unpublish' => "Cofnięto publikację stron: {$count}.",
            'disable'   => "Oznaczono jako niedostępne stron: {$count}.",
            'enable'    => "Przywrócono dostępność stron: {$count}.",
            'feature'   => "Wyróżniono stron: {$count}.",
            'unfeature' => "Cofnięto wyróżnienie stron: {$count}.",
            'trash'     => "Przeniesiono do kosza stron: {$count}.",
            'restore'   => "Przywrócono z kosza stron: {$count}.",
            default     => '',
        };

        return redirect()->back()->with('status', $message);
    }

    /** Przodkowie strony od najwyższego poziomu (do paska gałęzi). */
    private function rootlineOf(\Illuminate\Support\Collection $all, Page $page): \Illuminate\Support\Collection
    {
        $line = collect();
        $seen = [];
        for ($node = $page; $node && $node->parent_id && ! in_array($node->parent_id, $seen, true); ) {
            $seen[] = $node->parent_id;
            $node = $all->firstWhere('id', $node->parent_id);
            if ($node) {
                $line->prepend($node);
            }
        }

        return $line;
    }

    /** Pola wersji w języku redakcji (do „Historii” w karcie strony). */
    private const REVISION_FIELD_LABELS = [
        'title' => 'tytuł', 'slug' => 'adres', 'content' => 'treść', 'meta_title' => 'tytuł SEO', 'meta_description' => 'opis SEO',
    ];

    /**
     * Ostatnie wersje strony do karty: kto, kiedy i które pola zmienił względem poprzedniej wersji.
     *
     * @return array<int, array{id:int, at:\Illuminate\Support\Carbon, user:string, changed:array<int,string>, current:bool}>
     */
    private function recentRevisions(Page $page, int $limit = 5): array
    {
        $revs = $page->revisions()->reorder()->latest()->orderByDesc('id')->with('user')->take($limit + 1)->get()->values();
        $out = [];
        foreach ($revs->take($limit) as $i => $rev) {
            $older = $revs->get($i + 1);
            $changed = $older
                ? collect(self::REVISION_FIELD_LABELS)->filter(fn ($l, $f) => ($rev->data[$f] ?? null) !== ($older->data[$f] ?? null))->values()->all()
                : ($i === $revs->count() - 1 ? ['utworzenie strony'] : []);
            $out[] = ['id' => $rev->id, 'at' => $rev->created_at, 'user' => $rev->user?->name ?? '—', 'changed' => $changed, 'current' => $i === 0];
        }

        return $out;
    }

    /**
     * Schowek drzewa stron: „Kopiuj” + „Wklej” — kopia strony (bez podstron) jako szkic w wybranym miejscu drzewa:
     * pod stroną nadrzędną `parent_id` (puste = poziom główny) na pozycji `position`.
     */
    public function pasteCopy(Request $request, Page $page)
    {
        abort_unless($this->treeQuery()->whereKey($page->id)->exists(), 404);
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $data = $request->validate([
            'parent_id' => ['nullable', 'integer'],
            'position' => ['required', 'integer', 'min:0', 'max:'.self::LAST_POSITION],
        ]);
        $parentId = (int) ($data['parent_id'] ?? 0) ?: null;
        $parent = $parentId ? $this->treeQuery()->find($parentId) : null;
        if ($parentId && ! $parent) {
            return $this->indexRedirect()->with('error', 'Wybrana strona nadrzędna nie istnieje.');
        }
        if ($denied = $this->placementDenied($parentId)) {
            return $this->indexRedirect($page->id)->with('error', $denied);
        }

        $withChildren = $request->boolean('z_podstronami');
        // Podstrony zbieramy przed utworzeniem kopii — wklejenie do własnej podstrony nie zapętla kopiowania.
        $tree = $withChildren ? $this->subtreeOf($page) : [];
        if (count($tree) > self::MAX_TREE_COPY) {
            return $this->indexRedirect($page->id)->with('error', 'Gałąź ma więcej niż '.self::MAX_TREE_COPY.' podstron — skopiuj ją w częściach.');
        }

        $clone = \Illuminate\Support\Facades\DB::transaction(function () use ($page, $parentId, $parent, $tree) {
            $clone = $this->draftCopy($page, $parentId, "{$page->title} (kopia)");
            if ($parent) {
                $clone->project_id = $parent->project_id;
                $clone->save();
            }
            $map = [$page->id => $clone->id];
            $copies = [$clone];
            foreach ($tree as $child) {               // rodzice zawsze przed dziećmi (kolejność przejścia)
                $copy = $this->draftCopy($child, $map[$child->parent_id], $child->title, $clone->project_id);
                $map[$child->id] = $copy->id;
                $copies[] = $copy;
            }
            // Skróty wskazujące stronę z kopiowanej gałęzi prowadzą do jej kopii (nie do oryginału).
            foreach ($copies as $copy) {
                $target = (int) (($copy->type_data ?? [])['target_page_id'] ?? 0);
                if ($copy->isShortcut() && isset($map[$target])) {
                    $copy->type_data = ['target_page_id' => $map[$target]] + (array) $copy->type_data;
                    $copy->save();
                }
            }

            return $clone;
        });

        [$at, $of] = $this->placePage($clone, $parentId, (int) $data['position']);
        $children = count($tree);

        return redirect()->route('admin.podstrony.index', ['wybrana' => $clone->id])
            ->with('status', "Wklejono kopię strony „{$page->title}” jako szkic „{$clone->title}” (pozycja {$at} z {$of}). "
                .($withChildren ? "Skopiowano też podstrony: {$children} (jako szkice)." : 'Podstrony nie są kopiowane.'));
    }

    /**
     * „Duplikuj z podstronami” (Deep Clone): cała gałąź — strona i podstrony w głąb — jako szkice z nowymi slugami,
     * tuż za oryginałem. Kopiuje treść, bloki, ustawienia i ETR (draftCopy), galerię i załączniki (z plikami),
     * a skróty wewnątrz gałęzi kierują do kopii. Opcjonalnie podmienia tekst w tytułach (np. 2026 → 2027).
     * Wszystko w jednej transakcji — błąd w środku nie zostawia połowy drzewa.
     */
    public function duplicateBranch(Request $request, Page $page)
    {
        abort_unless($this->treeQuery()->whereKey($page->id)->exists(), 404);
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }
        $data = $request->validate([
            'zamien_z' => ['nullable', 'string', 'max:120'],
            'zamien_na' => ['nullable', 'string', 'max:120', 'required_with:zamien_z'],
        ], ['zamien_na.required_with' => 'Podaj tekst, którym zastąpić „:values”.']);
        $from = (string) ($data['zamien_z'] ?? '');
        $to = (string) ($data['zamien_na'] ?? '');
        $rename = fn (?string $text) => $text === null ? null : ($from !== '' ? str_replace($from, $to, $text) : $text);

        $tree = $this->subtreeOf($page);
        if (count($tree) > self::MAX_TREE_COPY) {
            return $this->indexRedirect($page->id)->with('error', 'Gałąź ma więcej niż '.self::MAX_TREE_COPY.' podstron — skopiuj ją w częściach.');
        }

        $parentId = $page->parent_id ? (int) $page->parent_id : null;
        $clone = \Illuminate\Support\Facades\DB::transaction(function () use ($page, $parentId, $tree, $rename, $from) {
            $rootTitle = $rename($page->title);
            $rootTitle = ($from !== '' && $rootTitle !== $page->title) ? $rootTitle : "{$rootTitle} (kopia)";
            $map = [];
            $copies = [];
            foreach ([$page, ...$tree] as $source) {      // rodzic zawsze przed dziećmi
                $copy = $source->is($page)
                    ? $this->draftCopy($page, $parentId, $rootTitle)
                    : $this->draftCopy($source, $map[$source->parent_id], $rename($source->title));
                if (filled($source->nav_title) && $from !== '') {
                    $copy->nav_title = $rename($source->nav_title);
                    $copy->save();
                }
                $this->copyPageFiles($source, $copy);
                $map[$source->id] = $copy->id;
                $copies[] = $copy;
            }
            foreach ($copies as $copy) {
                $target = (int) (($copy->type_data ?? [])['target_page_id'] ?? 0);
                if ($copy->isShortcut() && isset($map[$target])) {
                    $copy->type_data = ['target_page_id' => $map[$target]] + (array) $copy->type_data;
                    $copy->save();
                }
            }

            return $copies[0];
        });

        $siblings = $this->siblingsQuery($parentId, $page->project_id)->where('id', '!=', $clone->id)->pluck('id')->all();
        $position = array_search($page->id, $siblings, true);
        [$at, $of] = $this->placePage($clone, $parentId, $position === false ? self::LAST_POSITION : $position + 1);

        return redirect()->route('admin.podstrony.index', ['wybrana' => $clone->id])
            ->with('status', "Zduplikowano gałąź „{$page->title}” jako szkic „{$clone->title}” (pozycja {$at} z {$of}) razem z podstronami: "
                .count($tree).'. Kopie są nieopublikowane — sprawdź je i opublikuj.');
    }

    /** Galeria (zdjęcia z plikami) i załączniki strony przechodzą na kopię; pliki są kopiowane, nie współdzielone. */
    private function copyPageFiles(Page $source, Page $copy): void
    {
        foreach ($source->images()->get() as $image) {
            $new = $copy->images()->create($image->only(['alt', 'caption', 'title', 'text', 'button_label', 'button_url', 'order']));
            $image->getFirstMedia('image')?->copy($new, 'image');
        }
        foreach ($source->attachments()->get() as $attachment) {
            $new = $copy->attachments()->create($attachment->only(['label', 'group', 'order']));
            $attachment->getFirstMedia('file')?->copy($new, 'file');
        }
    }

    /** Największa gałąź kopiowana razem z podstronami jednym wklejeniem. */
    private const MAX_TREE_COPY = 200;

    /**
     * Kopia strony jako szkic (bez flagi systemowej i blokady) pod wskazaną stroną nadrzędną, z kolejnością oryginału.
     * Kopiuje treść, bloki i wszystkie ustawienia (kolumny strony, layout_data, type_data) oraz wersję ETR;
     * metryczka publikacji i zgłoszenie do akceptacji zaczynają się od nowa. Galeria i załączniki (pliki)
     * zostają przy oryginale, strony osób też (drzewo ich nie obejmuje — to profile z modułu „Osoby”).
     */
    private function draftCopy(Page $page, ?int $parentId, string $title, ?int $projectId = null): Page
    {
        $copy = $page->replicate(['first_published_at', 'published_by_id', 'reviewed_at']);
        $copy->title = $title;
        $copy->slug = $this->uniqueSlug($title);
        $copy->parent_id = $parentId;
        if (func_num_args() >= 4) {
            $copy->project_id = $projectId;
        }
        $copy->is_published = false;
        $copy->is_system = false;
        $copy->is_locked = false;
        $copy->pending_approval = false;
        $copy->submitted_by_id = null;
        $copy->created_by = auth()->id() ?? $page->created_by;
        $copy->save();

        // Wersja łatwa do czytania (ETR) to wersja tej samej treści — idzie razem z kopią.
        if ($etr = $page->etr()->first()) {
            $copy->etr()->save($etr->replicate());
        }

        return $copy;
    }

    /** @return array<int, Page> wszystkie podstrony (w głąb, rodzic przed dziećmi, w zapisanej kolejności) */
    private function subtreeOf(Page $page): array
    {
        $out = [];
        $walk = function (int $id, int $depth) use (&$walk, &$out) {
            if ($depth > 20) {
                return;
            }
            foreach ($this->treeQuery()->where('parent_id', $id)->orderBy('order')->orderBy('title')->get() as $child) {
                $out[] = $child;
                $walk($child->id, $depth + 1);
            }
        };
        $walk($page->id, 0);

        return $out;
    }

    /** Karta strony: sprawdza linki w treści tej strony (wewnętrzne i zewnętrzne) i wraca do karty z wynikiem. */
    public function checkLinks(Page $page)
    {
        abort_unless($this->treeQuery()->whereKey($page->id)->exists(), 404);
        $result = \App\Support\PageLinkCheck::run($page);
        $n = count($result['broken']);

        return redirect()->to(route('admin.podstrony.index', ['wybrana' => $page->id]).'#linki-strony')
            ->with($n ? 'error' : 'status', $n
                ? "Sprawdzono linki: {$result['checked']}. Nie działa: {$n}."
                : "Sprawdzono linki: {$result['checked']}. Wszystkie działają.");
    }

    /** Klonuje podstronę jako szkic (bez flagi systemowej i blokady). */
    public function clone(Page $page)
    {
        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $clone = $page->replicate();
        $clone->title = "{$page->title} (kopia)";
        $clone->slug = $this->uniqueSlug($clone->title);
        $clone->is_published = false;
        $clone->is_system = false;
        $clone->is_locked = false;
        $clone->save();

        return redirect()->route('admin.podstrony.edit', [$clone, 'klasyczny' => 1])->with('status', "Strona została sklonowana jako „{$clone->title}”. Jest zapisana jako szkic.");
    }

    /**
     * Kopiuje stronę do innej witryny sieci (np. sub-witryny): kopia trafia tam jako szkic, bez strony nadrzędnej,
     * powiązania z działaniem i flagi globalnej, z unikalnym slugiem (slugi stron są unikalne globalnie).
     * Załączniki i galeria nie są kopiowane (zostają przy oryginale); obrazy w treści działają, bo to ten sam adres pliku.
     */
    public function copyToSite(Request $request, Page $page)
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($response = $this->denyIfLocked($page)) {
            return $response;
        }

        $target = $this->copyTargetSite($request, $page);
        if ($target instanceof \Illuminate\Http\RedirectResponse) {
            return $target;
        }

        $copy = $page->replicate();
        $copy->site_id = $target->id;
        $copy->parent_id = null;
        $copy->project_id = null;
        $copy->slug = $this->uniqueSlug($page->title);
        $copy->is_published = false;
        $copy->is_system = false;
        $copy->is_locked = false;
        if (array_key_exists('is_global', $copy->getAttributes())) {
            $copy->is_global = false;
        }
        $copy->save();

        $name = $this->siteLabel($target);

        return back()->with('status', "Skopiowano stronę „{$page->title}” do witryny „{$name}” jako szkic (adres: /{$copy->slug}). Przełącz się na tę witrynę, żeby ją dopracować i opublikować.");
    }

    /**
     * Zablokowanej treści nie mogą edytować osoby inne niż administrator.
     * Zwraca przekierowanie z komunikatem, gdy dostęp trzeba odmówić.
     */
    private function denyIfLocked(Page $page): ?\Illuminate\Http\RedirectResponse
    {
        if ($page->is_locked && ! request()->user()->isAdmin()) {
            return redirect()->route('admin.podstrony.index')
                ->with('error', "Strona „{$page->title}” została zablokowana do edycji przez administratora.");
        }

        return null;
    }

    private function validated(Request $request, ?Page $page = null): array
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'exists:pages,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'project_display' => ['nullable', Rule::in(array_keys(Page::PROJECT_DISPLAYS))],
            'title' => ['required', 'string', 'max:255'],
            'nav_title' => ['nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'content' => ['nullable', 'string'],
            'content_image' => ['nullable', 'string', 'max:1000'],
            'content_image_file' => ['nullable', 'image', 'max:8192'],
            'content_image_alt' => ['nullable', 'string', 'max:255'],
            'content_image_width' => ['nullable', 'string', 'max:30'],
            'remove_content_image' => ['sometimes', 'boolean'],
            'order' => ['nullable', 'integer', 'min:0'],
            'unpublish_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'expiry_action' => ['nullable', 'in:archive,notice'],
            'disabled_message' => ['nullable', 'string', 'max:2000'],
            'wip_mode' => ['nullable', Rule::in(array_keys(Page::WIP_MODES))],
            'wip_message' => ['nullable', 'string', 'max:2000'],
            'type' => [
                'required',
                Rule::in(array_keys(Page::types())),
                // Wartość już zapisana na tej stronie pozostaje dozwolona, choćby
                // została zablokowana później dla całej instalacji.
                Rule::notIn(array_diff(SiteSetting::current()->blocked_options['page_types'] ?? [], [$page?->type])),
            ],
            'page_template' => [
                'nullable', Rule::in(array_keys(Page::TEMPLATES)),
                // Szablon ukryty w Ustawieniach → Moduły nie może być wybrany; strona, która już go ma, może go zachować.
                Rule::notIn(array_diff(SiteSetting::current()->blocked_options['page_templates'] ?? [], [$page?->page_template])),
            ],
            // Ustawienia szablonu „Strona działu".
            'layout_data' => ['nullable', 'array'],
            'layout_data.news_category_id' => ['nullable', 'integer', 'exists:news_categories,id'],
            'layout_data.news_count' => ['nullable', 'integer', 'min:0', 'max:13'],
            'layout_data.slider' => ['nullable', 'boolean'],
            'layout_data.hero_slider_id' => ['nullable', 'integer'],
            'layout_data.hide_meta' => ['nullable', 'boolean'],
            'layout_data.hide_attachments' => ['nullable', 'boolean'],
            'layout_data.icon' => ['nullable', 'string', 'max:60', 'regex:/^(mi-|fa-|bi-)?[a-z0-9 _-]+$/i'],
            // Metryczka: pokaż/ukryj na tej stronie (inherit = wg ustawień serwisu), podmiot publikujący.
            'layout_data.metka' => ['nullable', Rule::in(['inherit', 'show', 'hide'])],
            'layout_data.metka_entity' => ['nullable', 'boolean'],
            'layout_data.documents_hide_bip' => ['nullable', 'boolean'],
            'layout_data.documents_more_url' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/)#'],
            'layout_data.documents_more_label' => ['nullable', 'string', 'max:80'],
            'metka_author' => ['nullable', 'string', 'max:160'],
            'published_by_id' => ['nullable', 'integer', 'exists:users,id'],
            'layout_data.source' => ['nullable', Rule::in(['news', 'blog'])],
            'layout_data.newsletter' => ['nullable', 'boolean'],
            'layout_data.newsletter_title' => ['nullable', 'string', 'max:120'],
            'layout_data.newsletter_text' => ['nullable', 'string', 'max:400'],
            'layout_data.newsletter_button' => ['nullable', 'string', 'max:60'],
            // Ustawienia dziedziczone przez podstrony (Page::INHERITED_SETTINGS): baner sekcji, kontakt opiekuna działu.
            'layout_data.banner_image' => ['nullable', 'string', 'max:1000', 'regex:~^(https?://|/)~i'],
            'layout_data.banner_alt' => ['nullable', 'string', 'max:255'],
            'layout_data.banner_off' => ['nullable', 'boolean'],
            'layout_data.contact_name' => ['nullable', 'string', 'max:120'],
            'layout_data.contact_role' => ['nullable', 'string', 'max:120'],
            'layout_data.contact_email' => ['nullable', 'email', 'max:190'],
            'layout_data.contact_phone' => ['nullable', 'string', 'max:40'],
            'layout_data.contact_off' => ['nullable', 'boolean'],
            'access_mode' => ['nullable', Rule::in(array_keys(Page::ACCESS_MODES))],
            'access_password' => ['nullable', 'string', 'max:255'],
            'access_level' => ['nullable', Rule::in(array_keys(Page::ACCESS_LEVELS))],
            'access_password_level' => ['nullable', 'string', 'max:255'],
            'access_group_ids' => ['sometimes', 'array'],
            'access_group_ids.*' => ['integer', 'exists:user_groups,id'],
            'hub_hero' => ['nullable', 'string', 'max:1000'],
            'hub_hero_file' => ['nullable', 'image', 'max:4096'],
            'hub_intro' => ['nullable', 'string', 'max:2000'],
            'hub_links' => ['nullable', 'array'],
            'hub_links.*.label' => ['nullable', 'string', 'max:120'],
            'hub_links.*.url' => ['nullable', 'string', 'max:500'],
            'hub_links.*.description' => ['nullable', 'string', 'max:255'],
            'hub_links.*.icon' => ['nullable', 'string', 'max:100'],
            'hub_links.*.color' => ['nullable', 'string', 'max:20'],
            'hub_links.*.cta_label' => ['nullable', 'string', 'max:80'],
            'hub_links.*.image' => ['nullable', 'string', 'max:1000'],
            'tiles' => ['nullable', 'array'],
            'tiles.*.label' => ['nullable', 'string', 'max:120'],
            'tiles.*.url' => ['nullable', 'string', 'max:500'],
            'tiles.*.icon' => ['nullable', 'string', 'max:100'],
            'tiles.*.image' => ['nullable', 'string', 'max:1000'],
            'tiles.*.color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tiles.*.cols' => ['nullable', 'integer', 'in:1,2,3'],
            'tiles.*.is_negative' => ['nullable', 'boolean'],
            'tiles.*.strip' => ['nullable', 'boolean'],
            'about_timeline.*.url2' => ['nullable', 'string', 'max:255'],
            'about_timeline.*.label2' => ['nullable', 'string', 'max:120'],
            'about_timeline.*.url3' => ['nullable', 'string', 'max:255'],
            'about_timeline.*.label3' => ['nullable', 'string', 'max:120'],
            'team' => ['nullable', 'array'],
            'team.*.id' => ['nullable', 'integer', 'exists:pages,id'],
            'team.*.name' => ['nullable', 'string', 'max:120'],
            'team.*.name_genitive' => ['nullable', 'string', 'max:80'],
            'team.*.role' => ['nullable', 'string', 'max:120'],
            'team.*.member_label' => ['nullable', 'string', 'max:60'],
            'team.*.bio' => ['nullable', 'string', 'max:500'],
            'team.*.content_image' => ['nullable', 'string', 'max:1000'],
            'team.*.phone' => ['nullable', 'string', 'max:60'],
            'team.*.email' => ['nullable', 'email', 'max:255'],
            'team.*.facebook' => ['nullable', 'string', 'max:500'],
            'team.*.instagram' => ['nullable', 'string', 'max:500'],
            'team.*.linkedin' => ['nullable', 'string', 'max:500'],
            'team.*.website' => ['nullable', 'string', 'max:500'],
            'team.*.is_published' => ['sometimes', 'boolean'],
            // „O organizacji”: misja, data statystyk, dane rejestrowe przy dokumentach.
            'bip_move_url' => ['nullable', 'url', 'max:255'],
            'bip_move_note' => ['nullable', 'string', 'max:2000'],
            'is_featured' => ['nullable', 'boolean'],
            'founder_image' => ['nullable', 'string', 'max:1000'],
            'founder_image_file' => ['nullable', 'image', 'max:8192'],
            'remove_founder_image' => ['nullable', 'boolean'],
            'founder_image_alt' => ['nullable', 'string', 'max:255'],
            'founder_quote' => ['nullable', 'string', 'max:2000'],
            'person_phone' => ['nullable', 'string', 'max:60'],
            'person_role' => ['nullable', 'string', 'max:255'],
            'person_bio' => ['nullable', 'string', 'max:10000'],
            'person_email' => ['nullable', 'email', 'max:255'],
            'person_social' => ['nullable', 'array'],
            'person_social.facebook' => ['nullable', 'string', 'max:500'],
            'person_social.instagram' => ['nullable', 'string', 'max:500'],
            'person_social.linkedin' => ['nullable', 'string', 'max:500'],
            'person_social.website' => ['nullable', 'string', 'max:500'],
            'person_member_label' => ['nullable', 'string', 'max:60'],
            'person_name_genitive' => ['nullable', 'string', 'max:80'],
            'person_department' => ['nullable', 'array'],
            'person_department.*' => ['string', 'max:120'],
            'type_data' => ['nullable', 'array'],
            // Pola `type_data.*` deklarują klasy typów (app/PageTypes/Types) — scalone w rejestrze;
            // pola typów z własnymi kolumnami (wydarzenie, harmonogram, FAQ…) — PageTypeFields.
        ] + PageTypeRegistry::rules() + PageTypeFields::allColumnRules());

        $data['parent_id'] = $data['parent_id'] ?: null;
        $data['project_id'] = ($data['project_id'] ?? null) ?: null;
        $data['project_display'] = $data['project_id'] ? ($data['project_display'] ?? 'link') : 'link';
        $data['slug'] = trim($data['slug'] ?? '');
        // „Zapisz wersję roboczą” (draft=1) zapisuje bez publikacji, niezależnie od przełącznika.
        $data['is_published'] = $request->boolean('draft') ? false : $request->boolean('is_published');
        $data['publish_at'] = $request->filled('publish_at') ? $request->input('publish_at') : null;
        // „Zdejmij z publikacji” — content:unpublish-due wyłącza publikację po terminie.
        $data['unpublish_at'] = $request->filled('unpublish_at') ? $request->input('unpublish_at') : null;
        // Data ważności i akcja po niej (HasExpiry) — kolumny dochodzą z migracją.
        if (Page::hasExpiryDateColumn() && $request->has('expiry_action')) {
            $data['expires_at'] = $request->filled('expires_at') ? $request->input('expires_at') : null;
            $data['expiry_action'] = $request->input('expiry_action') === 'notice' ? 'notice' : 'archive';
        } else {
            unset($data['expires_at'], $data['expiry_action']);
        }
        $data['is_archived'] = $request->boolean('is_archived');
        $data['metka_author'] = trim((string) ($data['metka_author'] ?? '')) ?: null;
        // Osobę publikującą zapisuje system; wskazać ją może tylko konto wspólne (np. strona@…).
        if (! $request->filled('published_by_id') || ! SiteSetting::current()->isMetkaSharedAccount($request->user())) {
            unset($data['published_by_id']);
        }
        $data['show_in_menu'] = $request->boolean('show_in_menu');
        $data['hide_in_sitemap'] = $request->boolean('hide_in_sitemap');
        // Tytuł w nawigacji i „Ukryj w menu” (kolumny z migracji 2026_11_20_140000 — bez niej pomijamy).
        if (Page::hasNavigationColumns()) {
            $data['nav_title'] = trim((string) ($data['nav_title'] ?? '')) ?: null;
            $data['hide_in_menu'] = $request->boolean('hide_in_menu');
        } else {
            unset($data['nav_title']);
        }
        if (isset($data['layout_data']) && is_array($data['layout_data'])) {
            $data['layout_data'] = Page::normalizeInheritedLayout($data['layout_data']);
        }
        $data['show_side_nav'] = $request->boolean('show_side_nav');
        $data['side_nav_style'] = array_key_exists((string) $request->input('side_nav_style'), Page::SIDE_NAV_STYLES)
            ? $request->input('side_nav_style')
            : 'sidebar';
        // Styl ukryty w Ustawienia → Moduły nie przejdzie — zostaje bieżący styl strony albo domyślny.
        if (in_array($data['side_nav_style'], SiteSetting::current()->blockedOptionsExcept('side_nav_styles', $page?->side_nav_style), true)) {
            $data['side_nav_style'] = $page?->side_nav_style ?: 'sidebar';
        }
        $data['is_system'] = $request->boolean('is_system');
        $data['show_gallery'] = $request->boolean('show_gallery');
        // Dane typu (oferta, poradnik, słownik, studium) tylko dla tych typów —
        // po zmianie typu na inny nie zostawiamy osieroconego JSON-a.
        $data['type_data'] = in_array($data['type'] ?? null, Page::typeDataTypes(), true)
            ? ($data['type_data'] ?? [])
            : null;
        // Flagę „zablokuj do edycji” może ustawiać/zdejmować wyłącznie administrator.
        // Dla pozostałych nie dotykamy jej (przy tworzeniu = false, przy edycji zachowana).
        if ($request->user()->isAdmin()) {
            $data['is_locked'] = $request->boolean('is_locked');
            // „Podstrona globalna” — do czasu migracji kolumny nie ma, więc zapis jej pomija.
            if (\Illuminate\Support\Facades\Schema::hasColumn('pages', 'is_global')) {
                $data['is_global'] = $request->boolean('is_global');
            }
        }
        $data['order'] = $data['order'] ?? 0;

        // Availability controls: "disable page" and "under construction" mode.
        $data['is_disabled'] = $request->boolean('is_disabled');
        $data['disabled_message'] = trim((string) ($data['disabled_message'] ?? '')) ?: null;
        $data['wip_mode'] = $data['wip_mode'] ?? null;
        // A message without a mode selected would never surface — drop it.
        $data['wip_message'] = $data['wip_mode']
            ? (trim((string) ($data['wip_message'] ?? '')) ?: null)
            : null;

        // Pola typów z własnymi kolumnami (wydarzenie, harmonogram, FAQ, poprzednik, marka):
        // porządkuje bieżący typ, czyści pozostałe — wspólne z edytorem blokowym.
        $data = PageTypeFields::apply($data['type'], $data, $request->all());

        // „O organizacji”: kolumny sekcji porządkuje PageTypeFields (wspólnie z edytorem blokowym); poza typem są czyszczone.
        // (about_faq_visible poza typem zostaje: kolumna ma wartość domyślną i nie przyjmuje null)
        $data = $data['type'] === 'about'
            ? array_merge($data, PageTypeFields::aboutColumns($data, $request->all()), ['about_team' => null])
            : array_merge($data, array_fill_keys([...array_diff(PageTypeFields::ABOUT_COLUMNS, ['about_faq_visible']), 'about_team'], null));

        // Bip-Move: komunikat o przeniesieniu do BIP; poza typem czyścimy pola.
        if ($data['type'] !== 'bip_move') {
            $data['bip_move_url'] = null;
            $data['bip_move_note'] = null;
        } else {
            $data['bip_move_url'] = trim((string) ($data['bip_move_url'] ?? '')) ?: null;
            $data['bip_move_note'] = trim((string) ($data['bip_move_note'] ?? '')) ?: null;
        }

        // Wewnętrzna: tryb dostępu + hasło. Puste hasło przy edycji = bez zmian
        // (usuwamy klucz, by nie nadpisać). Poza tym typem czyścimy dostęp.
        $newPassword = trim((string) ($data['access_password'] ?? ''));
        unset($data['access_password']);

        if (in_array($data['type'], ['internal', 'internal_hub'], true)) {
            $data['access_mode'] = $data['access_mode'] ?? 'password';

            if ($data['access_mode'] === 'microsoft') {
                $data['access_password'] = null; // logowanie zamiast hasła
            } elseif ($newPassword !== '') {
                $data['access_password'] = \Illuminate\Support\Facades\Hash::make($newPassword);
            }
            // password puste przy edycji → klucz nieobecny → hasło bez zmian.
        } else {
            $data['access_mode'] = null;
            $data['access_password'] = null;
        }

        // Poziom dostępu strony (poza typami wewnętrznymi, które mają własny tryb powyżej).
        if (! in_array($data['type'], ['internal', 'internal_hub', 'brand_assets'], true)) {
            $level = $data['access_level'] ?? null;
            $data['access_level'] = ($level && $level !== 'inherit') ? $level : null;
            $levelPassword = trim((string) ($data['access_password_level'] ?? ''));
            if ($data['access_level'] === 'password') {
                if ($levelPassword !== '') {
                    $data['access_password'] = \Illuminate\Support\Facades\Hash::make($levelPassword);
                } elseif ($existing = $request->route('page')) {
                    // Puste pole przy edycji = hasło bez zmian (o ile było ustawione).
                    if (filled($existing->access_password)) {
                        unset($data['access_password']);
                    } else {
                        $data['access_level'] = null; // brak hasła = brak blokady (nie zamykamy przez pomyłkę)
                    }
                } else {
                    $data['access_level'] = null;
                }
            } else {
                $data['access_password'] = null;
            }
            $data['access_group_ids'] = $data['access_level'] === 'groups'
                ? (array_values(array_map('intval', $data['access_group_ids'] ?? [])) ?: null)
                : null;
        } else {
            $data['access_level'] = null;
            $data['access_group_ids'] = null;
        }
        unset($data['access_password_level']);

        // Panel współpracownika: hero (wgrany plik ma pierwszeństwo nad URL),
        // wstęp i kafelki linków. Poza tym subtypem czyścimy pola.
        if ($data['type'] === 'internal_hub') {
            if ($request->hasFile('hub_hero_file')) {
                $data['hub_hero'] = \Illuminate\Support\Facades\Storage::disk('public')->url(
                    $request->file('hub_hero_file')->store('panel', 'public')
                );
            } else {
                $data['hub_hero'] = trim((string) ($data['hub_hero'] ?? '')) ?: null;
            }
            $data['hub_intro'] = trim((string) ($data['hub_intro'] ?? '')) ?: null;
            $data['hub_links'] = $this->compactRows($request->input('hub_links', []), ['label', 'url', 'description', 'icon', 'color', 'cta_label', 'image']);
            if (\Illuminate\Support\Facades\Schema::hasColumn('pages', 'hub_tiles_enabled')) {
                $data['hub_tiles_enabled'] = $request->boolean('hub_tiles_enabled');
            }
        } else {
            $data['hub_hero'] = null;
            $data['hub_intro'] = null;
            $data['hub_links'] = null;
        }

        // Siatka kafelków (tiles_grid): zapisz kafelki z pełnymi polami stylu.
        $data['tiles_content_position'] = $request->input('tiles_content_position') === 'below' ? 'below' : null;
        $data['tiles_enabled'] = $request->boolean('tiles_enabled') || $data['type'] === 'tiles_grid';
        {
            $rawTiles = $request->input('tiles', []);
            $tiles = [];
            foreach ((array) $rawTiles as $row) {
                // Wiersz-nagłówek sekcji kafelków.
                if (filled($row['heading'] ?? null)) {
                    $tiles[] = ['heading' => trim((string) $row['heading'])];
                    continue;
                }
                $label = trim((string) ($row['label'] ?? ''));
                $url   = trim((string) ($row['url'] ?? ''));
                if ($label === '' && $url === '') continue;
                $tiles[] = [
                    'label'       => $label,
                    'url'         => $url,
                    'icon'        => trim((string) ($row['icon'] ?? 'bi-lightning')),
                    'image'       => filled($row['image'] ?? null) ? trim($row['image']) : null,
                    'color'       => filled($row['color'] ?? null) ? trim($row['color']) : null,
                    'is_negative' => (bool) ($row['is_negative'] ?? false),
                    'cols'        => (int) ($row['cols'] ?? 1),
                    'strip'       => (bool) ($row['strip'] ?? false),
                ];
            }
            $data['tiles'] = $tiles ?: null;
        }

        unset($data['hub_hero_file']);

        // Zdjęcie w treści: wgrany plik ma pierwszeństwo nad URL; checkbox usuwa.
        if ($request->hasFile('content_image_file')) {
            $data['content_image'] = \Illuminate\Support\Facades\Storage::disk('public')->url(
                $request->file('content_image_file')->store('pages', 'public')
            );
        } elseif ($request->boolean('remove_content_image')) {
            $data['content_image'] = null;
        } else {
            $data['content_image'] = trim((string) ($data['content_image'] ?? '')) ?: null;
        }
        $data['content_image_alt'] = trim((string) ($data['content_image_alt'] ?? '')) ?: null;
        $data['content_image_width'] = trim((string) ($data['content_image_width'] ?? '')) ?: null;
        unset($data['content_image_file'], $data['remove_content_image']);

        // Zdjęcie fundatora (osobna fotografia na sekcję O organizacji).
        if ($request->hasFile('founder_image_file')) {
            $data['founder_image'] = \Illuminate\Support\Facades\Storage::disk('public')->url(
                $request->file('founder_image_file')->store('pages', 'public')
            );
        } elseif ($request->boolean('remove_founder_image')) {
            $data['founder_image'] = null;
        } else {
            $data['founder_image'] = trim((string) ($data['founder_image'] ?? '')) ?: null;
        }
        $data['founder_image_alt'] = trim((string) ($data['founder_image_alt'] ?? '')) ?: null;
        unset($data['founder_image_file'], $data['remove_founder_image']);

        // Współpraca: treść sekcji (cooperation_data) normalizuje PageTypeFields — wspólnie z edytorem blokowym.
        $data['cooperation_data'] = $data['type'] === 'wspolpraca'
            ? PageTypeFields::cooperationData((array) $request->input('cooperation_data', []))
            : null;

        if ($data['type'] === 'about_person') {
            $data['is_featured'] = ! empty($data['is_featured']);
            $data['founder_quote'] = trim((string) ($data['founder_quote'] ?? '')) ?: null;
            $data['person_phone'] = trim((string) ($data['person_phone'] ?? '')) ?: null;
            $data['person_role'] = trim((string) ($data['person_role'] ?? '')) ?: null;
            $data['person_bio'] = trim((string) ($data['person_bio'] ?? '')) ?: null;
            $data['person_email'] = trim((string) ($data['person_email'] ?? '')) ?: null;
            $social = array_map('trim', array_filter((array) ($data['person_social'] ?? [])));
            $data['person_social'] = array_filter($social) ?: null;
            $data['person_member_label'] = trim((string) ($data['person_member_label'] ?? '')) ?: null;
            $data['person_name_genitive'] = trim((string) ($data['person_name_genitive'] ?? '')) ?: null;
            $departments = array_values(array_filter(array_map('trim', (array) ($data['person_department'] ?? []))));
            $data['person_department'] = $departments ?: null;
        } else {
            $data['person_phone'] = null;
            $data['person_role'] = null;
            $data['person_bio'] = null;
            $data['person_email'] = null;
            $data['person_social'] = null;
            $data['person_member_label'] = null;
            $data['person_name_genitive'] = null;
            $data['person_department'] = null;
        }

        return $this->applyApprovalWorkflow($data);
    }

    /**
     * Trim a repeater's rows to the given keys and drop any row whose fields are
     * all empty. Returns null when nothing is left, so the JSON column stays clean.
     */
    private function compactRows($rows, array $keys): ?array
    {
        return PageTypeFields::compactRows($rows, $keys);
    }

    private function syncTeamPersons(Page $aboutPage, array $rows): void
    {
        $rows = collect($rows)->filter(fn ($r) => trim($r['name'] ?? '') !== '')->values();
        $keptIds = $rows->pluck('id')->filter()->map('intval')->all();

        $aboutPage->children()
            ->where('type', 'about_person')
            ->whereNotIn('id', $keptIds)
            ->get()
            ->each->delete();

        foreach ($rows as $order => $row) {
            $id = filled($row['id'] ?? '') ? (int) $row['id'] : null;
            $name = trim($row['name'] ?? '');

            $personData = [
                'title'               => $name,
                'type'                => 'about_person',
                'parent_id'           => $aboutPage->id,
                'order'               => $order,
                'is_published'        => ! empty($row['is_published']),
                'show_in_menu'        => false,
                'person_name_genitive' => trim($row['name_genitive'] ?? '') ?: null,
                'person_role'         => trim($row['role'] ?? '') ?: null,
                'person_bio'          => trim($row['bio'] ?? '') ?: null,
                'content_image'       => trim($row['content_image'] ?? '') ?: null,
                'person_phone'        => trim($row['phone'] ?? '') ?: null,
                'person_email'        => trim($row['email'] ?? '') ?: null,
                'person_member_label' => trim($row['member_label'] ?? '') ?: null,
                'person_social'       => array_filter([
                    'facebook'  => trim($row['facebook'] ?? ''),
                    'instagram' => trim($row['instagram'] ?? ''),
                    'linkedin'  => trim($row['linkedin'] ?? ''),
                    'website'   => trim($row['website'] ?? ''),
                ]) ?: null,
            ];

            if ($id) {
                $person = Page::where('id', $id)->where('parent_id', $aboutPage->id)->first();
                if ($person) {
                    if (Str::slug($person->title) !== Str::slug($name)) {
                        $personData['slug'] = $this->personSlug($name, $aboutPage->id, $person->id);
                    }
                    $person->update($personData);
                }
            } else {
                $personData['slug'] = $this->personSlug($name, $aboutPage->id);
                Page::create($personData);
            }
        }
    }

    private function personSlug(string $title, ?int $parentId, ?int $ignoreId = null): string
    {
        $personPart = Str::slug($title ?: 'osoba');
        $parent = $parentId ? Page::find($parentId) : null;
        $prefix = $parent ? $parent->slug . '/osoba' : 'osoba';
        $base = "{$prefix}/{$personPart}";
        $slug = $base;
        $suffix = 2;

        $isTaken = fn ($c) => Page::withTrashed()->where('slug', $c)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        while ($isTaken($slug)) {
            $slug = "{$prefix}/{$personPart}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        return \App\Support\UniqueSlug::page($source, $ignoreId);
    }
}
