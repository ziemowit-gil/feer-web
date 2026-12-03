<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Bip\Support\BipExporter;
use Modules\Bip\Support\BipRoles;

/** Panel → BIP: eksport całego BIP (ZIP z XML, HTML i załącznikami) i odnośnik do kopii zapasowych. */
final class BipExportController extends Controller
{
    public function index()
    {
        abort_unless(BipRoles::canApprove(auth()->user()), 403);

        return view('bip::admin.export');
    }

    public function download(BipExporter $exporter)
    {
        abort_unless(BipRoles::canApprove(auth()->user()), 403);
        $path = storage_path('app/bip-eksport-'.now()->format('Ymd-His').'-'.uniqid().'.zip');
        $exporter->export($path);

        return response()->download($path, 'bip-'.now()->format('Y-m-d').'.zip')->deleteFileAfterSend();
    }
}
