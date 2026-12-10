<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OfferDocumentChangeRequest;
use App\Models\Media;
use App\Models\MediaLibrary;
use App\Models\OfferDocumentChange;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Panel: „Nowości i zmiany na 2027 rok” — lista z kolejnością (przyciski w górę / w dół i zapis po przeciągnięciu),
 * dodawanie, edycja i usuwanie zmian w ofercie i dokumentach. Na stronie pokazuje je blok „changes2027”.
 */
class OfferDocumentChangeController extends Controller
{
    public function index(Request $request)
    {
        $scope = in_array($request->query('zakres'), array_keys(OfferDocumentChange::SCOPES), true) ? $request->query('zakres') : null;

        $changes = OfferDocumentChange::forCurrentSite()->ordered()
            ->when($scope, fn ($q) => $q->where('scope', $scope))
            ->get();

        $counts = OfferDocumentChange::forCurrentSite()->selectRaw('scope, count(*) as n')->groupBy('scope')->pluck('n', 'scope');

        return view('admin.offer-changes.index', compact('changes', 'scope', 'counts'));
    }

    public function create(Request $request)
    {
        $change = new OfferDocumentChange([
            'scope' => $request->query('zakres') === 'document' ? 'document' : 'offer',
            'change_type' => 'new',
            'audience' => 'all',
            'is_published' => true,
        ]);

        return view('admin.offer-changes.form', $this->formData($change));
    }

    public function store(OfferDocumentChangeRequest $request)
    {
        $data = $request->prepared();
        $data['sort_order'] = (int) OfferDocumentChange::forCurrentSite()->max('sort_order') + 1;
        OfferDocumentChange::create($data);

        return redirect()->route('admin.zmiany-2027.index')->with('status', 'Zmiana została dodana.');
    }

    public function edit(OfferDocumentChange $change)
    {
        $this->ensureSite($change);

        return view('admin.offer-changes.form', $this->formData($change));
    }

    public function update(OfferDocumentChangeRequest $request, OfferDocumentChange $change)
    {
        $this->ensureSite($change);
        $change->update($request->prepared());

        return redirect()->route('admin.zmiany-2027.index')->with('status', 'Zmiana została zapisana.');
    }

    public function destroy(OfferDocumentChange $change)
    {
        $this->ensureSite($change);
        $change->delete();

        return redirect()->route('admin.zmiany-2027.index')->with('status', 'Zmiana została usunięta.');
    }

    /** Przesuwa pozycję o jedno miejsce w górę albo w dół (zamiana z sąsiadem). */
    public function move(Request $request, OfferDocumentChange $change)
    {
        $this->ensureSite($change);
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $ids = OfferDocumentChange::forCurrentSite()->ordered()->pluck('id')->all();
        $pos = array_search($change->id, $ids, true);
        $swap = $direction === 'up' ? $pos - 1 : $pos + 1;
        if ($pos !== false && isset($ids[$swap])) {
            [$ids[$pos], $ids[$swap]] = [$ids[$swap], $ids[$pos]];
            $this->saveOrder($ids);
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : redirect()->route('admin.zmiany-2027.index')->with('status', 'Kolejność została zmieniona.');
    }

    /** Zapis kolejności po przeciągnięciu wierszy: ids w nowym porządku. */
    public function reorder(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
        ]);

        $own = OfferDocumentChange::forCurrentSite()->pluck('id')->all();
        $ids = array_values(array_filter(array_map('intval', $data['ids']), fn ($id) => in_array($id, $own, true)));
        $this->saveOrder([...$ids, ...array_values(array_diff($own, $ids))]);

        return response()->json(['ok' => true]);
    }

    /** @param  array<int, int>  $ids */
    private function saveOrder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $i => $id) {
                // Przez model, żeby zdarzenie zapisu wyczyściło cache stron.
                OfferDocumentChange::find($id)?->fill(['sort_order' => $i + 1])->save();
            }
        });
    }

    private function ensureSite(OfferDocumentChange $change): void
    {
        abort_unless(OfferDocumentChange::forCurrentSite()->whereKey($change->id)->exists(), 404);
    }

    /** @return array<string, mixed> */
    private function formData(OfferDocumentChange $change): array
    {
        $library = MediaLibrary::query()->first();
        $documents = $library
            ? Media::query()->where('model_type', $library->getMorphClass())->where('model_id', $library->id)
                ->where(fn ($q) => $q->where('mime_type', 'not like', 'image/%')->where('mime_type', 'not like', 'video/%')->where('mime_type', 'not like', 'audio/%'))
                ->latest('id')->limit(500)->get(['id', 'name', 'file_name', 'mime_type', 'size'])
            : collect();

        $pages = Page::query()->forCurrentSite()->where('is_published', true)->orderBy('title')->limit(1000)->get(['id', 'title']);

        return compact('change', 'documents', 'pages');
    }
}
