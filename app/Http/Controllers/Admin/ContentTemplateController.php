<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentTemplate;
use Illuminate\Http\Request;

/**
 * Panel admin: szablony treści wielokrotnego użycia w formularzach (JSON API dla edytora).
 *
 * Metody: index(), manage(), load(), store(), storeFromPage(), update(), destroy().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class ContentTemplateController extends Controller
{
    /** Listowanie szablonów danego typu — zwraca JSON (dla JS w formularzu). */
    public function index(Request $request)
    {
        $type = $request->query('type');

        $templates = ContentTemplate::when($type, fn ($q) => $q->where('type', $type))
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return response()->json($templates);
    }

    /** Strona zarządzania szablonami (podgląd + usuwanie). */
    public function manage()
    {
        $templates = ContentTemplate::orderBy('type')->orderBy('name')->get();

        return view('admin.content-templates.index', compact('templates'));
    }

    /** Załaduj dane szablonu jako JSON (wywoływane przez JS w formularzu). */
    public function load(ContentTemplate $template)
    {
        return response()->json($template->data);
    }

    /** Zapisz nowy szablon z danych przesłanych przez formularz. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'in:news,event,volunteer_ad,page'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:300'],
            'data' => ['present', 'array'],
        ]);
        if (! self::hasDescriptionColumn()) {
            unset($data['description']);
        }

        // Szablon z edytora blokowego: bloki czyścimy i dokładamy z nich HTML, żeby działał też w klasycznym edytorze.
        if (is_array($data['data']['blocks'] ?? null)) {
            $data['data']['blocks'] = \App\Support\BlockRenderer::normalize($data['data']['blocks']);
            $data['data']['content'] = \App\Support\BlockRenderer::render($data['data']['blocks']);
        }

        ContentTemplate::create($data);

        $savedName = $data['name'];

        return response()->json(['status' => "Szablon \u{201E}{$savedName}\u{201D} został zapisany."]);
    }

    /**
     * Strona → szablon układu bloków (Block Preset): bloki strony stają się szablonem stron
     * do wyboru przy tworzeniu strony i do wstawienia w edytorze blokowym.
     */
    public function storeFromPage(Request $request, \App\Models\Page $page)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);
        $blocks = ContentTemplate::pageBlocksOf($page);
        if (! $blocks) {
            return back()->with('error', 'Ta strona nie ma treści w blokach — otwórz ją w edytorze blokowym i zapisz, potem zapisz układ jako szablon.');
        }

        ContentTemplate::create(array_filter([
            'type' => 'page',
            'name' => $data['name'],
            'description' => self::hasDescriptionColumn() ? ($data['description'] ?? null) : null,
            'data' => ['blocks' => $blocks, 'content' => \App\Support\BlockRenderer::render($blocks)],
        ], fn ($v) => $v !== null));

        return back()->with('status', "Zapisano szablon układu \u{201E}{$data['name']}\u{201D} (".count($blocks).' bl.). Wybierzesz go przy tworzeniu strony albo wstawisz w edytorze blokowym.');
    }

    /** Zmiana nazwy i opisu szablonu (strona zarządzania szablonami). */
    public function update(Request $request, ContentTemplate $template)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);
        if (! self::hasDescriptionColumn()) {
            unset($data['description']);
        }
        $template->update($data);

        return back()->with('status', "Zapisano szablon \u{201E}{$template->name}\u{201D}.");
    }

    private static function hasDescriptionColumn(): bool
    {
        static $has = null;

        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('content_templates', 'description');
    }

    /** Usuń szablon. */
    public function destroy(Request $request, ContentTemplate $template)
    {
        $name = $template->name;
        $template->delete();

        if ($request->expectsJson()) {
            return response()->json(['status' => "Szablon \u{201E}{$name}\u{201D} został usunięty."]);
        }

        return redirect()->back()->with('status', "Szablon \u{201E}{$name}\u{201D} został usunięty.");
    }
}
