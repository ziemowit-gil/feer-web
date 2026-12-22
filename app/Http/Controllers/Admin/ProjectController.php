<?php

namespace App\Http\Controllers\Admin;

use App\Services\Content\ContentA11yChecker;
use App\Http\Controllers\Concerns\HandlesContentApproval;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Project;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Panel admin: zarządzanie działaniami z cennikiem, sekcjami własnymi i trybem koordynatora.
 *
 * Metody: index(), create(), store(), edit(), update(), destroy().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class ProjectController extends Controller
{
    use HandlesContentApproval;

    /** Działania, które można wskazać jako nadrzędne (bez samego działania i jego potomków). */
    private function parentOptions(?Project $self)
    {
        $all = Project::forCurrentSite()->orderBy('title')->get(['id', 'title', 'parent_id']);
        if (! $self || ! $self->exists) {
            return $all;
        }
        $exclude = [$self->id];
        do {
            $before = count($exclude);
            foreach ($all as $p) {
                if ($p->parent_id && in_array($p->parent_id, $exclude, true) && ! in_array($p->id, $exclude, true)) {
                    $exclude[] = $p->id;
                }
            }
        } while (count($exclude) > $before);

        return $all->reject(fn ($p) => in_array($p->id, $exclude, true))->values();
    }

    /** Kategorie dostępne dla użytkownika — edytor z grupy ograniczonej do kategorii widzi tylko swoje. */
    private function categoriesForUser()
    {
        $ids = auth()->user()?->allowedProjectCategoryIds();

        return Category::when($ids, fn ($q) => $q->whereIn('id', $ids))->orderBy('order')->orderBy('name')->get();
    }

    /** Drzewo działań (jak drzewo stron): po lewej struktura z poddziałaniami, po prawej szczegóły wybranego projektu. */
    private function tree(Request $request)
    {
        $all = Project::forCurrentSite()->with('category')->orderBy('order')->orderBy('title')->get();
        $byParent = $all->groupBy(fn ($p) => $all->contains('id', $p->parent_id) ? $p->parent_id : 0);
        $selected = $request->filled('wybrana') ? $all->firstWhere('id', (int) $request->query('wybrana')) : null;

        // Przodkowie wybranego (do rozwinięcia gałęzi) — sam wybrany zostaje zwinięty, żeby drzewo nie rosło.
        $openIds = [];
        for ($cur = $selected?->parent_id ? $all->firstWhere('id', $selected->parent_id) : null; $cur; $cur = $cur->parent_id ? $all->firstWhere('id', $cur->parent_id) : null) {
            $openIds[] = $cur->id;
        }

        return view('admin.projects.tree', [
            'byParent' => $byParent,
            'total' => $all->count(),
            'selected' => $selected,
            'openIds' => $openIds,
            'children' => $selected ? $byParent->get($selected->id, collect()) : collect(),
            'parentOptions' => $this->parentOptions($selected),
        ]);
    }

    /**
     * Kopiuje działanie (np. kolejna edycja szkolenia): szkic z wyczyszczonymi datami, etapami i statusem realizacji;
     * zachowuje treść, kategorię, zespół, partnerów, finansowanie, cennik i zdjęcie. Poddziałań nie kopiuje.
     */
    public function duplicate(Project $project)
    {
        $copy = $project->replicate(['slug', 'is_published', 'is_completed', 'completed_at', 'status', 'starts_on', 'ends_on', 'stages', 'pending_approval', 'submitted_by_id', 'created_by']);
        $copy->title = Str::limit($project->title, 240, '').' (kopia)';
        $copy->slug = $this->uniqueSlug($project->slug.'-kopia');
        $copy->is_published = false;
        $copy->is_completed = false;
        $copy->completed_at = null;
        $copy->status = null;
        $copy->starts_on = null;
        $copy->ends_on = null;
        $copy->stages = null;
        $copy->created_by = auth()->id();
        $copy->save();

        $copy->partners()->sync($project->partners()->pluck('partners.id')->all());
        if ($image = $project->getFirstMedia('image')) {
            $image->copy($copy, 'image');
        }

        return redirect()->route('admin.projekty.edit', [$copy, 'klasyczny' => 1])->with('status', 'Utworzono kopię działania (szkic) — ustaw terminy i etapy nowej edycji.');
    }

    /** Opublikuj / cofnij publikację działania z widoku drzewa. */
    public function toggleVisibility(Request $request, Project $project)
    {
        $project->update(['is_published' => ! $project->is_published]);

        return redirect()->route('admin.projekty.index', ['wybrana' => $project->id])
            ->with('status', $project->is_published ? 'Działanie opublikowane.' : 'Cofnięto publikację projektu.');
    }

    /** Przenosi działanie w drzewie (zmiana działania nadrzędnego); bez cykli. */
    public function move(Request $request, Project $project)
    {
        $data = $request->validate(['parent_id' => ['nullable', 'integer', 'exists:projects,id']]);
        $parentId = $data['parent_id'] ?? null;

        if ($parentId && ! $this->parentOptions($project)->contains('id', (int) $parentId)) {
            return redirect()->back()->with('error', 'Działanie nie może trafić do samego siebie ani do własnego poddziałania.');
        }
        $project->update(['parent_id' => $parentId, 'inherit' => $parentId ? $project->inherit : null]);

        return redirect()->route('admin.projekty.index', ['wybrana' => $project->id])->with('status', 'Przeniesiono projekt.');
    }

    /** Wyświetla listę działań z filtrowaniem po statusie i kategorii. */
    public function index(Request $request)
    {
        if ($request->query('widok') !== 'lista' && ! $request->hasAny(['status', 'category', 'sort'])) {
            return $this->tree($request);
        }

        $status = $request->query('status', '');
        $category = $request->query('category', '');
        $sort = $request->query('sort', 'default');

        $projects = Project::forCurrentSite()->with('category')
            ->when($status === 'published', fn ($q) => $q->where('is_published', true))
            ->when($status === 'draft', fn ($q) => $q->where('is_published', false))
            ->when($category !== '', fn ($q) => $q->where('category_id', $category))
            ->when($sort === 'title_asc', fn ($q) => $q->orderBy('title'))
            ->when($sort === 'title_desc', fn ($q) => $q->orderByDesc('title'))
            ->when($sort === 'default', fn ($q) => $q->orderBy('order')->orderBy('title'))
            ->get();

        return view('admin.projects.index', [
            'projects' => $projects,
            'categories' => $this->categoriesForUser(),
            'parentOptions' => $this->parentOptions($project ?? null),
            'status' => $status,
            'category' => $category,
            'sort' => $sort,
        ]);
    }

    /** Wyświetla formularz tworzenia nowego projektu. */
    public function create()
    {
        $newProject = new Project;
        if (request()->filled('parent_id')) {
            $newProject->parent_id = (int) request('parent_id');
        }

        return view('admin.projects.form', [
            'project' => $newProject,
            'categories' => $this->categoriesForUser(),
            'parentOptions' => $this->parentOptions(null),
        ]);
    }

    /** Zapisuje nowe działanie z opcjonalnym zdjęciem. */
    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['slug'] !== '' ? $data['slug'] : $data['title']);

        $project = Project::create($data);
        $project->partners()->sync($request->input('partner_ids', []));

        $this->handleImage($request, $project);

        return redirect()->route('admin.projekty.index')->with('status', ($request->boolean('draft') ? 'Działanie zostało zapisane jako wersja robocza.' : 'Działanie zostało utworzone.') . ContentA11yChecker::saveNotice($project->content));
    }

    /** Wyświetla formularz edycji projektu. */
    public function edit(Project $project)
    {
        // Domyślny edytor blokowy (Mój profil); ?klasyczny=1 wymusza formularz.
        if (! request()->boolean('klasyczny') && auth()->user()->prefersBlockEditor()) {
            return redirect()->route('admin.edytor-blokowy.edit', ['project', $project->id]);
        }

        return view('admin.projects.form', [
            'project' => $project,
            'categories' => $this->categoriesForUser(),
            'parentOptions' => $this->parentOptions($project ?? null),
        ]);
    }

    /** Aktualizuje działanie z opcjonalnym zdjęciem. */
    public function update(Request $request, Project $project)
    {
        $data = $this->validated($request, $project->id);
        $data['slug'] = $this->uniqueSlug($data['slug'] !== '' ? $data['slug'] : $data['title'], $project->id);
        // Treść w blokach: formularz klasyczny jej nie zmienia (edycja tylko w edytorze blokowym).
        if ($project->hasLockedBlockContent()) {
            unset($data['content']);
        }


        $project->update($data);
        $project->partners()->sync($request->input('partner_ids', []));

        $this->handleImage($request, $project);

        // Wersja robocza zostaje w edycji — redaktor zwykle wraca do niej od razu.
        if ($request->boolean('draft')) {
            return redirect()->route('admin.projekty.edit', [$project, 'klasyczny' => 1])->with('status', 'Zapisano wersję roboczą — działanie nie jest opublikowane.');
        }

        return redirect()->route('admin.projekty.index')->with('status', 'Działanie zostało zaktualizowane.' . ContentA11yChecker::saveNotice($project->content));
    }

    /**
     * Ustawia zdjęcie działania z przesłanego pliku albo z wybranej sugestii Unsplash
     * (pobieranej po stronie serwera, z podpisem autora). Plik ma pierwszeństwo.
     */
    private function handleImage(Request $request, Project $project): void
    {
        if ($request->hasFile('image')) {
            $project->addMediaFromRequest('image')->toMediaCollection('image');

            return;
        }

        if (! $request->filled('unsplash_full_url')) {
            return;
        }

        $data = $request->validate([
            'unsplash_full_url' => ['required', 'url'],
            'unsplash_download_location' => ['nullable', 'url'],
            'unsplash_author' => ['nullable', 'string', 'max:255'],
            'unsplash_alt' => ['nullable', 'string', 'max:255'],
        ]);

        // Wytyczne API Unsplash: przy użyciu zdjęcia trzeba „pingnąć" download_location.
        $accessKey = SiteSetting::current()->unsplashAccessKey();
        if ($accessKey && ! empty($data['unsplash_download_location'])) {
            Http::withHeaders(['Authorization' => "Client-ID {$accessKey}"])->get($data['unsplash_download_location']);
        }

        $project->addMediaFromUrl($data['unsplash_full_url'])
            ->usingFileName(Str::random(20).'.jpg')
            ->withCustomProperties(['unsplash_author' => $data['unsplash_author'] ?? null])
            ->toMediaCollection('image');

        if (blank($project->image_alt) && ! blank($data['unsplash_alt'] ?? null)) {
            $project->update(['image_alt' => $data['unsplash_alt']]);
        }
    }

    /** Usuwa projekt. */
    public function destroy(Project $project)
    {
        $project->delete();

        return redirect()->route('admin.projekty.index')->with('status', 'Działanie zostało usunięty.');
    }

    /** Akcje zbiorcze: publish, unpublish, trash. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:publish,unpublish,trash,sections_nav'],
            'sections_nav' => ['nullable', 'in:tabs,sidebar'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer'],
        ]);

        $projects = Project::withTrashed()->whereIn('id', $data['ids'])->get();

        if ($projects->isEmpty()) {
            return back()->with('error', 'Nie znaleziono projektów.');
        }

        $count = $projects->count();

        if ($data['action'] === 'sections_nav') {
            // Nawigacja po sekcjach działań: zakładki, menu boczne albo „jak w ustawieniach” (pusty wybór).
            Project::whereIn('id', $projects->pluck('id'))->update(['sections_nav' => $data['sections_nav'] ?: null]);

            return back()->with('status', 'Zmieniono nawigację po sekcjach działań: '.$count.'.');
        }

        match ($data['action']) {
            'trash'     => $projects->each->delete(),
            'publish'   => Project::whereIn('id', $projects->pluck('id'))->update(['is_published' => true]),
            'unpublish' => Project::whereIn('id', $projects->pluck('id'))->update(['is_published' => false]),
        };

        $message = match ($data['action']) {
            'trash'     => "Przeniesiono do kosza działań: {$count}.",
            'publish'   => "Opublikowano działań: {$count}.",
            'unpublish' => "Cofnięto publikację działań: {$count}.",
        };

        activity('cms')
            ->causedBy(auth()->user())
            ->withProperty('ids', $projects->pluck('id'))
            ->event('bulk_' . ($data['action'] === 'trash' ? 'deleted' : $data['action'] . 'd'))
            ->log("Project bulk_{$data['action']} ({$count})");

        return back()->with('status', $message);
    }

    private function validated(Request $request, ?int $selfId = null): array
    {
        // Poddziałanie dziedziczące kategorię: uzupełniamy ją z działania nadrzędnego, zanim zadziała walidacja.
        if ($request->filled('parent_id') && in_array('category', (array) $request->input('inherit', []), true) && ! $request->filled('category_id')) {
            $request->merge(['category_id' => Project::withoutGlobalScopes()->whereKey($request->input('parent_id'))->value('category_id')]);
        }

        $data = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Project::STATUSES))],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'stages' => ['nullable', 'array', 'max:30'],
            'stages.*.title' => ['nullable', 'string', 'max:160'],
            'stages.*.from' => ['nullable', 'date'],
            'stages.*.to' => ['nullable', 'date'],
            'stages.*.state' => ['nullable', Rule::in(array_keys(Project::STAGE_STATES))],
            'stages.*.text' => ['nullable', 'string', 'max:600'],
            'team' => ['nullable', 'array', 'max:40'],
            'team.*.name' => ['nullable', 'string', 'max:120'],
            'team.*.role' => ['nullable', 'string', 'max:160'],
            'team.*.text' => ['nullable', 'string', 'max:400'],
            'funding.sources' => ['nullable', 'array', 'max:20'],
            'funding.sources.*.name' => ['nullable', 'string', 'max:160'],
            'funding.sources.*.text' => ['nullable', 'string', 'max:400'],
            'funding.sources.*.url' => ['nullable', 'string', 'max:2048', 'regex:~^(https?://|/)~i'],
            'funding.budget' => ['nullable', 'string', 'max:80'],
            'funding_notice' => ['nullable', 'string', 'max:1000'],
            'partner_ids' => ['sometimes', 'array'],
            'partner_ids.*' => ['integer', 'exists:partners,id'],
            'paid_info_text' => ['nullable', 'string', 'max:3000'],
            'kind' => ['nullable', Rule::in(array_keys(Project::KINDS))],
            'quick_facts.duration' => ['nullable', 'string', 'max:160'],
            'quick_facts.place' => ['nullable', 'string', 'max:160'],
            'quick_facts.mode' => ['nullable', Rule::in(array_keys(Project::MODES))],
            'quick_facts.seats' => ['nullable', 'string', 'max:80'],
            'easy_summary' => ['nullable', 'string', 'max:1200'],
            'main_cta.label' => ['nullable', 'string', 'max:80'],
            'main_cta.url' => ['nullable', 'string', 'max:2048', 'regex:~^(https?://|mailto:|tel:|/|#)~i'],
            'metrics' => ['nullable', 'array', 'max:8'],
            'metrics.*.value' => ['nullable', 'string', 'max:40'],
            'metrics.*.label' => ['nullable', 'string', 'max:120'],
            'testimonials' => ['nullable', 'array', 'max:10'],
            'testimonials.*.text' => ['nullable', 'string', 'max:600'],
            'testimonials.*.author' => ['nullable', 'string', 'max:120'],
            'faq' => ['nullable', 'array', 'max:30'],
            'faq.*.q' => ['nullable', 'string', 'max:300'],
            'faq.*.a' => ['nullable', 'string', 'max:3000'],
            'terms' => ['nullable', 'array', 'max:20'],
            'terms.*.label' => ['nullable', 'string', 'max:80'],
            'terms.*.text' => ['nullable', 'string', 'max:300'],
            'parent_id' => ['nullable', 'integer', 'exists:projects,id', Rule::notIn(array_filter([$selfId]))],
            'inherit' => ['sometimes', 'array'],
            'inherit.*' => ['string', Rule::in(array_keys(Project::INHERITABLE))],
            'category_id' => array_filter(['required', 'exists:categories,id', ($ids = auth()->user()?->allowedProjectCategoryIds()) !== null ? Rule::in($ids) : null]),
            'title' => ['required', 'string', 'max:255'],
            'nav_title' => ['nullable', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'excerpt' => ['nullable', 'string', 'max:255'],
            'for_whom' => ['nullable', 'string', 'max:255'],
            'audience' => ['nullable', Rule::in(array_keys(SiteSetting::current()->audienceOptions()))],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'since' => ['nullable', 'string', 'max:255'],
            'completed_at' => ['nullable', 'date'],
            'unpublish_at' => ['nullable', 'date'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'why' => ['nullable', 'string'],
            'outcomes' => ['nullable', 'string'],
            'order' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
            'coordinator_name' => ['nullable', 'string', 'max:255'],
            'coordinator_email' => ['nullable', 'email', 'max:255'],
            'coordinator_phone' => ['nullable', 'string', 'max:50'],
            'coordinator_phone_hours' => ['nullable', 'string', 'max:120'],
            'legacy_url' => ['nullable', 'url', 'max:255'],
            'sections_nav' => ['nullable', 'in:tabs,sidebar'],
            'sidebar_note' => ['nullable', 'string', 'max:1000'],
            'sidebar_buttons' => ['nullable', 'array', 'max:6'],
            'sidebar_buttons.*.label' => ['nullable', 'string', 'max:80'],
            'sidebar_buttons.*.url' => ['nullable', 'string', 'max:2048'],
            'sidebar_buttons.*.style' => ['nullable', 'in:primary,outline'],
            'custom_section_title_1' => ['nullable', 'string', 'max:255'],
            'custom_section_content_1' => ['nullable', 'string'],
            'custom_section_title_2' => ['nullable', 'string', 'max:255'],
            'custom_section_content_2' => ['nullable', 'string'],
            'custom_section_title_3' => ['nullable', 'string', 'max:255'],
            'custom_section_content_3' => ['nullable', 'string'],
            'pricing' => ['nullable', 'array'],
            'pricing.*.item' => ['nullable', 'string', 'max:255'],
            'pricing.*.price' => ['nullable', 'string', 'max:100'],
            'pricing.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $data['slug'] = trim($data['slug'] ?? '');
        $data['order'] = $data['order'] ?? 0;
        $data['audience'] = $data['audience'] ?? 'brand';

        // Poddziałanie: pola dziedziczone tylko przy wskazanym projekcie nadrzędnym; brak cykli (nadrzędny nie może być potomkiem).
        $data['parent_id'] = $data['parent_id'] ?? null;
        if ($data['parent_id'] && $selfId) {
            $cursor = Project::withoutGlobalScopes()->find($data['parent_id']);
            for ($i = 0; $cursor && $i < 20; $i++, $cursor = $cursor->parent_id ? Project::withoutGlobalScopes()->find($cursor->parent_id) : null) {
                if ($cursor->id === $selfId) {
                    $data['parent_id'] = null;
                    break;
                }
            }
        }
        // Etapy, zespół, finansowanie: odrzucamy puste wiersze; status „zakończony" oznacza też działanie zrealizowane.
        $data['stages'] = collect($request->input('stages', []))
            ->filter(fn ($s) => filled($s['title'] ?? null))
            ->map(fn ($s) => [
                'title' => trim($s['title']), 'from' => $s['from'] ?? null, 'to' => $s['to'] ?? null,
                'state' => in_array($s['state'] ?? '', array_keys(Project::STAGE_STATES), true) ? $s['state'] : 'upcoming',
                'text' => trim((string) ($s['text'] ?? '')),
            ])->values()->all() ?: null;
        $data['team'] = collect($request->input('team', []))
            ->filter(fn ($p) => filled($p['name'] ?? null))
            ->map(fn ($p) => ['name' => trim($p['name']), 'role' => trim((string) ($p['role'] ?? '')), 'text' => trim((string) ($p['text'] ?? ''))])
            ->values()->all() ?: null;
        $sources = collect($request->input('funding.sources', []))
            ->filter(fn ($s) => filled($s['name'] ?? null))
            ->map(fn ($s) => ['name' => trim($s['name']), 'text' => trim((string) ($s['text'] ?? '')), 'url' => trim((string) ($s['url'] ?? ''))])
            ->values()->all();
        $budget = trim((string) $request->input('funding.budget', ''));
        $data['funding'] = ($sources || $budget !== '') ? ['sources' => $sources, 'budget' => $budget, 'budget_public' => $request->boolean('funding.budget_public')] : null;
        $data['funding_notice'] = trim((string) ($data['funding_notice'] ?? '')) ?: null;
        $data['status'] = ($data['status'] ?? null) ?: null;
        unset($data['partner_ids']);

        $data['terms'] = collect($request->input('terms', []))
            ->filter(fn ($r) => filled($r['label'] ?? null) && filled($r['text'] ?? null))
            ->map(fn ($r) => ['label' => trim($r['label']), 'text' => trim($r['text'])])->values()->all() ?: null;
        $facts = array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : $v, (array) $request->input('quick_facts', [])), fn ($v) => filled($v));
        $data['quick_facts'] = $facts ?: null;
        $data['easy_summary'] = trim((string) ($data['easy_summary'] ?? '')) ?: null;
        $cta = (array) $request->input('main_cta', []);
        $data['main_cta'] = (filled($cta['label'] ?? null) && filled($cta['url'] ?? null)) ? ['label' => trim($cta['label']), 'url' => trim($cta['url'])] : null;
        $data['metrics'] = collect($request->input('metrics', []))->filter(fn ($r) => filled($r['value'] ?? null) && filled($r['label'] ?? null))
            ->map(fn ($r) => ['value' => trim($r['value']), 'label' => trim($r['label'])])->values()->all() ?: null;
        $data['testimonials'] = collect($request->input('testimonials', []))->filter(fn ($r) => filled($r['text'] ?? null))
            ->map(fn ($r) => ['text' => trim($r['text']), 'author' => trim((string) ($r['author'] ?? ''))])->values()->all() ?: null;
        $data['faq'] = collect($request->input('faq', []))->filter(fn ($r) => filled($r['q'] ?? null) && filled($r['a'] ?? null))
            ->map(fn ($r) => ['q' => trim($r['q']), 'a' => trim($r['a'])])->values()->all() ?: null;
        $data['kind'] = in_array($data['kind'] ?? 'project', ['paid_offer', 'foundation_activity', 'publishing', 'product'], true) ? $data['kind'] : 'project';
        $data['paid_info_show'] = $request->boolean('paid_info_show');
        $data['paid_info_text'] = trim((string) ($data['paid_info_text'] ?? '')) ?: null;
        $data['is_offered'] = ! $request->has('is_offered_present') || $request->boolean('is_offered');
        $data['inherit'] = $data['parent_id'] ? array_values($data['inherit'] ?? []) : null;
        // Własny kolor akcentu pilnujemy pod kątem kontrastu WCAG (jak brand/NGO).
        $data['accent_color'] = filled($data['accent_color'] ?? null)
            ? SiteSetting::current()->contrastSafeColor($data['accent_color'])
            : null;
        // „Zapisz wersję roboczą” zapisuje bez publikacji, niezależnie od przełącznika.
        $data['is_published'] = $request->boolean('draft') ? false : $request->boolean('is_published');
        if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'show_on_home')) {
            $data['show_on_home'] = $request->boolean('show_on_home');
        }
        // „Zdejmij z publikacji” (content:unpublish-due); do czasu migracji kolumny nie ma — pomijamy.
        if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'unpublish_at')) {
            $data['unpublish_at'] = $request->filled('unpublish_at') ? $request->input('unpublish_at') : null;
        } else {
            unset($data['unpublish_at']);
        }
        // Status „Zakończony" oznacza też działanie zrealizowane (archiwum).
        $data['is_completed'] = $request->boolean('is_completed') || ($data['status'] ?? null) === 'completed';
        // Data zakończenia ma sens tylko dla działań zrealizowanych (filtry archiwum ?przed= / ?po=).
        $data['completed_at'] = $data['is_completed'] ? ($data['completed_at'] ?? null) : null;

        // Odpłatny + cennik: pomijamy puste wiersze; gdy nieodpłatny — czyścimy.
        $data['is_paid'] = ! in_array($data['kind'], ['foundation_activity', 'publishing', 'product'], true) && ($request->boolean('is_paid') || $data['kind'] === 'paid_offer');
        if ($data['is_paid']) {
            $pricing = [];
            foreach ((array) $request->input('pricing', []) as $row) {
                $item = trim((string) ($row['item'] ?? ''));
                $price = trim((string) ($row['price'] ?? ''));
                $note = trim((string) ($row['note'] ?? ''));
                if ($item !== '' || $price !== '') {
                    $pricing[] = ['item' => $item, 'price' => $price, 'note' => $note];
                }
            }
            $data['pricing'] = $pricing ?: null;
        } else {
            $data['pricing'] = null;
        }
        $data['is_featured_contact'] = $request->boolean('is_featured_contact');
        $data['show_coordinator'] = $request->boolean('show_coordinator');
        $data['show_legacy_box'] = $request->boolean('show_legacy_box');
        if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'banners')) {
            $bannerIds = \App\Models\Banner::whereIn('id', array_map('intval', (array) $request->input('banner_ids', [])))->pluck('id')->all();
            $bannerZones = \App\Models\BannerZone::whereIn('slug', array_map('strval', (array) $request->input('banner_zones', [])))->pluck('slug')->all();
            $data['banners'] = ($bannerIds || $bannerZones) ? ['banners' => $bannerIds, 'zones' => $bannerZones] : null;
        }
        $data['image_hero'] = $request->boolean('image_hero');
        if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'hero_style')) {
            $data['hero_style'] = $request->input('hero_style') === 'band' ? 'band' : 'overlay';
        }
        // Szablon strony działania — pomijany, dopóki na serwerze nie wykonano migracji.
        if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'layout_template')) {
            $data['layout_template'] = in_array($request->input('layout_template'), \App\Models\Project::LAYOUT_TEMPLATES, true) ? $request->input('layout_template') : 'classic';
        }
        // Krótka nazwa do menu bocznego — pomijana, dopóki na serwerze nie wykonano migracji (wdrożenie samym `git pull`).
        if (! \Illuminate\Support\Facades\Schema::hasColumn('projects', 'nav_title')) {
            unset($data['nav_title']);
        }
        $data['sections_as_tabs'] = $request->boolean('sections_as_tabs');

        // Przyciski pod menu sekcji: pomijamy puste wiersze i adresy spoza http(s)/mailto/tel/ścieżek względnych.
        $data['sidebar_buttons'] = collect((array) $request->input('sidebar_buttons', []))
            ->map(fn ($b) => [
                'label' => trim((string) ($b['label'] ?? '')),
                'url' => trim((string) ($b['url'] ?? '')),
                'style' => ($b['style'] ?? 'outline') === 'primary' ? 'primary' : 'outline',
                'new_tab' => ! empty($b['new_tab']),
            ])
            ->filter(fn ($b) => $b['label'] !== '' && preg_match('~^(https?://|mailto:|tel:|/|#)~i', $b['url']))
            ->values()->all() ?: null;
        $data['sidebar_note'] = trim((string) ($data['sidebar_note'] ?? '')) ?: null;

        // Build up to 3 custom sections from the paired title/content fields,
        // skipping any where both are empty.
        $sections = [];
        for ($i = 1; $i <= 3; $i++) {
            $title = trim((string) $request->input("custom_section_title_{$i}"));
            $content = (string) $request->input("custom_section_content_{$i}");
            if ($title !== '' || trim(strip_tags($content)) !== '') {
                $sections[] = [
                    'title' => $title,
                    'content' => $content,
                    'featured' => $request->boolean("custom_section_featured_{$i}"),
                ];
            }
            unset($data["custom_section_title_{$i}"], $data["custom_section_content_{$i}"]);
        }
        $data['custom_sections'] = $sections ?: null;

        unset($data['image']);

        return $this->applyApprovalWorkflow($data);
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'dzialanie';
        $slug = $base;
        $suffix = 2;

        while (Project::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
