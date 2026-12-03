<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use App\Models\BipDocument;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Metadane załączników BIP: format i rozmiar wykrywane z pliku, data wytworzenia i autor z formularza
 * (custom_properties w media), tekst do wyszukiwarki (bip_documents.attachments_text) i flaga „skan”.
 */
final class Attachments
{
    public const FORMATS = [
        'pdf' => 'PDF', 'doc' => 'Word (DOC)', 'docx' => 'Word (DOCX)', 'odt' => 'OpenDocument (ODT)',
        'xls' => 'Excel (XLS)', 'xlsx' => 'Excel (XLSX)', 'ods' => 'OpenDocument (ODS)', 'csv' => 'CSV',
        'zip' => 'ZIP', 'jpg' => 'JPG', 'jpeg' => 'JPG', 'png' => 'PNG', 'webp' => 'WebP', 'txt' => 'TXT',
    ];

    /** @return array<string, array<int, mixed>> */
    public static function rules(): array
    {
        return [
            'file_author' => ['nullable', 'string', 'max:255'],
            'file_produced_at' => ['nullable', 'date'],
            'files_meta' => ['nullable', 'array'],
            'files_meta.*.author' => ['nullable', 'string', 'max:255'],
            'files_meta.*.produced_at' => ['nullable', 'date'],
        ];
    }

    /** Po zapisie plików: metadane nowych (z pól „dla dodawanych plików”) i zmienionych, tekst do wyszukiwarki. */
    public static function sync(BipDocument $document, Request $request, array $newMediaIds): void
    {
        $meta = (array) $request->input('files_meta', []);
        foreach ($document->getMedia('files') as $media) {
            $changed = false;
            if (in_array($media->id, $newMediaIds, true)) {
                $media->setCustomProperty('author', trim((string) $request->input('file_author')) ?: null);
                $media->setCustomProperty('produced_at', $request->input('file_produced_at') ?: null);
                self::analyse($media);
                $changed = true;
            } elseif (isset($meta[$media->id])) {
                $media->setCustomProperty('author', trim((string) ($meta[$media->id]['author'] ?? '')) ?: null);
                $media->setCustomProperty('produced_at', ($meta[$media->id]['produced_at'] ?? null) ?: null);
                $changed = true;
            }
            if (! $media->hasCustomProperty('text_chars')) {
                self::analyse($media);
                $changed = true;
            }
            if ($changed) {
                $media->save();
            }
        }

        self::reindex($document);
    }

    /** Tekst pliku: liczba znaków i flaga skanu w media, sam tekst w osobnym pliku obok (nie w JSON-ie media). */
    public static function analyse(Media $media): void
    {
        $text = '';
        $path = $media->getPath();
        if (is_file($path)) {
            $text = AttachmentText::extract($path, (string) $media->extension);
        }
        $media->setCustomProperty('text_chars', mb_strlen($text));
        $media->setCustomProperty('scan', strtolower((string) $media->extension) === 'pdf' && mb_strlen($text) < 20);
        $media->setCustomProperty('text', mb_substr($text, 0, 200000));
    }

    public static function reindex(BipDocument $document): void
    {
        if (! BipSchema::document('attachments_text')) {
            return;
        }
        $text = $document->getMedia('files')->map(fn (Media $m) => $m->file_name.' '.(string) $m->getCustomProperty('text', ''))->implode("\n");
        $document->newQuery()->whereKey($document->id)->update(['attachments_text' => $text !== '' ? $text : null]);
    }

    public static function format(Media $media): string
    {
        return self::FORMATS[strtolower((string) $media->extension)] ?? strtoupper((string) $media->extension);
    }

    public static function isScan(Media $media): bool
    {
        return (bool) $media->getCustomProperty('scan', false);
    }
}
