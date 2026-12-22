<?php

namespace App\Http\Controllers\Admin;

use App\Services\Content\ContentA11yChecker;
use App\Http\Controllers\Concerns\HandlesContentApproval;
use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Panel admin: zarządzanie aktualnościami z wyszukiwaniem, klonowaniem, operacjami
 * zbiorczymi i obsługą zdjęcia głównego (plik/Unsplash/biblioteka).
 *
 * Metody: index(), create(), store(), edit(), update(), destroy(), clone(), bulk().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class NewsController extends Controller
{
    use HandlesContentApproval;
    use \App\Http\Controllers\Concerns\CopiesToSite;

    /** Wyświetla listę aktualności z wyszukiwaniem, filtrowaniem statusu i kategorii. */
    public function index(Request $request)
    {
        $search = $request->query('q', '');
        $status = $request->query('status', '');
        $category = $request->query('category', '');
        $sort = $request->query('sort', 'date_desc');

        [$col, $dir] = match ($sort) {
            'title_asc' => ['title', 'asc'],
            'title_desc' => ['title', 'desc'],
            'date_asc' => ['published_at', 'asc'],
            default => ['published_at', 'desc'],
        };

        $news = News::forCurrentSite()->with(['category', 'tags'])
            ->withCount('clones')
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->when($status === 'published', fn ($q) => $q->where('is_published', true))
            ->when($status === 'draft', fn ($q) => $q->where('is_published', false))
            ->when($category !== '', fn ($q) => $q->where('news_category_id', $category))
            ->when($status === 'pinned' && News::hasPinColumns(), fn ($q) => $q->where(fn ($w) => $w->where('is_pinned', true)->orWhere('is_featured', true)))
            ->when($sort === 'pinned' && News::hasPinColumns(), fn ($q) => $q->orderByDesc('is_featured')->pinnedFirst(), fn ($q) => $q->orderBy($col, $dir))
            ->paginate(30)
            ->withQueryString();

        // Adresy przycisków slajdów strony głównej — do przycisku „Przenieś na slider / Usuń ze slidera”.
        $sliderEnabled = SiteSetting::current()->isModuleEnabled('hero');
        $sliderUrls = [];
        if ($sliderEnabled) {
            $sliderId = \Illuminate\Support\Facades\Schema::hasTable('sliders') ? \App\Models\Slider::forPlacement('home')?->id : null;
            $sliderUrls = \App\Models\HeroSlide::query()->forCurrentSite()
                ->when($sliderId, fn ($q) => $q->where('slider_id', $sliderId), fn ($q) => $q->whereNull('slider_id'))
                ->whereNotNull('button_url')->pluck('button_url')->flip()->all();
        }

        return view('admin.news.index', [
            'sliderEnabled' => $sliderEnabled,
            'sliderUrls' => $sliderUrls,
            'news' => $news,
            'categories' => NewsCategory::orderBy('order')->orderBy('name')->get(),
            'q' => $search,
            'status' => $status,
            'category' => $category,
            'sort' => $sort,
            'pinEnabled' => News::hasPinColumns(),
        ]);
    }

    /**
     * Wyświetla formularz tworzenia nowej aktualności. Z włączonym edytorem blokowym
     * aktualności edytuje się tylko w nim — zakładamy szkic i otwieramy go w edytorze.
     */
    public function create()
    {
        if (self::blockEditorOnly()) {
            $news = News::create([
                'title' => 'Nowa aktualność',
                'slug' => $this->uniqueSlug('nowa-aktualnosc'),
                'published_at' => now(),
                'is_published' => false,
            ]);

            return redirect()->route('admin.edytor-blokowy.edit', ['news', $news->id])
                ->with('status', 'Utworzono szkic aktualności — wpisz tytuł i treść, a w „Ustawieniach aktualności” zdjęcie, kategorię i pozostałe pola.');
        }

        return view('admin.news.form', [
            'news' => new News,
            'newsCategories' => NewsCategory::orderBy('order')->orderBy('name')->get(),
            'projects' => Project::orderBy('title')->get(),
        ]);
    }

    /** Eksport listy newsów do pliku CSV. */
    public function export()
    {
        $news = News::with('category', 'tags')
            ->orderByDesc('published_at')
            ->get(['id', 'title', 'slug', 'news_category_id', 'published_at', 'is_published', 'is_archived', 'image_alt', 'excerpt']);

        $rows = [['ID', 'Tytuł', 'Slug', 'Kategoria', 'Tagi', 'Data publikacji', 'Status', 'Alt zdjęcia', 'Excerpt']];
        foreach ($news as $item) {
            $status = $item->is_archived ? 'Zarchiwizowany' : ($item->is_published ? 'Opublikowany' : 'Szkic');
            $rows[] = [
                $item->id,
                $item->title,
                $item->slug,
                $item->category?->name ?? '',
                $item->tags->pluck('name')->implode(', '),
                $item->published_at?->format('Y-m-d H:i') ?? '',
                $status,
                $item->image_alt ?? '',
                $item->excerpt ?? '',
            ];
        }

        $csv = collect($rows)->map(fn ($r) => implode(';', array_map(fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"', $r)))->implode("\n");

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="newsy-' . now()->format('Y-m-d') . '.csv"',
        ]);
    }

    /** Sprawdza czy istnieje news o podobnym tytule (AJAX). */
    public function checkDuplicate(Request $request)
    {
        $title = trim($request->query('title', ''));
        if (strlen($title) < 4) {
            return response()->json(['found' => false, 'items' => []]);
        }
        $excludeId = $request->integer('exclude');
        $words = collect(preg_split('/\s+/', mb_strtolower($title)))->filter(fn ($w) => mb_strlen($w) > 3);
        if ($words->isEmpty()) {
            return response()->json(['found' => false, 'items' => []]);
        }
        $q = News::query();
        if ($excludeId) $q->where('id', '!=', $excludeId);
        foreach ($words->take(3) as $w) {
            $q->orWhere('title', 'like', '%' . $w . '%');
        }
        $found = $q->orderByDesc('published_at')->limit(3)->pluck('title');
        return response()->json(['found' => $found->isNotEmpty(), 'items' => $found]);
    }

    /** Zapisuje nową aktualność z tagami i opcjonalnym zdjęciem. */
    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['slug'] !== '' ? $data['slug'] : $data['title']);

        $news = News::create($data);
        $this->keepSingleFeatured($news);

        $this->handleImage($request, $news);

        $news->tags()->sync($this->resolveTagIds($request->input('tags', '')));

        return $this->afterSave($request, $news)->with('status', ($request->input('after') === 'draft' ? 'Zapisano wersję roboczą — aktualność nie jest opublikowana.' : 'News został utworzony.') . ContentA11yChecker::saveNotice($news->content));
    }

    /**
     * Dokąd po zapisie — jak w TYPO3: „Zapisz” (after=stay) zostawia redaktora na edytowanym rekordzie,
     * „Zapisz i zamknij” (after=close, a także brak parametru) wraca do listy.
     * „Zapisz wersję roboczą” (after=draft) zapisuje bez publikacji i też zostaje na rekordzie.
     */
    private function afterSave(Request $request, News $news): \Illuminate\Http\RedirectResponse
    {
        // Formularz osadzony w edytorze blokowym wraca do siebie (w ramce okna ustawień).
        if ($request->boolean('osadzony')) {
            return redirect()->route('admin.newsy.edit', [$news, 'osadzony' => 1]);
        }

        return in_array($request->input('after'), ['stay', 'draft'], true)
            ? redirect()->route('admin.newsy.edit', [$news, 'klasyczny' => 1])
            : redirect()->route('admin.newsy.index');
    }

    /** Wyświetla formularz edycji aktualności. */
    public function edit(News $news)
    {
        // Z włączonym edytorem blokowym aktualności edytuje się tylko w nim; formularz
        // (?osadzony=1) służy wtedy za okno „Ustawienia aktualności” wewnątrz edytora.
        if (! request()->boolean('osadzony') && self::blockEditorOnly()) {
            return redirect()->route('admin.edytor-blokowy.edit', ['news', $news->id]);
        }

        return view('admin.news.form', [
            'news' => $news->load('tags'),
            'newsCategories' => NewsCategory::orderBy('order')->orderBy('name')->get(),
            'projects' => Project::orderBy('title')->get(),
            'clonesCount' => $news->clones()->count(),
        ]);
    }

    /** Aktualizuje aktualność z tagami i opcjonalnym zdjęciem. */
    public function update(Request $request, News $news)
    {
        // Okno „Ustawienia aktualności” w edytorze blokowym nie ma pól, które edytuje sam edytor
        // (tytuł, treść, opis SEO, publikacja) — do walidacji bierzemy zapisane wartości, a przy
        // zapisie ich nie dotykamy (edytor zapisał je chwilę wcześniej).
        $embedded = $request->boolean('osadzony');
        if ($embedded) {
            $request->merge([
                'title' => $news->title,
                'meta_description' => $news->meta_description,
                'published_at' => ($news->published_at ?? now())->format('Y-m-d\TH:i'),
                'is_published' => $news->is_published ? '1' : '0',
                'is_archived' => $news->is_archived ? '1' : '0',
            ]);
        }

        $data = $this->validated($request, $news);
        if ($embedded) {
            unset($data['title'], $data['meta_description'], $data['content'], $data['published_at'],
                $data['is_published'], $data['is_archived'], $data['pending_approval'], $data['submitted_by_id']);
        }
        $data['slug'] = $this->uniqueSlug($data['slug'] !== '' ? $data['slug'] : ($data['title'] ?? $news->title), $news->id);
        // Treść w blokach: formularz klasyczny jej nie zmienia (edycja tylko w edytorze blokowym).
        if ($news->hasLockedBlockContent()) {
            unset($data['content']);
        }


        $news->update($data);
        $this->keepSingleFeatured($news);

        $this->handleImage($request, $news);

        $news->tags()->sync($this->resolveTagIds($request->input('tags', '')));

        return $this->afterSave($request, $news)->with('status', ($request->input('after') === 'draft' ? 'Zapisano wersję roboczą — aktualność nie jest opublikowana.' : 'News został zaktualizowany.') . ContentA11yChecker::saveNotice($news->content));
    }

    /** Czy aktualności edytuje się wyłącznie w edytorze blokowym (moduł włączony w Ustawienia → Moduły). */
    public static function blockEditorOnly(): bool
    {
        return SiteSetting::current()->isModuleEnabled('block_editor');
    }

    /**
     * Szybka edycja z paska widocznego na froncie (news/show.blade.php) — tylko
     * tytuł, lead i status publikacji. Celowo pomija slug i treść (WYSIWYG),
     * żeby nie nadpisać ich niepełnymi danymi z front-endu.
     */
    public function quickUpdate(Request $request, News $news)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:255'],
            'is_published' => ['required', 'boolean'],
            // Treść z edytora WYSIWYG na stronie — tylko gdy przesłana (starsze paski jej nie wysyłają).
            'content' => ['sometimes', 'nullable', 'string'],
        ]);

        // Treść w blokach: szybka edycja jej nie zmienia (tylko edytor blokowy).
        if ($news->hasLockedBlockContent()) {
            unset($data['content']);
        }

        $news->update($data);

        return response()->json(['status' => 'ok']);
    }

    /** Usuwa aktualność (opcjonalnie wraz z klonami). */
    public function destroy(Request $request, News $news)
    {
        if ($request->boolean('with_clones')) {
            $news->clones()->each(fn ($clone) => $clone->delete());
        }

        $news->delete();

        return redirect()->route('admin.newsy.index')->with('status', 'News został usunięty.');
    }

    /**
     * Slajdy slidera strony głównej, które prowadzą do tej aktualności (rozpoznawane po adresie przycisku:
     * pełny adres albo sama ścieżka). Bez kolumny news_id — działa bez migracji.
     */
    public static function sliderSlidesFor(News $news): \Illuminate\Support\Collection
    {
        if (! SiteSetting::current()->isModuleEnabled('hero')) {
            return collect();
        }
        $url = $news->publicUrl();
        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        $sliderId = \Illuminate\Support\Facades\Schema::hasTable('sliders') ? \App\Models\Slider::forPlacement('home')?->id : null;

        return \App\Models\HeroSlide::query()->forCurrentSite()
            ->when($sliderId, fn ($q) => $q->where('slider_id', $sliderId), fn ($q) => $q->whereNull('slider_id'))
            ->whereIn('button_url', array_unique([$url, $path]))
            ->get();
    }

    /**
     * Lead slajdu: zajawka aktualności, a gdy jej nie ma — początek treści (bez tytułu powtórzonego w treści),
     * ucięty na granicy słowa do ok. 220 znaków.
     */
    public static function sliderLead(News $news): ?string
    {
        return \App\Services\Content\NewsSlideSync::lead($news);
    }

    /**
     * „Przenieś na slider / Usuń ze slidera” z listy aktualności: dodaje na początek slidera strony głównej slajd
     * ze zdjęciem, tytułem i zajawką aktualności z przyciskiem do artykułu albo usuwa taki slajd.
     */
    public function toggleSlider(News $news)
    {
        if (! SiteSetting::current()->isModuleEnabled('hero')) {
            return back()->with('error', 'Moduł slidera jest wyłączony w tej witrynie.');
        }

        $existing = self::sliderSlidesFor($news);
        if ($existing->isNotEmpty()) {
            $existing->each(fn ($slide) => $slide->delete());

            return back()->with('status', 'Aktualność „'.$news->title.'” usunięto ze slidera.');
        }

        $media = $news->getFirstMedia('image');
        if (! $media) {
            return back()->with('error', 'Aktualność „'.$news->title.'” nie ma zdjęcia — dodaj je, zanim przeniesiesz ją na slider.');
        }

        $sliderId = \Illuminate\Support\Facades\Schema::hasTable('sliders') ? \App\Models\Slider::forPlacement('home')?->id : null;
        $siblings = \App\Models\HeroSlide::query()->forCurrentSite()
            ->when($sliderId, fn ($q) => $q->where('slider_id', $sliderId), fn ($q) => $q->whereNull('slider_id'));
        (clone $siblings)->increment('order');

        $data = [
            'slider_id' => $sliderId,
            'title' => Str::limit($news->title, 255, ''),
            'text' => self::sliderLead($news),
            'button_label' => 'Czytaj więcej',
            'button_url' => $news->publicUrl(),
            'order' => 0,
        ];
        if (\App\Models\HeroSlide::supportsImageAlt()) {
            $data['image_alt'] = $news->image_alt;
        }
        $slide = \App\Models\HeroSlide::create($data);
        $media->copy($slide, 'image')->setCustomProperty('news_media_id', $media->id)->save();

        return back()->with('status', 'Aktualność „'.$news->title.'” jest teraz pierwszym slajdem na stronie głównej.');
    }

    /** Przypina aktualność na górze listy albo ją odpina (przycisk na liście w panelu). */
    public function togglePin(News $news)
    {
        if (! News::hasPinColumns()) {
            return back()->with('error', 'Przypinanie wymaga migracji bazy (php84 artisan migrate).');
        }

        $pin = ! $news->isPinned();
        $news->update(['is_pinned' => $pin, 'pinned_until' => null]);

        return back()->with('status', $pin
            ? 'Aktualność „'.$news->title.'” jest przypięta na górze listy.'
            : 'Aktualność „'.$news->title.'” jest odpięta.');
    }

    /** Wyróżnia aktualność nad listą (tylko jedna w witrynie) albo zdejmuje wyróżnienie. */
    public function toggleFeatured(News $news)
    {
        if (! News::hasPinColumns()) {
            return back()->with('error', 'Wyróżnianie wymaga migracji bazy (php84 artisan migrate).');
        }

        $news->update(['is_featured' => ! $news->is_featured]);
        $this->keepSingleFeatured($news);

        return back()->with('status', $news->is_featured
            ? 'Aktualność „'.$news->title.'” jest wyróżniona nad listą aktualności.'
            : 'Zdjęto wyróżnienie z aktualności „'.$news->title.'”.');
    }

    /** W witrynie wyróżniona może być jedna aktualność: nowo wyróżniona zdejmuje wyróżnienie z pozostałych. */
    private function keepSingleFeatured(News $news): void
    {
        if (News::hasPinColumns() && $news->is_featured) {
            News::where('site_id', $news->site_id)->where('id', '!=', $news->id)->where('is_featured', true)->update(['is_featured' => false]);
        }
    }

    /**
     * Kopiuje aktualność do innej witryny sieci jako szkic — domyślnie ze zdjęciem i tagami; okno „Kopiuj do witryny”
     * pozwala je odznaczyć (pola copy_image i copy_tags: 1/0, brak pola = kopiuj).
     */
    public function copyToSite(Request $request, News $news)
    {
        $target = $this->copyTargetSite($request, $news);
        if ($target instanceof \Illuminate\Http\RedirectResponse) {
            return $target;
        }

        $copy = $news->replicate();
        $copy->site_id = $target->id;
        $copy->project_id = null;
        $copy->slug = $this->uniqueSlug($news->title);
        $copy->is_published = false;
        $copy->published_at = null;
        $copy->pending_approval = false;
        $copy->is_clone = false;
        $copy->cloned_from_id = null;
        $copy->save();

        $withTags = $request->boolean('copy_tags', true);
        $withImage = $request->boolean('copy_image', true);
        if ($withTags) {
            $copy->tags()->sync($news->tags->pluck('id')->all());
        }
        if ($withImage) {
            $this->copyMediaTo($news, $copy, 'image');
        }
        $extras = match (true) {
            $withImage && $withTags => 'ze zdjęciem i tagami',
            $withImage => 'ze zdjęciem, bez tagów',
            $withTags => 'z tagami, bez zdjęcia',
            default => 'bez zdjęcia i tagów',
        };

        return back()->with('status', "Skopiowano aktualność „{$news->title}” do witryny „{$this->siteLabel($target)}” jako szkic ({$extras}). Przełącz się na tę witrynę, żeby ją dopracować i opublikować.");
    }

    /** Klonuje aktualność jako szkic (ze zdjęciem i tagami). */
    /**
     * Publikacja → Materiały edukacyjne: tworzy szkic materiału (PDF) z tytułem, opisem i plikiem wpisu,
     * zapamiętuje jego id w type_data.pub_material_id i otwiera edycję materiału. Wpis zostaje bez zmian.
     */
    public function toMaterials(News $news)
    {
        abort_unless($news->isPublication(), 404);
        $td = (array) ($news->type_data ?? []);

        $existing = \App\Models\EducationalMaterial::find($td['pub_material_id'] ?? null);
        if ($existing) {
            return redirect()->route('admin.materialy-edukacyjne.edit', $existing)->with('status', 'Ta publikacja jest już w materiałach edukacyjnych.');
        }

        $description = trim((string) ($news->excerpt ?: Str::limit(html_entity_decode(strip_tags((string) $news->content)), 1000)));
        $material = \App\Models\EducationalMaterial::create([
            'title' => $news->title,
            'description' => $description !== '' ? $description : $news->title,
            'target_group' => 'ogolny',
            'type' => 'pdf',
            'order' => 0,
            'is_published' => false,
        ]);

        $fileName = Str::slug($news->title) ?: 'publikacja';
        $fileOk = $this->attachFromUrl($material, $td['pub_file_url'] ?? null, 'file', $fileName.'.pdf');
        $material->refresh()->syncFileDisk();
        if (! ($fileOk && $material->refresh()->refreshPdfThumbnail())) {
            $this->attachFromUrl($material, $td['pub_cover'] ?? null, 'thumbnail', $fileName.'-okladka');
        }

        $news->update(['type_data' => $td + ['pub_material_id' => $material->id]]);

        return redirect()->route('admin.materialy-edukacyjne.edit', $material)->with('status', $fileOk
            ? 'Publikacja jest w materiałach edukacyjnych jako szkic. Wybierz kategorię i grupę odbiorców, potem opublikuj.'
            : 'Materiał utworzony jako szkic, ale nie udało się pobrać pliku z adresu publikacji. Wgraj plik ręcznie.');
    }

    /** Dołącza plik z adresu publikacji (/ścieżka w public albo https://) do kolekcji mediów; false przy błędzie. */
    private function attachFromUrl(\App\Models\EducationalMaterial $material, ?string $url, string $collection, string $fileName): bool
    {
        $url = \App\Models\FormDefinition::safeUrl($url);
        if (! $url) {
            return false;
        }
        try {
            if (str_starts_with($url, '/')) {
                $path = public_path(ltrim(rawurldecode(parse_url($url, PHP_URL_PATH) ?? ''), '/'));
                if (! is_file($path) || ! str_starts_with(realpath($path), realpath(public_path()))) {
                    return false;
                }
                $adder = $material->addMedia($path)->preservingOriginal();
            } else {
                $adder = $material->addMediaFromUrl($url);
            }
            if (! str_contains($fileName, '.')) {
                $ext = pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION);
                $fileName .= $ext ? '.'.strtolower($ext) : '';
            }
            $adder->usingFileName($fileName)->toMediaCollection($collection);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    public function clone(News $news)
    {
        $clone = $news->replicate();
        $clone->title = "{$news->title} (kopia)";
        $clone->slug = $this->uniqueSlug($clone->title);
        $clone->is_published = false;
        $clone->is_clone = true;
        $clone->cloned_from_id = $news->id;
        $clone->save();

        $clone->tags()->sync($news->tags->pluck('id')->all());
        $this->copyMediaTo($news, $clone, 'image');

        return redirect()->route('admin.newsy.edit', [$clone, 'klasyczny' => 1])
            ->with('status', "News został sklonowany jako „{$clone->title}”. Jest zapisany jako szkic (ze zdjęciem i tagami z oryginału).");
    }

    /** Wykonuje zbiorczą operację (kosz / publikuj / cofnij / archiwizuj) na zaznaczonych aktualnościach. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:trash,publish,unpublish,archive,pin,unpin'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $news = News::withTrashed()->whereIn('id', $data['ids'])->get();

        if ($news->isEmpty()) {
            return redirect()->back()->with('error', 'Nie znaleziono newsów do przetworzenia.');
        }
        if (in_array($data['action'], ['pin', 'unpin'], true) && ! News::hasPinColumns()) {
            return redirect()->back()->with('error', 'Przypinanie wymaga migracji bazy (php84 artisan migrate).');
        }

        $count = $news->count();

        match ($data['action']) {
            'trash' => $news->each->delete(),
            'publish' => News::whereIn('id', $news->pluck('id'))->update(['is_published' => true]),
            'unpublish' => News::whereIn('id', $news->pluck('id'))->update(['is_published' => false]),
            'archive' => News::whereIn('id', $news->pluck('id'))->update(['is_archived' => true]),
            'pin' => News::whereIn('id', $news->pluck('id'))->update(['is_pinned' => true, 'pinned_until' => null]),
            'unpin' => News::whereIn('id', $news->pluck('id'))->update(['is_pinned' => false, 'pinned_until' => null]),
        };

        $message = match ($data['action']) {
            'trash' => "Przeniesiono do kosza newsów: {$count}.",
            'publish' => "Opublikowano newsów: {$count}.",
            'unpublish' => "Cofnięto publikację newsów: {$count}.",
            'archive' => "Zarchiwizowano newsów: {$count}.",
            'pin' => "Przypięto newsów: {$count}.",
            'unpin' => "Odpięto newsów: {$count}.",
        };

        return redirect()->back()->with('status', $message);
    }

    private function validated(Request $request, ?News $news = null): array
    {
        $data = $request->validate([
            'news_category_id' => ['nullable', 'exists:news_categories,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'excerpt' => ['nullable', 'string', 'max:255'],
            'audience' => ['nullable', Rule::in(array_keys(SiteSetting::current()->audienceOptions()))],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'image_focal_x' => ['nullable', 'integer', 'min:0', 'max:100'],
            'image_focal_y' => ['nullable', 'integer', 'min:0', 'max:100'],
            'article_layout' => [
                'nullable',
                Rule::in(array_keys(News::ARTICLE_LAYOUTS)),
                // Układ zablokowany w Ustawienia → Moduły — chyba że to bieżący układ edytowanego wpisu.
                Rule::notIn(array_diff(SiteSetting::current()->blocked_options['news_layouts'] ?? [], [$news?->article_layout ?? 'default'])),
            ],
            'content' => ['nullable', 'string'],
            'published_at' => ['required', 'date'],
            'image' => ['nullable', 'image', 'max:4096'],
            // Typ wpisu i jego pola
            'post_type' => ['nullable', Rule::in(array_keys(News::POST_TYPES)),
                Rule::notIn(SiteSetting::current()->blockedOptionsExcept('news_post_types', $news?->post_type ?? 'standard'))],
            'expires_at' => ['nullable', 'date', 'after:published_at', 'required_if:post_type,announcement'],
            'expiry_action' => ['nullable', 'in:archive,notice'],
            'unpublish_at' => ['nullable', 'date'],
            'pinned_until' => ['nullable', 'date'],
            'type_data.cta_label' => ['nullable', 'string', 'max:80'],
            'type_data.cta_url' => ['nullable', 'string', 'max:500', 'regex:~^(https?://\S+|/(?!/)\S*|#\S*)$~i'],
            'type_data.important' => ['nullable', 'boolean'],
            'type_data.tool_name' => ['nullable', 'string', 'max:120', 'required_if:post_type,review'],
            'type_data.tool_url' => ['nullable', 'url:http,https', 'max:500'],
            'type_data.tool_version' => ['nullable', 'string', 'max:60'],
            'type_data.score' => ['nullable', 'integer', 'between:1,5', 'required_if:post_type,review'],
            'type_data.compliance' => ['nullable', Rule::in(array_keys(News::REVIEW_COMPLIANCE))],
            'type_data.audit_summary' => ['nullable', 'string', 'max:2000'],
            'type_data.tested_with' => ['nullable', 'string', 'max:300'],
            'type_data.tested_at' => ['nullable', 'date'],
            'type_data.verdict' => ['nullable', 'string', 'max:500'],
            'type_data.pros' => ['nullable', 'array', 'max:20'],
            'type_data.pros.*' => ['nullable', 'string', 'max:300'],
            'type_data.cons' => ['nullable', 'array', 'max:20'],
            'type_data.cons.*' => ['nullable', 'string', 'max:300'],
            'type_data.pub_authors' => ['nullable', 'string', 'max:200', 'required_if:post_type,publication'],
            'type_data.pub_file_url' => ['nullable', 'string', 'max:500', 'regex:~^(https?://\S+|/(?!/)\S*)$~i', 'required_if:post_type,publication'],
            'type_data.pub_file_label' => ['nullable', 'string', 'max:80'],
            'type_data.pub_format' => ['nullable', 'string', 'max:80'],
            'type_data.pub_cover' => ['nullable', 'string', 'max:500', 'regex:~^(https?://\S+|/(?!/)\S*)$~i'],
            'type_data.pub_cover_alt' => ['nullable', 'string', 'max:255'],
            'type_data.pub_publisher' => ['nullable', 'string', 'max:200'],
            'type_data.pub_year' => ['nullable', 'integer', 'between:1900,2100'],
            'type_data.pub_pages' => ['nullable', 'integer', 'between:1,10000'],
            'type_data.pub_isbn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9Xx\- ]+$/'],
            'type_data.pub_etr_url' => ['nullable', 'string', 'max:500', 'regex:~^(https?://\S+|/(?!/)\S*)$~i'],
            'type_data.pub_lubimyczytac_url' => ['nullable', 'string', 'max:500', 'regex:~^https?://(www\.)?lubimyczytac\.pl/\S+$~i'],
            'type_data.pub_free' => ['nullable', 'boolean'],
        ], [
            'expires_at.required_if' => 'Komunikat musi mieć datę ważności — po niej trafi do archiwum.',
            'expires_at.after' => 'Data ważności komunikatu musi być późniejsza niż data publikacji.',
            'type_data.tool_name.required_if' => 'Podaj nazwę testowanego narzędzia.',
            'type_data.score.required_if' => 'Wybierz ocenę dostępności (1–5).',
            'type_data.pub_authors.required_if' => 'Podaj autorkę, autora albo zespół autorski publikacji.',
            'type_data.pub_file_url.required_if' => 'Podaj adres pliku publikacji do pobrania.',
            'type_data.pub_lubimyczytac_url.regex' => 'Podaj adres książki w serwisie lubimyczytac.pl (https://lubimyczytac.pl/…).',
            'type_data.pub_isbn.regex' => 'ISBN może zawierać tylko cyfry, X i myślniki.',
        ], [
            'expires_at' => 'ważny do',
            'pinned_until' => 'przypięty do',
            'type_data.cta_url' => 'adres przycisku',
            'type_data.tool_url' => 'adres narzędzia',
            'type_data.pub_file_url' => 'adres pliku',
            'type_data.pub_cover' => 'adres okładki',
            'type_data.pub_etr_url' => 'adres wersji łatwej do czytania',
            'type_data.pub_year' => 'rok wydania',
            'type_data.pub_pages' => 'liczba stron',
        ]);

        $data['slug'] = trim($data['slug'] ?? '');
        $data['audience'] = $data['audience'] ?? 'brand';
        // Własny kolor akcentu pilnujemy pod kątem kontrastu WCAG (jak brand/NGO).
        $data['accent_color'] = filled($data['accent_color'] ?? null)
            ? SiteSetting::current()->contrastSafeColor($data['accent_color'])
            : null;
        $data['image_focal_x'] = (int) ($data['image_focal_x'] ?? 50);
        $data['image_focal_y'] = (int) ($data['image_focal_y'] ?? 50);
        $data['article_layout'] = $data['article_layout'] ?? 'default';
        $data['post_type'] = $data['post_type'] ?? 'standard';
        $td = (array) ($data['type_data'] ?? []);
        // Zapisujemy tylko pola bieżącego typu (bez śmieci po zmianie typu).
        $data['type_data'] = match ($data['post_type']) {
            'announcement' => array_filter([
                'important' => ! empty($td['important']),
                'cta_label' => trim((string) ($td['cta_label'] ?? '')) ?: null,
                'cta_url' => trim((string) ($td['cta_url'] ?? '')) ?: null,
            ], fn ($v) => $v !== null),
            'review' => array_filter([
                'tool_name' => trim((string) ($td['tool_name'] ?? '')),
                'tool_url' => $td['tool_url'] ?? null,
                'tool_version' => $td['tool_version'] ?? null,
                'score' => isset($td['score']) ? (int) $td['score'] : null,
                'compliance' => $td['compliance'] ?? null,
                'audit_summary' => $td['audit_summary'] ?? null,
                'tested_with' => $td['tested_with'] ?? null,
                'tested_at' => $td['tested_at'] ?? null,
                'verdict' => $td['verdict'] ?? null,
                'pros' => array_values(array_filter(array_map('trim', (array) ($td['pros'] ?? [])), 'filled')),
                'cons' => array_values(array_filter(array_map('trim', (array) ($td['cons'] ?? [])), 'filled')),
            ], fn ($v) => $v !== null && $v !== '' && $v !== []),
            'publication' => array_filter([
                'pub_authors' => trim((string) ($td['pub_authors'] ?? '')),
                'pub_file_url' => trim((string) ($td['pub_file_url'] ?? '')),
                'pub_file_label' => trim((string) ($td['pub_file_label'] ?? '')),
                'pub_format' => trim((string) ($td['pub_format'] ?? '')),
                'pub_cover' => trim((string) ($td['pub_cover'] ?? '')),
                'pub_cover_alt' => trim((string) ($td['pub_cover_alt'] ?? '')),
                'pub_publisher' => trim((string) ($td['pub_publisher'] ?? '')),
                'pub_year' => filled($td['pub_year'] ?? null) ? (int) $td['pub_year'] : null,
                'pub_pages' => filled($td['pub_pages'] ?? null) ? (int) $td['pub_pages'] : null,
                'pub_isbn' => trim((string) ($td['pub_isbn'] ?? '')),
                'pub_etr_url' => trim((string) ($td['pub_etr_url'] ?? '')),
                'pub_lubimyczytac_url' => trim((string) ($td['pub_lubimyczytac_url'] ?? '')),
                'pub_free' => ! empty($td['pub_free']),
                'pub_material_id' => $news?->type_data['pub_material_id'] ?? null,
            ], fn ($v) => $v !== null && $v !== '' && $v !== false),
            default => null,
        };
        // Data ważności dla każdego typu wpisu (HasExpiry); komunikat musi ją mieć.
        $data['expires_at'] = $data['expires_at'] ?? null;
        if (News::hasExpiryActionColumn()) {
            $data['expiry_action'] = ($data['expiry_action'] ?? null) === 'notice' ? 'notice' : 'archive';
        } else {
            unset($data['expiry_action']);
        }
        // „Zapisz wersję roboczą” zapisuje bez publikacji, niezależnie od przełącznika.
        $data['is_published'] = $request->input('after') === 'draft' ? false : $request->boolean('is_published');
        $data['is_archived'] = $request->boolean('is_archived');
        $data['is_clone'] = $request->boolean('is_clone');
        // „Zdejmij z publikacji” (content:unpublish-due); do czasu migracji kolumny nie ma — pomijamy.
        if (\Illuminate\Support\Facades\Schema::hasColumn('news', 'unpublish_at')) {
            $data['unpublish_at'] = $request->filled('unpublish_at') ? $request->input('unpublish_at') : null;
        } else {
            unset($data['unpublish_at']);
        }
        if (News::hasPinColumns()) {
            $data['is_pinned'] = $request->boolean('is_pinned');
            $data['pinned_until'] = $data['is_pinned'] && $request->filled('pinned_until') ? $request->input('pinned_until') : null;
            $data['is_featured'] = $request->boolean('is_featured');
        } else {
            unset($data['pinned_until']);
        }
        unset($data['image']);

        return $this->applyApprovalWorkflow($data);
    }

    /**
     * Set the news image from either an uploaded file or a chosen Unsplash
     * photo (downloaded server-side). A file upload takes precedence.
     * Uploading a new file replaces the existing one (singleFile collection).
     * Sending delete_image=1 without a new file removes the current photo.
     */
    private function handleImage(Request $request, News $news): void
    {
        if ($request->hasFile('image')) {
            $news->addMediaFromRequest('image')->toMediaCollection('image');
            $news->refreshImageDimensions();

            return;
        }

        if ($request->boolean('delete_image')) {
            $news->clearMediaCollection('image');
            $news->update(['image_alt' => null]);

            return;
        }

        if ($request->filled('library_media_id')) {
            $source = \Spatie\MediaLibrary\MediaCollections\Models\Media::find($request->integer('library_media_id'));

            if ($source) {
                $source->copy($news, 'image');
                $news->refreshImageDimensions();

                if (blank($news->image_alt) && $request->filled('library_alt')) {
                    $news->update(['image_alt' => $request->input('library_alt')]);
                }
            }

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

        $accessKey = config('services.unsplash.access_key');

        // Unsplash's API guidelines require pinging download_location on use.
        if ($accessKey && ! empty($data['unsplash_download_location'])) {
            Http::withHeaders(['Authorization' => "Client-ID {$accessKey}"])->get($data['unsplash_download_location']);
        }

        $news->addMediaFromUrl($data['unsplash_full_url'])
            ->usingFileName(Str::random(20).'.jpg')
            ->withCustomProperties(['unsplash_author' => $data['unsplash_author'] ?? null])
            ->toMediaCollection('image');

        $news->refreshImageDimensions();

        // Fall back to the Unsplash description for alt text if none was given.
        if (blank($news->image_alt) && ! blank($data['unsplash_alt'] ?? null)) {
            $news->update(['image_alt' => $data['unsplash_alt']]);
        }
    }

    private function resolveTagIds(?string $tagsInput): array
    {
        $names = array_filter(array_map('trim', explode(',', (string) $tagsInput)));

        return collect($names)->map(function ($name) {
            $tag = Tag::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );

            return $tag->id;
        })->all();
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        return \App\Support\UniqueSlug::news($source, $ignoreId);
    }
}
