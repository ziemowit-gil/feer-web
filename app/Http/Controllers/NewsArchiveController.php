<?php

namespace App\Http\Controllers;

use App\Models\JobOffer;
use App\Models\News;
use App\Models\Page;
use App\Models\VolunteerAd;
use Illuminate\Support\Collection;

class NewsArchiveController extends Controller
{
    public function index()
    {
        // Treści archiwalne — opublikowane natywnie w nowym CMS, potem zarchiwizowane albo po dacie ważności (HasExpiry)
        $archived = News::where('is_legacy', false)
            ->where('is_published', true)
            ->where(fn ($q) => $q->where('is_archived', true)->orWhere(fn ($e) => $e->expiredToArchive()))
            ->with(['category'])
            ->orderByDesc('published_at')
            ->paginate(12, ['*'], 'arch')
            ->withQueryString();

        // Treści ze starej strony — zaimportowane z feer-demo.2clicks.pl
        $legacy = News::where('is_legacy', true)
            ->where('is_published', true)
            ->with(['category'])
            ->orderByDesc('published_at')
            ->paginate(12, ['*'], 'leg')
            ->withQueryString();

        $expired = $this->expiredEntries();

        // Szablon FEER ma własny układ archiwum (przyciski zakresu + płaskie wiersze).
        $view = \App\Models\SiteSetting::current()->site_template === 'feer' ? 'news.archiwum-feer' : 'news.archiwum';

        return view($view, compact('archived', 'legacy', 'expired'));
    }

    /** Zakończone nabory, oferty i strony, którym minęła data ważności z akcją „do archiwum”. */
    private function expiredEntries(): Collection
    {
        $pages = Page::forCurrentSite()->live()->expiredToArchive()->where('is_disabled', false)->limit(200)->get()
            ->reject(fn (Page $p) => $p->requiresAccess())
            ->map(fn (Page $p) => ['model' => $p, 'title' => $p->title, 'url' => $p->publicUrl(),
                'kind' => match ($p->type) { 'recruitment' => 'Nabór', 'tender' => 'Zapytanie ofertowe', default => 'Strona' }]);
        $offers = \Illuminate\Support\Facades\Route::has('praca.show')
            ? JobOffer::where('is_published', true)->expiredToArchive()->limit(200)->get()
                ->map(fn (JobOffer $o) => ['model' => $o, 'title' => $o->title, 'url' => route('praca.show', $o), 'kind' => 'Oferta pracy'])
            : collect();
        $ads = \Illuminate\Support\Facades\Route::has('volunteer.show')
            ? VolunteerAd::where('is_published', true)->expiredToArchive()->limit(200)->get()
                ->map(fn (VolunteerAd $a) => ['model' => $a, 'title' => $a->title, 'url' => route('volunteer.show', $a), 'kind' => 'Wolontariat'])
            : collect();

        return $pages->concat($offers)->concat($ads)
            ->sortByDesc(fn ($row) => $row['model']->expiryMoment()?->getTimestamp() ?? 0)->values();
    }
}
