<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use App\Models\BipDocument;

/** Archiwum BIP: przeniesienie do archiwum i przywrócenie (bez kasowania czegokolwiek). */
final class Archive
{
    public static function archive(BipDocument $document, ?string $reason = null): void
    {
        $reason = trim((string) $reason) ?: 'Informacja nieaktualna';
        $document->revisionReason = 'Przeniesienie do archiwum: '.$reason;
        $document->forceFill(['archived_at' => now(), 'archive_reason' => mb_substr($reason, 0, 500)])->save();
    }

    public static function restore(BipDocument $document): void
    {
        $document->revisionReason = 'Przywrócenie z archiwum';
        $document->forceFill(['archived_at' => null, 'archive_reason' => null])->save();
    }
}
