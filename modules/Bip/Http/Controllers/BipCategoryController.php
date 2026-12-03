<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BipDocument;
use Modules\Bip\Models\BipCategory;
use Modules\Bip\Support\BipSite;
use Modules\Bip\Support\SubjectMenu;

/** Strona działu menu przedmiotowego BIP: poddziały i dokumenty działu (z poddziałami). */
final class BipCategoryController extends Controller
{
    public function show(string $categorySlug)
    {
        $settings = BipSite::use();
        abort_if(BipSite::isExternal($settings) || ! SubjectMenu::available(), 404);
        SubjectMenu::ensureDefaults();

        $category = BipCategory::forCurrentSite()->where('slug', $categorySlug)->firstOrFail();
        $all = BipCategory::forCurrentSite()->get(['id', 'parent_id']);

        $documents = BipDocument::published()->forCurrentSite()
            ->whereIn('bip_category_id', $category->descendantIds($all))
            ->with(['bipCategory', 'creator'])
            ->orderBy('order')->orderByDesc('published_at')->orderBy('title')
            ->get();

        request()->attributes->set('bip_category_id', $category->id);

        return view('bip::category', [
            'category' => $category->load('children'),
            'documents' => $documents,
            'counts' => SubjectMenu::counts(),
        ]);
    }
}
