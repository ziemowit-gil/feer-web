<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BipDocument;
use Modules\Bip\Support\Archive;
use Modules\Bip\Support\BipSchema;

/** Panel: przywrócenie dokumentu BIP z archiwum. */
final class BipArchiveController extends Controller
{
    public function restore(BipDocument $bipDocument)
    {
        abort_unless(BipSchema::document('archived_at'), 404);
        Archive::restore($bipDocument);

        return back()->with('status', 'Dokument BIP "'.$bipDocument->title.'" przywrócono z archiwum.');
    }
}
