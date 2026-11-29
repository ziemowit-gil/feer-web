<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Modules\Donations\Services\ContentPages;

/** „Edytuj w edytorze blokowym” — zakłada (przy pierwszym razie) stronę z treścią i otwiera edytor blokowy CMS. */
class BlockContentController extends AdminController
{
    public function edit(string $owner, string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, config('donations.locales')), 404);
        abort_unless(ContentPages::validOwner($owner), 404);
        $ability = str_starts_with($owner, 'campaign:') ? 'campaigns.manage' : 'texts.manage';
        abort_unless(\Modules\Donations\Services\ModuleAccess::can(request()->user(), $ability), 403, 'Twoja rola w module nie obejmuje edycji tej strony.');
        if (! Route::has('admin.podstrony.bloki.edit')) {
            return back()->with('error', 'Edytor blokowy nie jest dostępny w tej instalacji.');
        }
        if (! request()->user()->canAccessModule('pages')) {
            return back()->with('error', 'Edytor blokowy wymaga dostępu do Stron. Poproś administratora o uprawnienie.');
        }

        return redirect()->route('admin.podstrony.bloki.edit', ContentPages::ensure($owner, $locale));
    }
}
