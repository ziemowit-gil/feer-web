<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BipDocument;
use Modules\Bip\Support\BipSite;

/** Kanał RSS BIP: ostatnio udostępnione i zmienione informacje. */
final class BipFeedController extends Controller
{
    public function __invoke()
    {
        $settings = BipSite::use();
        abort_if(BipSite::isExternal($settings), 404);

        $documents = BipDocument::published()->forCurrentSite()->latest('updated_at')->limit(30)->get();

        return response()->view('bip::feed', ['documents' => $documents, 'settings' => $settings])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
