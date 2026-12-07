<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EducationalMaterial;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Panel admin: CRUD materiałów edukacyjnych (PDF, wideo, scenariusze) z obsługą MediaLibrary.
 *
 * Metody: index(), create(), store(), edit(), update(), destroy().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class EducationalMaterialController extends Controller
{
    /** Wyświetla listę materiałów edukacyjnych. */
    public function index(Request $request)
    {
        // ?dostep=paid|free — widok „Materiały płatne” / „Bezpłatne” z pulpitu sklepu.
        $access = in_array($request->query('dostep'), ['paid', 'free'], true) ? $request->query('dostep') : null;
        $materials = EducationalMaterial::orderBy('order')->orderBy('title')
            ->when($access === 'paid', fn ($q) => $q->where('price_grosze', '>', 0))
            ->when($access === 'free', fn ($q) => $q->where(fn ($w) => $w->whereNull('price_grosze')->orWhere('price_grosze', '<=', 0)))
            ->get();

        return view('admin.educational-materials.index', compact('materials'));
    }

    /** Wyświetla formularz dodawania nowego materiału edukacyjnego. */
    public function create()
    {
        return view('admin.educational-materials.form', ['material' => new EducationalMaterial]);
    }

    /** Zapisuje nowy materiał edukacyjny wraz z plikiem PDF (jeśli dotyczy). */
    public function store(Request $request)
    {
        $data = $this->validated($request, isCreate: true);
        unset($data['file']);

        $material = EducationalMaterial::create($data);

        if ($request->hasFile('file')) {
            $material->addMediaFromRequest('file')->toMediaCollection('file');
        }
        $material->refresh()->syncFileDisk();

        $this->syncThumbnail($request, $material, fileChanged: $request->hasFile('file'));

        return redirect()->route('admin.materialy-edukacyjne.index')->with('status', 'Materiał został dodany.');
    }

    /** Wyświetla formularz edycji materiału edukacyjnego. */
    public function edit(EducationalMaterial $material)
    {
        return view('admin.educational-materials.form', compact('material'));
    }

    /** Aktualizuje materiał edukacyjny, opcjonalnie zastępuje plik PDF. */
    public function update(Request $request, EducationalMaterial $material)
    {
        $data = $this->validated($request, isCreate: false);
        unset($data['file']);

        $material->update($data);

        if ($request->hasFile('file')) {
            $material->addMediaFromRequest('file')->toMediaCollection('file');
        }
        $material->refresh()->syncFileDisk();

        $this->syncThumbnail($request, $material, fileChanged: $request->hasFile('file') || $request->boolean('refresh_thumbnail'));

        return redirect()->route('admin.materialy-edukacyjne.index')->with('status', 'Materiał został zaktualizowany.');
    }

    /** Usuwa materiał edukacyjny. */
    public function destroy(EducationalMaterial $material)
    {
        $material->delete();

        return redirect()->route('admin.materialy-edukacyjne.index')->with('status', 'Materiał został usunięty.');
    }

    /** Akcje zbiorcze: publish, unpublish, delete. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:publish,unpublish,delete'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer'],
        ]);

        $materials = EducationalMaterial::whereIn('id', $data['ids'])->get();

        if ($materials->isEmpty()) {
            return back()->with('error', 'Nie znaleziono materiałów.');
        }

        $count = $materials->count();

        match ($data['action']) {
            'publish'   => EducationalMaterial::whereIn('id', $materials->pluck('id'))->update(['is_published' => true]),
            'unpublish' => EducationalMaterial::whereIn('id', $materials->pluck('id'))->update(['is_published' => false]),
            'delete'    => $materials->each->delete(),
        };

        $message = match ($data['action']) {
            'publish'   => "Opublikowano materiałów: {$count}.",
            'unpublish' => "Cofnięto publikację materiałów: {$count}.",
            'delete'    => "Usunięto materiałów: {$count}.",
        };

        activity('cms')
            ->causedBy(auth()->user())
            ->withProperty('ids', $materials->pluck('id'))
            ->event('bulk_' . ($data['action'] === 'delete' ? 'deleted' : $data['action'] . 'd'))
            ->log("EducationalMaterial bulk_{$data['action']} ({$count})");

        return back()->with('status', $message);
    }

    /**
     * Miniaturka PDF: tworzona przy wgraniu pliku i na żądanie („Odśwież miniaturkę”), dorabiana,
     * gdy jej brak; usuwana, gdy materiał nie ma pliku (np. zmieniony na nagranie).
     */
    private function syncThumbnail(Request $request, EducationalMaterial $material, bool $fileChanged): void
    {
        $material->refresh();

        if (! $material->hasFile() || ! $material->getFirstMedia('file')) {
            $material->clearMediaCollection('thumbnail');

            return;
        }

        if ($fileChanged || ! $material->getFirstMedia('thumbnail')) {
            $material->refreshPdfThumbnail($request->string('thumbnail_data')->toString() ?: null);
        }
    }

    private function validated(Request $request, bool $isCreate): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'target_group' => ['required', Rule::in(array_keys(EducationalMaterial::TARGET_GROUPS))],
            'category' => ['nullable', Rule::in(array_keys(EducationalMaterial::CATEGORIES))],
            'type' => ['required', Rule::in(array_keys(EducationalMaterial::TYPES))],
            'video_url' => ['required_if:type,video', 'nullable', 'url', 'max:255'],
            'file' => [
                $isCreate ? 'required_if:type,pdf,scenariusz' : 'nullable',
                'nullable', 'file', 'mimes:pdf', 'max:10240',
            ],
            'order' => ['nullable', 'integer', 'min:0'],
            'price_pln' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'thumbnail_data' => ['nullable', 'string', 'max:3000000'],
            'visible_from' => ['nullable', 'date_format:Y-m-d'],
            'window_series' => ['nullable', 'string', 'regex:/^'.\App\Support\MaterialWindows::SERIES_PATTERN.'$/'],
        ], [
            'window_series.regex' => 'Seria okienek: małe litery bez polskich znaków, cyfry i łączniki, np. adwent-2026.',
        ]);
        unset($data['thumbnail_data']);

        $data['order'] = $data['order'] ?? 0;
        $data['visible_from'] = $data['visible_from'] ?? null;
        $data['window_series'] = filled($data['window_series'] ?? null) ? $data['window_series'] : null;
        if (! EducationalMaterial::hasRevealColumns()) {
            unset($data['visible_from'], $data['window_series']);
        }
        $data['is_published'] = $request->boolean('is_published');
        $data['is_archival'] = $request->boolean('is_archival');
        $data['is_premium'] = $request->boolean('is_premium');
        $data['price_grosze'] = ($data['price_pln'] ?? null) !== null ? (int) round($data['price_pln'] * 100) : null;
        unset($data['price_pln']);

        if ($data['type'] !== 'video') {
            $data['video_url'] = null;
        }

        return $data;
    }
}
