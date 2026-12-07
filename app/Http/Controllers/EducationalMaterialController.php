<?php

namespace App\Http\Controllers;

use App\Models\EducationalMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Publiczna lista opublikowanych materiałów edukacyjnych (posortowana wg kolejności i tytułu).
 *
 * W szablonie FEER lista ma filtry po stronie serwera (adres z parametrami da się udostępnić i działa bez JavaScriptu):
 * `q` — wyszukiwanie w tytule i opisie, `typ` — typ materiału, `dla` — grupa docelowa, `temat` — kategoria,
 * `sort` — kolejność (domyślna, `najnowsze`, `az`). Renderowane są wszystkie materiały, niepasujące dostają `hidden`,
 * żeby skrypt mógł filtrować na żywo bez przeładowania.
 *
 * Metody: index(), home(), libraryData(), feerFilters(), matches().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class EducationalMaterialController extends Controller
{
    public const LATEST_LIMIT = 8;

    /** Szablony witryny, w których lista materiałów ma układ biblioteki (filtry, slider, karty w grupach). */
    public const LIBRARY_TEMPLATES = ['feer', 'materialy'];

    public const SORTS = [
        '' => 'Polecana kolejność',
        'najnowsze' => 'Najnowsze',
        'az' => 'Tytuł A–Z',
    ];

    /** Wyświetla listę opublikowanych materiałów edukacyjnych posortowaną wg kolejności i tytułu. */
    public function index(Request $request)
    {
        // Materiały mają własny podserwis (witryna z szablonem „materialy”, np. materialy.feer.org.pl): /materialy przenosi
        // na jego stronę główną z tymi samymi filtrami (kotwicę #material-… przeglądarka zachowuje sama).
        $library = self::librarySite();
        if ($library && $library->id !== \App\Models\SiteSetting::current()->id) {
            $query = $request->getQueryString();

            return redirect()->away('https://' . $library->domain . '/' . ($query ? '?' . $query : ''), 301);
        }
        if ($library && $request->routeIs('materials.index')) {
            $query = $request->getQueryString();

            return redirect()->to(site_home_url() . ($query ? '?' . $query : ''), 301);
        }

        $materials = EducationalMaterial::visible()
            ->orderBy('order')
            ->orderBy('title')
            ->get();

        $user = $request->user();
        $userCanAccessPremium = $user && $user->hasFeature('access-premium-materials');

        // Szablony FEER i „materialy” mają własny układ listy materiałów (filtry + karty w grupach).
        if (in_array(\App\Models\SiteSetting::current()->site_template, self::LIBRARY_TEMPLATES, true)) {
            return view('educational-materials.index-feer', $this->libraryData($request, $materials, $userCanAccessPremium));
        }

        return view('educational-materials.index', compact('materials', 'userCanAccessPremium'));
    }

    /**
     * Plik materiału z dysku prywatnego (okienka z datą odsłonięcia): 404 przed dniem odsłonięcia
     * albo dla nieopublikowanego, 403 dla premium bez dostępu.
     */
    public function file(Request $request, EducationalMaterial $material)
    {
        $media = $material->getFirstMedia('file');
        abort_unless($media && $material->isVisible(), 404);

        if ($material->is_premium) {
            $user = $request->user();
            abort_unless($user && $user->hasFeature('access-premium-materials'), 403);
        }

        // Płatny plik wydaje tylko link z opłaconego zamówienia (sklep.download.file); redakcja widzi go w panelu.
        if ($material->isPaid() && ! ($request->user()?->canAccessModule('materials') ?? false)) {
            return \App\Models\SiteSetting::current()->isModuleEnabled('sklep') && $material->isPurchasable()
                ? redirect()->route('sklep.show', $material)
                : abort(403);
        }

        return self::streamFile($media);
    }

    /** Wysyła plik materiału do przeglądarki (podgląd w karcie, bez indeksowania). */
    public static function streamFile(\Spatie\MediaLibrary\MediaCollections\Models\Media $media): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $path = $media->getPath();
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $media->mime_type ?: 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . addslashes($media->file_name) . '"',
            'Cache-Control' => 'private, max-age=3600',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /** Podserwis materiałów: pierwsza witryna z szablonem „materialy”, własną domeną i otwarta dla gości (null, gdy jej nie ma). */
    public static function librarySite(): ?\App\Models\SiteSetting
    {
        $attributes = request()->attributes;
        if (! $attributes->has('materials_library_site')) {
            $attributes->set('materials_library_site', \App\Models\SiteSetting::query()->notTrashed()->where('site_template', 'materialy')
                ->whereNotNull('domain')->where('domain', '!=', '')->orderBy('id')->first());
            // Witryna w budowie albo w przerwie technicznej nie przejmuje /materialy (goście zobaczyliby stronę 503).
            $site = $attributes->get('materials_library_site');
            if ($site && ($site->under_construction || $site->maintenance_mode)) {
                $attributes->set('materials_library_site', null);
            }
        }

        return $attributes->get('materials_library_site');
    }

    /** Adres listy materiałów: strona główna podserwisu, a bez niego /materialy bieżącej witryny. */
    public static function libraryUrl(): string
    {
        $site = self::librarySite();
        if (! $site) {
            return \App\Models\SiteSetting::current()->site_template === 'materialy' ? site_home_url() : route('materials.index');
        }

        return $site->id === \App\Models\SiteSetting::current()->id ? site_home_url() : 'https://' . $site->domain . '/';
    }

    /**
     * Biblioteka materiałów jako strona główna witryny z szablonem „materialy” (np. materialy.feer.org.pl):
     * ten sam układ co /materialy w FEER, ale H1 z nazwą witryny, bez okruszków, filtry wysyłane na stronę główną.
     */
    public function home(Request $request)
    {
        $materials = EducationalMaterial::visible()->orderBy('order')->orderBy('title')->get();
        $user = $request->user();

        return view('educational-materials.index-feer', $this->libraryData($request, $materials, $user && $user->hasFeature('access-premium-materials')) + [
            'libraryHome' => true,
            'formAction' => site_home_url(),
        ]);
    }

    /** Dane widoku biblioteki: filtry z adresu, kolejność, widoczne materiały i slider najnowszych (do 8, bez archiwalnych, od 3). */
    private function libraryData(Request $request, Collection $materials, bool $userCanAccessPremium): array
    {
        $filters = $this->feerFilters($request, $materials);

        if ($filters['sort'] === 'najnowsze') {
            $materials = $materials->sortByDesc(fn ($m) => [$m->created_at?->timestamp ?? 0, $m->id])->values();
        } elseif ($filters['sort'] === 'az') {
            $materials = $materials->sortBy(fn ($m) => Str::lower(Str::ascii($m->title)))->values();
        }

        $visibleIds = $materials->filter(fn ($m) => $this->matches($m, $filters))->pluck('id')->flip();

        $latest = $materials->reject(fn ($m) => $m->is_archival)
            ->sortByDesc(fn ($m) => [$m->created_at?->timestamp ?? 0, $m->id])
            ->take(self::LATEST_LIMIT)
            ->values();
        if ($latest->count() < 3) {
            $latest = collect();
        }

        return compact('materials', 'userCanAccessPremium', 'filters', 'visibleIds', 'latest');
    }

    /**
     * Odczytuje filtry z adresu; nieznane wartości są pomijane (nie psują strony ani nie ukrywają wszystkiego).
     *
     * @return array{q: string, typ: string, dla: string, temat: string, sort: string, dostep: string, active: bool}
     */
    private function feerFilters(Request $request, Collection $materials): array
    {
        $pick = function (string $key, Collection $allowed) use ($request): string {
            $value = (string) $request->query($key, '');

            return $allowed->contains($value) ? $value : '';
        };

        $filters = [
            'q' => Str::limit(trim((string) $request->query('q', '')), 100, ''),
            'typ' => $pick('typ', collect(array_keys(EducationalMaterial::TYPES))),
            'dla' => $pick('dla', $materials->pluck('target_group')->filter()->unique()),
            'temat' => $pick('temat', $materials->pluck('category')->filter()->unique()),
            'sort' => $pick('sort', collect(array_keys(self::SORTS))->filter()),
            'dostep' => $pick('dostep', collect(['free', 'paid'])),
        ];
        $filters['active'] = $filters['q'] !== '' || $filters['typ'] !== '' || $filters['dla'] !== '' || $filters['temat'] !== '' || $filters['dostep'] !== '';

        return $filters;
    }

    /** Czy materiał pasuje do filtrów (wyszukiwanie bez wielkości liter i polskich znaków — tak samo jak w skrypcie). */
    private function matches(EducationalMaterial $material, array $filters): bool
    {
        if ($filters['typ'] !== '' && $material->type !== $filters['typ']) {
            return false;
        }
        if ($filters['dla'] !== '' && $material->target_group !== $filters['dla']) {
            return false;
        }
        if ($filters['temat'] !== '' && $material->category !== $filters['temat']) {
            return false;
        }
        if (($filters['dostep'] ?? '') !== '' && ($material->isPaid() ? 'paid' : 'free') !== $filters['dostep']) {
            return false;
        }
        if ($filters['q'] !== '') {
            $haystack = Str::lower(Str::ascii($material->title . ' ' . $material->description));

            return str_contains($haystack, Str::lower(Str::ascii($filters['q'])));
        }

        return true;
    }
}
