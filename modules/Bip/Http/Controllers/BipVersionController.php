<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BipDocument;
use App\Models\ContentRevision;
use Modules\Bip\Support\BipSite;

/**
 * Publiczny rejestr wersji dokumentu BIP: obywatel widzi każdą wersję informacji z datą, redaktorem
 * i powodem zmiany oraz może otworzyć jej treść.
 */
final class BipVersionController extends Controller
{
    public function index(string $bipSlug)
    {
        $document = $this->document($bipSlug);
        $revisions = $document->revisions()->reorder()->orderByDesc('id')->with('user')->get();

        return view('bip::versions.index', ['bipDocument' => $document, 'revisions' => $revisions]);
    }

    public function show(string $bipSlug, int $revision)
    {
        $document = $this->document($bipSlug);
        $all = $document->revisions()->reorder()->orderBy('id')->pluck('id')->values();
        $rev = ContentRevision::with('user')
            ->where('revisionable_type', $document->getMorphClass())
            ->where('revisionable_id', $document->id)
            ->findOrFail($revision);

        return view('bip::versions.show', [
            'bipDocument' => $document,
            'revision' => $rev,
            'number' => $all->search($rev->id) + 1,
            'isCurrent' => $all->last() === $rev->id,
        ]);
    }

    private function document(string $slug): BipDocument
    {
        $settings = BipSite::use();
        abort_if(BipSite::isExternal($settings), 404);

        $document = BipDocument::forCurrentSite()->where('slug', $slug)->firstOrFail();
        abort_unless($document->isPubliclyVisible(), 404);

        return $document;
    }
}
