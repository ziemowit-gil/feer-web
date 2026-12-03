<?php

namespace App\Http\Controllers\Bip;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\AnnualReport;
use App\Models\BipDocument;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

/**
 * Publiczne widoki BIP: lista dokumentów, szczegół dokumentu i rejestr zmian.
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class BipController extends Controller
{
    /**
     * Strona /bip. Tryb wbudowany: lista dokumentów + ostatnie zmiany.
     * Tryb zewnętrzny: intro + przycisk do zewnętrznego BIP.
     */
    public function index(Request $request)
    {
        $settings = $this->useBipSite();

        // Nagłówek i menu boczne BIP zaznaczają „Stronę główną BIP" — także wtedy,
        // gdy to strona główna witryny BIP (HomeController), a nie trasa /bip.
        $request->attributes->set('bip_home', true);
        $isExternal = ($settings->bip_mode ?? 'internal') === 'external';

        $documents = collect();
        $recentChanges = collect();
        $reports = collect();
        $q = trim((string) $request->query('q', ''));
        $lastUpdate = null;

        if (! $isExternal) {
            $lastUpdate = BipDocument::published()->forCurrentSite()->max('updated_at');

            // Opcja: sprawozdania roczne z modułu „Sprawozdania" w BIP (wyszukiwane po roku i słowach „sprawozdanie", „finansowe", „merytoryczne").
            if (($settings->bip_show_reports ?? true) && $settings->isModuleEnabled('reports')) {
                $reports = AnnualReport::published()->with('media')->get();
                if ($q !== '') {
                    $needle = mb_strtolower($q);
                    $reports = $reports->filter(fn ($r) => str_contains((string) $r->year, $needle)
                        || str_contains('sprawozdanie roczne merytoryczne finansowe', $needle)
                        || str_contains($needle, 'sprawozd'))->values();
                }
            }

            // Wyszukiwarka BIP (wymóg rozporządzenia): tytuł, streszczenie i treść dokumentów.
            $documents = BipDocument::published()
                ->forCurrentSite()
                ->when($q !== '', function ($query) use ($q) {
                    $like = '%'.addcslashes($q, '%_\\').'%';
                    $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('summary', 'like', $like)->orWhere('content', 'like', $like)
                        // Moduł BIP: także tekst załączników PDF/DOCX (pełne wyszukiwanie z filtrami: /bip/szukaj).
                        ->when(\Modules\Bip\Support\BipSchema::document('attachments_text'), fn ($a) => $a->orWhere('attachments_text', 'like', $like)));
                })
                ->orderBy('category')
                ->orderBy('order')
                ->orderBy('title')
                ->with(['creator', 'updater', 'media'])
                ->get()
                ->groupBy('category');

            $recentChangeIds = $documents->flatten()->pluck('id');

            $recentChanges = Activity::where('subject_type', BipDocument::class)
                ->whereIn('subject_id', $this->siteDocumentIds())
                ->where('log_name', 'cms')
                ->with('causer')
                ->latest()
                ->limit(8)
                ->get();
        }

        $lastUpdate = $lastUpdate ? \Illuminate\Support\Carbon::parse($lastUpdate) : null;

        return view('bip', compact('documents', 'isExternal', 'recentChanges', 'q', 'lastUpdate', 'reports'));
    }

    /** Instrukcja korzystania z BIP (wymóg rozporządzenia w sprawie BIP). */
    public function instructions()
    {
        return view('bip.instructions', ['isExternal' => ($this->useBipSite()->bip_mode ?? 'internal') === 'external']);
    }

    /** Wyświetla treść pojedynczego dokumentu BIP z historią edycji. */
    public function show(string $bipSlug)
    {
        $settings = $this->useBipSite();

        if (($settings->bip_mode ?? 'internal') === 'external') {
            return redirect()->to(bip_route('bip'));
        }

        $bipDocument = BipDocument::forCurrentSite()->where('slug', $bipSlug)->firstOrFail();

        // Zaplanowana publikacja (harmonogram) jeszcze niewidoczna; archiwalna — widoczna z oznaczeniem.
        abort_unless($bipDocument->isPubliclyVisible(), 404);

        $bipDocument->load(['creator', 'updater', 'media']);

        $history = Activity::where('subject_type', BipDocument::class)
            ->where('log_name', 'cms')
            ->where('subject_id', $bipDocument->id)
            ->with('causer')
            ->latest()
            ->get();

        return view('bip.show', compact('bipDocument', 'history'));
    }

    /** Publiczny rejestr zmian BIP (tylko w trybie wbudowanym). */
    public function changeLog(Request $request)
    {
        $settings = $this->useBipSite();

        if (($settings->bip_mode ?? 'internal') === 'external') {
            return redirect()->to(bip_route('bip'));
        }

        $entries = Activity::where('subject_type', BipDocument::class)
            ->whereIn('subject_id', $this->siteDocumentIds())
            ->where('log_name', 'cms')
            ->with('causer')
            ->latest()
            ->paginate(50);

        $documentMap = BipDocument::withTrashed()
            ->whereIn('id', $entries->pluck('subject_id')->unique())
            ->pluck('slug', 'id');

        return view('bip.changelog', compact('entries', 'documentMap'));
    }

    /**
     * Gdy witryna ma w sieci osobną witrynę BIP (np. bip.feer.org.pl), jej adresy
     * /bip… pokazują BIP tej witryny — te same dokumenty, logo i nagłówek co pod
     * jej własnym adresem — z linkami zostającymi pod /bip (patrz bip_route()).
     */
    private function useBipSite(): SiteSetting
    {
        $settings = SiteSetting::current();
        $bipSite = $settings->bipSite();

        if (! $bipSite || $bipSite->is($settings)) {
            return $settings;
        }

        app()->instance(SiteSetting::CURRENT_SITE_BINDING, $bipSite);
        request()->attributes->set('bip_mounted', true);

        return $bipSite;
    }

    /** Identyfikatory dokumentów BIP bieżącej witryny (także usuniętych) — do rejestru zmian. */
    private function siteDocumentIds()
    {
        // Bez dokumentów z publikacją zaplanowaną na przyszłość (harmonogram modułu BIP) — ich tytuł nie może wyprzedzić publikacji.
        return BipDocument::withTrashed()->forCurrentSite()
            ->when(\Modules\Bip\Support\BipSchema::document('archived_at'), fn ($q) => $q->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now())))
            ->select('id');
    }
}
