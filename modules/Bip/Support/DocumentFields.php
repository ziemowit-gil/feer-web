<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use App\Models\BipDocument;
use Illuminate\Http\Request;

/**
 * Pola modułu BIP w formularzu dokumentu (panel → Dokumenty BIP): metryczka, powód zmiany i dalsze funkcje modułu.
 * Kontroler w aplikacji (App\Http\Controllers\Bip\BipDocumentController) woła rules(), data() i beforeSave().
 */
final class DocumentFields
{
    /** Kolumny modułu w bip_documents (zapisywane tylko, gdy są w bazie). */
    private const COLUMNS = ['author_name', 'produced_at', 'bip_category_id', 'archived_at', 'archive_reason'];

    /** @return array<string, array<int, mixed>> */
    public static function rules(Request $request): array
    {
        $updating = (bool) $request->route('bipDocument');

        return [
            'bip_category_id' => SubjectMenu::available()
                ? array_values(array_filter(['nullable', 'integer', \Illuminate\Validation\Rule::exists('bip_categories', 'id')->where('site_id', \App\Models\SiteSetting::current()->id),
                    // Redaktor przypisany do działów zapisuje tylko w nich.
                    ($allowed = BipRoles::allowedCategoryIds($request->user())) !== null ? \Illuminate\Validation\Rule::in($allowed) : null]))
                : ['nullable'],
            'author_name' => ['nullable', 'string', 'max:255'],
            // Harmonogram: publikacja w przyszłości i zaplanowane przeniesienie do archiwum.
            'published_at' => ['nullable', 'date'],
            'archived_at' => ['nullable', 'date', 'after_or_equal:published_at'],
            'archive_reason' => ['nullable', 'string', 'max:500'],
            'produced_at' => ['nullable', 'date'],
            // Przy edycji powód zmiany jest obowiązkowy — widzi go obywatel w rejestrze wersji.
            'change_reason' => [$updating ? 'required' : 'nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return [
            'bip_category_id' => 'dział menu przedmiotowego',
            'author_name' => 'wytworzył',
            'published_at' => 'data publikacji',
            'archived_at' => 'data przeniesienia do archiwum',
            'archive_reason' => 'powód archiwizacji',
            'produced_at' => 'data wytworzenia',
            'change_reason' => 'powód zmiany',
        ];
    }

    /** Odfiltrowuje pola modułu, których nie ma w bazie, i pola, które nie są kolumnami. */
    public static function data(array $data): array
    {
        unset($data['change_reason'], $data['file_author'], $data['file_produced_at'], $data['files_meta'], $data['a11y_override']);
        foreach (self::COLUMNS as $column) {
            if (array_key_exists($column, $data) && ! BipSchema::document($column)) {
                unset($data[$column]);
            }
        }
        // Dział wyznacza dawną kategorię (pole category), żeby stare widoki i filtry działały bez zmian.
        if (! empty($data['bip_category_id'])) {
            $category = \Modules\Bip\Models\BipCategory::find($data['bip_category_id']);
            $data['category'] = $category?->legacyKey() ?? ($data['category'] ?? 'other');
        } elseif (array_key_exists('bip_category_id', $data)) {
            $data['bip_category_id'] = null;
            $data['category'] ??= 'other';
        }
        if (array_key_exists('author_name', $data)) {
            $data['author_name'] = trim((string) $data['author_name']) ?: null;
        }

        return $data;
    }

    public static function beforeSave(BipDocument $document, Request $request): void
    {
        $reason = trim((string) $request->input('change_reason', ''));
        $document->revisionReason = $reason !== '' ? $reason : ($document->exists ? null : 'Pierwsza wersja informacji');
        if ($request->boolean('a11y_override') && $request->boolean('is_published') && AccessibilityCheck::contentIssues($request->input('content'))) {
            $document->revisionReason = trim(($document->revisionReason ?? '').' [publikacja mimo uwag dostępności]');
        }
    }
}
