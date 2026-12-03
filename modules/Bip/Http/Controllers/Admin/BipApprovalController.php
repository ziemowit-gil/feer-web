<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BipDocument;
use Illuminate\Http\Request;
use Modules\Bip\Support\BipRoles;
use Modules\Bip\Support\BipSchema;
use Modules\Bip\Support\Workflow;

/** Panel → BIP: do zatwierdzenia. Redaktor zatwierdzający publikuje albo odrzuca zgłoszenia ze swoich działów. */
final class BipApprovalController extends Controller
{
    public function index()
    {
        $this->authorizeApprover();
        $documents = BipRoles::scope(BipDocument::forCurrentSite()->where('pending_approval', true), auth()->user())
            ->with(['submittedBy', 'bipCategory'])->latest('updated_at')->get();

        return view('bip::admin.approvals.index', compact('documents'));
    }

    public function approve(BipDocument $bipDocument)
    {
        $this->authorizeApprover($bipDocument);
        abort_unless($bipDocument->pending_approval, 404);
        Workflow::approve($bipDocument, auth()->user());

        return redirect()->route('admin.bip-akceptacja.index')->with('status', 'Zatwierdzono i opublikowano: "'.$bipDocument->title.'".');
    }

    public function reject(Request $request, BipDocument $bipDocument)
    {
        $this->authorizeApprover($bipDocument);
        abort_unless($bipDocument->pending_approval, 404);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], [], ['reason' => 'powód odrzucenia']);
        Workflow::reject($bipDocument, auth()->user(), $data['reason']);

        return redirect()->route('admin.bip-akceptacja.index')->with('status', 'Odrzucono zgłoszenie: "'.$bipDocument->title.'".');
    }

    private function authorizeApprover(?BipDocument $document = null): void
    {
        abort_unless(BipSchema::document('pending_approval'), 404);
        abort_unless(BipRoles::canApprove(auth()->user()), 403);
        if ($document) {
            abort_unless(BipRoles::canWorkOn(auth()->user(), $document), 403);
        }
    }
}
