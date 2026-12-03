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
    private const COLUMNS = ['author_name', 'produced_at'];

    /** @return array<string, array<int, mixed>> */
    public static function rules(Request $request): array
    {
        $updating = (bool) $request->route('bipDocument');

        return [
            'author_name' => ['nullable', 'string', 'max:255'],
            'produced_at' => ['nullable', 'date'],
            // Przy edycji powód zmiany jest obowiązkowy — widzi go obywatel w rejestrze wersji.
            'change_reason' => [$updating ? 'required' : 'nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return [
            'author_name' => 'wytworzył',
            'produced_at' => 'data wytworzenia',
            'change_reason' => 'powód zmiany',
        ];
    }

    /** Odfiltrowuje pola modułu, których nie ma w bazie, i pola, które nie są kolumnami. */
    public static function data(array $data): array
    {
        unset($data['change_reason']);
        foreach (self::COLUMNS as $column) {
            if (array_key_exists($column, $data) && ! BipSchema::document($column)) {
                unset($data[$column]);
            }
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
    }
}
