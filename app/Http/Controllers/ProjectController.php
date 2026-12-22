<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Project;
use App\Models\SiteSetting;

/**
 * Publiczne listy działań (bieżące, archiwalne, wg kategorii) i widok szczegółów projektu.
 *
 * Metody: index(), archive(), category(), show().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class ProjectController extends Controller
{
    /** Wyświetla listę aktywnych działań pogrupowanych wg kategorii. */
    public function index()
    {
        $categories = Category::with(['publishedProjects' => fn ($query) => $query->where('is_completed', false)])
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        $hasArchive = Project::forCurrentSite()->where('is_published', true)->where('is_completed', true)->exists();

        if (SiteSetting::current()->site_template === 'federation') {
            return view('templates.federation.projects-index', compact('categories', 'hasArchive'));
        }

        // Szablon „ready4it”: szerokie wiersze z grafiką projektu, bez podziału na kategorie.
        if (SiteSetting::current()->site_template === 'ready4it') {
            $projects = Project::forCurrentSite()->where('is_published', true)->where('is_completed', false)->whereNull('parent_id')
                ->orderBy('order')->orderBy('title')->get();

            return view('templates.ready4it.projects-index', compact('projects', 'hasArchive'));
        }

        // Szablon „pietrus”: karty działań najwyższego poziomu (bez podziału na kategorie), jak lista aktualności.
        if (SiteSetting::current()->site_template === 'pietrus') {
            $projects = Project::forCurrentSite()->where('is_published', true)->where('is_completed', false)->whereNull('parent_id')
                ->with('publishedChildren')->orderBy('order')->orderBy('title')->get();

            return view('templates.pietrus.projects-index', compact('projects', 'hasArchive'));
        }

        // Szablon „bu2”: jedna lista „Projekty” w dwóch grupach — realizowane (w trakcie, planowane) i zrealizowane.
        if (SiteSetting::current()->site_template === 'bu2') {
            $all = Project::forCurrentSite()->where('is_published', true)->whereNull('parent_id')
                ->orderBy('order')->orderBy('title')->get(['id', 'site_id', 'title', 'slug', 'status', 'is_completed', 'order']);
            [$completedProjects, $currentProjects] = $all->partition(fn (Project $p) => $p->is_completed || $p->status === 'completed');

            return view('templates.bu2.projects-index', [
                'currentProjects' => $currentProjects->values(),
                'completedProjects' => $completedProjects->values(),
            ]);
        }

        // Opcja „Nawigacja kafelkowa” (Ustawienia → Treści): działania jako duże kolorowe kafelki — w każdym szablonie.
        if (SiteSetting::current()->projects_layout === 'tiles') {
            return view('projects.index-tiles', compact('categories', 'hasArchive'));
        }

        // Szablon FEER ma własny układ listy działań (nawigacja kategorii + wiersze).
        if (SiteSetting::current()->site_template === 'feer') {
            return view('projects.index-feer', compact('categories', 'hasArchive'));
        }

        return view('projects.index', compact('categories', 'hasArchive'));
    }

    /** Wyświetla archiwum zakończonych projektów. */
    public function archive(\Illuminate\Http\Request $request)
    {
        // Filtry okresu: ?przed=RRRR-MM-DD (zakończone wcześniej lub bez daty)
        // i ?po=RRRR-MM-DD (zakończone tego dnia lub później). Zły format = brak filtra.
        $parseDate = function (?string $value): ?\Carbon\Carbon {
            try {
                return filled($value) ? \Carbon\Carbon::createFromFormat('Y-m-d', $value)->startOfDay() : null;
            } catch (\Throwable) {
                return null;
            }
        };
        $before = $parseDate($request->query('przed'));
        $after  = $parseDate($request->query('po'));

        $projects = Project::forCurrentSite()->where('is_published', true)
            ->where('is_completed', true)
            ->when($before, fn ($q) => $q->where(fn ($w) => $w->whereDate('completed_at', '<', $before)->orWhereNull('completed_at')))
            ->when($after, fn ($q) => $q->whereDate('completed_at', '>=', $after))
            ->with('category')
            ->orderByDesc('completed_at')
            ->orderBy('order')
            ->orderBy('title')
            ->get();

        $archiveFilter = match (true) {
            (bool) $before && (bool) $after => 'zrealizowane od ' . $after->translatedFormat('j F Y') . ' do ' . $before->translatedFormat('j F Y'),
            (bool) $before => 'zrealizowane przed ' . $before->translatedFormat('j F Y'),
            (bool) $after => 'zrealizowane od ' . $after->translatedFormat('j F Y'),
            default => null,
        };

        if (SiteSetting::current()->site_template === 'federation') {
            return view('templates.federation.projects-archive', compact('projects', 'archiveFilter'));
        }

        if (SiteSetting::current()->site_template === 'feer') {
            return view('projects.archive-feer', compact('projects', 'archiveFilter'));
        }

        return view('projects.archive', compact('projects', 'archiveFilter'));
    }

    /** Wyświetla działania należące do wybranej kategorii. */
    public function category(Category $category)
    {
        $category->load(['publishedProjects' => fn ($query) => $query->where('is_completed', false)]);

        if (SiteSetting::current()->site_template === 'federation') {
            return view('templates.federation.projects-category', compact('category'));
        }

        return view('projects.category', compact('category'));
    }

    /** Wyświetla stronę szczegółów opublikowanego działania z kolorem akcentu dla grupy docelowej. */
    public function show(Project $project)
    {
        abort_unless($project->is_published, 404);
        $project->load('category', 'publishedPages', 'attachments');

        // Własny kolor akcentu ma priorytet; w przeciwnym razie preset grupy docelowej.
        $brandColor = $project->accent_color ?: SiteSetting::current()->audienceColor($project->audience);

        if (SiteSetting::current()->site_template === 'federation') {
            return view('templates.federation.projects-show', compact('project', 'brandColor'));
        }

        if (SiteSetting::current()->site_template === 'pietrus') {
            return view('templates.pietrus.projects-show', compact('project'));
        }

        // Szablon „ready4it”: własna strona projektu; cennik i lista publikacji zostają we wspólnym widoku.
        if (SiteSetting::current()->site_template === 'ready4it' && ! $project->is_paid && ! $project->isPaidOffer() && ! $project->isPublishing()) {
            return view('templates.ready4it.projects-show', compact('project'));
        }

        return view('projects.show', compact('project', 'brandColor'));
    }
}
