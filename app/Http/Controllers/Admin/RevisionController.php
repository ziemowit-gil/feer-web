<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BipDocument;
use App\Models\ContentBlock;
use App\Models\News;
use App\Models\Page;
use App\Models\Project;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

/**
 * Panel admin: historia wersji treści (podstrony, aktualności, działania)
 * z podglądem JSON i możliwością przywrócenia wybranej wersji.
 *
 * Metody: index(), json(), restore().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class RevisionController extends Controller
{
    /** typ => [klasa modelu, moduł, trasa edycji, etykieta, nazwa pola tytułu]. */
    private const TYPES = [
        'page'         => [Page::class, 'pages', 'admin.podstrony.edit', 'Strona'],
        'news'         => [News::class, 'news', 'admin.newsy.edit', 'Aktualność'],
        'project'      => [Project::class, 'projects', 'admin.projekty.edit', 'Działanie'],
        'bip_document' => [BipDocument::class, 'bip', 'admin.bip-dokumenty.edit', 'Dokument BIP'],
        // Treści strony „Wesprzyj nas” (ustawienia) — dostęp tylko dla administratora.
        'support'      => [SiteSetting::class, 'settings', 'admin.ustawienia.edit', 'Strona wsparcia'],
        // Blok wspólny z edytora blokowego (jedna treść na wielu stronach).
        'shared_block' => [ContentBlock::class, 'pages', 'admin.edytor-blokowy.edit', 'Blok wspólny'],
        // Warsztat z oferty Kreatywnych (Mikrooferta) — panel oferty jest w grupie uprawnień „Strony”.
        'offer_item'   => [\App\Models\KreatywniOfferItem::class, 'pages', 'admin.kreatywni-oferty.warsztaty.edit', 'Warsztat z oferty'],
        // Wpis bloga (moduł Blog, osobna baza; wersje w głównej bazie).
        'blog_article' => [\Modules\Blog\Models\BlogArticle::class, 'blog', 'admin.wiem-feer.edit', 'Wpis bloga'],
    ];

    /** Historia zmian danego rekordu — lista wersji z różnicami względem bieżącej. */
    public function index(string $type, int $id)
    {
        $model = $this->resolve($type, $id);
        [, , $editRoute, $label] = self::TYPES[$type];

        $revisions = $model->revisions()->with('user')->get();

        return view('admin.revisions.index', [
            'model' => $model,
            'type' => $type,
            'label' => $label,
            'editUrl' => $this->editUrl($type, $editRoute, $model),
            'revisions' => $revisions,
            'fields' => $model->revisionFields(),
        ]);
    }

    /** Lista wersji jako JSON — dla modala historii w edytorze treści. */
    public function json(string $type, int $id): JsonResponse
    {
        $model = $this->resolve($type, $id);

        $revisions = $model->revisions()->with('user')->get()
            ->filter(fn ($r) => isset($r->data['content']))
            ->map(fn ($r) => [
                'id'         => $r->id,
                'label'      => $r->created_at->format('d.m.Y H:i'),
                'ago'        => $r->created_at->diffForHumans(),
                'user'       => $r->user?->name ?? '—',
                'content'    => $r->data['content'],
                // Drzewo bloków (wersje z edytora blokowego) — edytor przywraca bloki zamiast przerabiać HTML.
                'blocks'     => is_array($r->data['blocks'] ?? null) ? $r->data['blocks'] : ($r->data['data']['blocks'] ?? null),
                'word_count' => str_word_count(strip_tags($r->data['content'] ?? '')),
            ])
            ->values();

        return response()->json($revisions);
    }

    /** Przywróć wskazaną wersję (tworzy nową bieżącą wersję z jej treścią). */
    public function restore(string $type, int $id, int $revision)
    {
        $model = $this->resolve($type, $id);

        $rev = $model->revisions()->findOrFail($revision);
        $model->restoreRevision($rev);

        [, , $editRoute] = self::TYPES[$type];

        // Przywrócenie z „Historii” w karcie strony (widok drzewa) wraca do drzewa z tą stroną.
        if ($type === 'page' && request('wroc') === 'drzewo') {
            return redirect()->route('admin.podstrony.index', ['wybrana' => $model->id])
                ->with('status', 'Przywrócono wcześniejszą wersję treści strony.');
        }

        return redirect($this->editUrl($type, $editRoute, $model))
            ->with('status', 'Przywrócono wcześniejszą wersję treści.');
    }

    /** Adres edycji rekordu; ustawienia serwisu nie mają parametru trasy — otwieramy zakładkę „Wesprzyj nas”. */
    private function editUrl(string $type, string $route, Model $model): string
    {
        return match ($type) {
            'support' => route($route, ['tab' => 'support']),
            'shared_block' => route($route, ['shared', $model->id]),
            'offer_item' => route($route, [$model->kreatywni_offer_id, $model->id]),
            default => route($route, $model),
        };
    }

    private function resolve(string $type, int $id): Model
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        [$class, $module] = self::TYPES[$type];
        abort_unless(auth()->user()->canAccessModule($module), 403);
        // Ustawienia serwisu może zmieniać wyłącznie administrator (także przywracać ich wersje).
        abort_if($type === 'support' && ! auth()->user()->isAdmin(), 403);

        abort_unless(class_exists($class), 404);
        $model = $class::findOrFail($id);
        abort_if($model instanceof \App\Models\KreatywniOfferItem
            && (int) $model->offer?->site_id !== (int) SiteSetting::current()->getKey(), 404);
        abort_if($model instanceof ContentBlock && (! $model->isShared() || (int) $model->site_id !== (int) SiteSetting::current()->id), 404);

        return $model;
    }
}
