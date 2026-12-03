<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BipDocument;
use Modules\Bip\Support\BipSchema;
use Modules\Bip\Support\BipSite;

/** Publiczne archiwum BIP: informacje przeniesione do archiwum (nic się nie kasuje). */
final class BipArchiveController extends Controller
{
    public function index()
    {
        $settings = BipSite::use();
        abort_if(BipSite::isExternal($settings) || ! BipSchema::document('archived_at'), 404);

        $documents = BipDocument::archived()->forCurrentSite()
            ->orderByDesc('archived_at')
            ->paginate((int) config('bip-module.per_page', 20));

        return view('bip::archive', compact('documents'));
    }
}
