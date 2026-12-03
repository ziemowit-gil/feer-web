<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BipDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Bip\Models\BipCategory;
use Modules\Bip\Support\BipSchema;
use Modules\Bip\Support\BipSite;
use Modules\Bip\Support\SubjectMenu;

/**
 * Wyszukiwarka pełnotekstowa BIP (wymóg rozporządzenia): tytuł, skrót, treść i tekst załączników PDF/DOCX,
 * z filtrami po dacie udostępnienia i dziale (z poddziałami), opcjonalnie także w archiwum.
 * Każde słowo zapytania musi wystąpić (AND), wielkość liter bez znaczenia.
 */
final class BipSearchController extends Controller
{
    public function index(Request $request)
    {
        $settings = BipSite::use();
        abort_if(BipSite::isExternal($settings), 404);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'od' => ['nullable', 'date'],
            'do' => ['nullable', 'date'],
            'dzial' => ['nullable', 'integer'],
            'archiwum' => ['nullable', 'boolean'],
        ]);
        $q = trim((string) ($filters['q'] ?? ''));
        $words = array_values(array_filter(preg_split('/\s+/u', mb_strtolower($q)) ?: [], fn ($w) => mb_strlen($w) >= 2));
        $searched = $q !== '' || ! empty($filters['od']) || ! empty($filters['do']) || ! empty($filters['dzial']);

        $results = null;
        if ($searched) {
            $withArchive = (bool) ($filters['archiwum'] ?? false) && BipSchema::document('archived_at');
            $query = BipDocument::forCurrentSite()
                ->when($withArchive,
                    fn ($q) => $q->where(fn ($w) => $w->published()->orWhere(fn ($a) => $a->archived())),
                    fn ($q) => $q->published());

            $columns = ['title', 'summary', 'content'];
            if (BipSchema::document('attachments_text')) {
                $columns[] = 'attachments_text';
            }
            foreach ($words as $word) {
                $like = '%'.addcslashes($word, '%_\\').'%';
                $query->where(function ($w) use ($columns, $like) {
                    foreach ($columns as $column) {
                        $w->orWhereRaw('LOWER('.$column.') LIKE ?', [$like]);
                    }
                });
            }
            if (! empty($filters['od'])) {
                $query->where(fn ($w) => $w->where('published_at', '>=', Carbon::parse($filters['od'])->startOfDay())->orWhere(fn ($n) => $n->whereNull('published_at')->where('created_at', '>=', Carbon::parse($filters['od'])->startOfDay())));
            }
            if (! empty($filters['do'])) {
                $query->where(fn ($w) => $w->where('published_at', '<=', Carbon::parse($filters['do'])->endOfDay())->orWhere(fn ($n) => $n->whereNull('published_at')->where('created_at', '<=', Carbon::parse($filters['do'])->endOfDay())));
            }
            if (! empty($filters['dzial']) && SubjectMenu::available()) {
                $category = BipCategory::forCurrentSite()->find($filters['dzial']);
                $query->whereIn('bip_category_id', $category ? $category->descendantIds() : [0]);
            }

            $results = $query->orderByDesc('published_at')->orderBy('title')
                ->paginate((int) config('bip-module.per_page', 20))->withQueryString();
        }

        return view('bip::search', [
            'q' => $q,
            'words' => $words,
            'filters' => $filters,
            'results' => $results,
            'categoryOptions' => SubjectMenu::options(),
        ]);
    }

    /** Fragment tekstu wokół pierwszego trafienia z wyróżnieniem <mark> (tekst escapowany). */
    public static function snippet(BipDocument $doc, array $words): array
    {
        $sources = [
            'treść' => trim(html_entity_decode(strip_tags((string) $doc->summary.' '.(string) $doc->content), ENT_QUOTES, 'UTF-8')),
        ];
        if (BipSchema::document('attachments_text')) {
            $sources['załącznik'] = (string) $doc->attachments_text;
        }
        foreach ($sources as $where => $text) {
            $text = preg_replace('/\s+/u', ' ', $text) ?? '';
            foreach ($words as $word) {
                $pos = mb_stripos($text, $word);
                if ($pos !== false) {
                    $start = max(0, $pos - 80);
                    $fragment = ($start > 0 ? '…' : '').mb_substr($text, $start, 220).(mb_strlen($text) > $start + 220 ? '…' : '');
                    $html = e($fragment);
                    foreach ($words as $w) {
                        $html = preg_replace('/('.preg_quote(e($w), '/').')/iu', '<mark>$1</mark>', $html) ?? $html;
                    }

                    return [$where, $html];
                }
            }
        }

        return ['', e(mb_substr(strip_tags((string) ($doc->summary ?: $doc->content)), 0, 200))];
    }
}
