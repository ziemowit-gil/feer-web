<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Event;
use App\Models\Facilitator;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\News;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Poll;
use App\Models\Project;
use App\Models\QuickAction;
use App\Models\SiteSetting;
use App\Support\SubstackFeed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Collection;

/**
 * Strona główna serwisu — agreguje dane ze wszystkich włączonych modułów
 * (hero, aktualności, wydarzenia, ankieta, szybkie akcje, galeria, partnerzy, Substack).
 *
 * Metody: index().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class HomeController extends Controller
{
    /** Renderuje stronę główną w szablonie gminy. */
    private function municipalityHome(SiteSetting $settings, Collection $slides, Collection $partners)
    {
        $newsSidebar = $settings->isModuleEnabled('news')
            ? News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->limit(3)->get()
            : collect();

        $newsGrid = $settings->isModuleEnabled('news')
            ? News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->skip(3)->limit(8)->get()
            : collect();

        $shortcuts = collect();
        if ($settings->municipality_shortcuts_slug) {
            $tilesPage = Page::forCurrentSite()->where('slug', $settings->municipality_shortcuts_slug)
                ->where('type', 'tiles_grid')
                ->first();
            if ($tilesPage && !empty($tilesPage->tiles)) {
                $shortcuts = collect($tilesPage->tiles);
            }
        }

        return view('templates.municipality.home', compact('slides', 'newsSidebar', 'newsGrid', 'shortcuts', 'partners'));
    }

    /**
     * Moduły szkoleniowe strony głównej „FEER IS”: wyróżnione szkolenia (typ „Szkolenie”; gdy żadne nie jest
     * wyróżnione, najnowsze), najbliższe terminy ze wszystkich szkoleń oraz adres katalogu szkoleń.
     *
     * @return array{trainingOffers: Collection, trainingEditions: Collection, trainingCatalogUrl: ?string}
     */
    private function trainingModules(): array
    {
        $offers = Page::forCurrentSite()->where('type', 'training_offer')->where('is_published', true)->orderBy('order')->orderBy('title')->get();

        $featured = $offers->filter(fn (Page $p) => ($p->typeData()['featured'] ?? '0') == '1');
        $cards = ($featured->isNotEmpty() ? $featured : $offers)->take(6)->map(function (Page $p) {
            $td = $p->typeData();

            return [
                'title' => $p->title, 'lead' => $td['lead'] ?? $p->meta_description, 'url' => $p->publicUrl(),
                'duration' => $td['duration'] ?? null, 'mode' => $td['mode'] ?? null, 'price' => $td['price'] ?? null,
                'category' => $td['category'] ?? null,
            ];
        })->values();

        $today = now()->startOfDay();
        $editions = $offers->flatMap(function (Page $p) use ($today) {
            return collect($p->typeData()['editions'] ?? [])
                ->filter(fn ($e) => filled($e['date'] ?? null) && \Illuminate\Support\Carbon::parse($e['date'])->gte($today))
                ->map(fn ($e) => [
                    'date' => \Illuminate\Support\Carbon::parse($e['date']), 'place' => $e['place'] ?? null, 'status' => $e['status'] ?? 'open',
                    'title' => $p->title, 'url' => filled($e['url'] ?? null) ? $e['url'] : $p->publicUrl(),
                ]);
        })->sortBy('date')->take(6)->values();

        $catalog = Page::forCurrentSite()->where('type', 'training_catalog')->where('is_published', true)->orderBy('order')->first();

        return ['trainingOffers' => $cards, 'trainingEditions' => $editions, 'trainingCatalogUrl' => $catalog?->publicUrl()];
    }

    /**
     * Dodatki strony głównej „FEER IS”: filtry szybkiego wyszukiwania szkoleń (tylko kategorie i formy, które mają widoczne
     * szkolenia), prowadzący z ich szkoleniami oraz pierwsze pytania FAQ do bloku „Pytania i kontakt”. Brak modułu albo
     * tabeli daje puste wartości, a bloki się wtedy nie pokazują.
     *
     * @return array{courseFilters: array<string, mixed>, trainers: Collection, faqItems: Collection}
     */
    private function portalExtras(SiteSetting $settings): array
    {
        $courseFilters = ['count' => 0, 'categories' => [], 'formats' => []];
        $trainers = collect();

        if ($settings->isModuleEnabled('courses') && \Illuminate\Support\Facades\Schema::hasTable('courses')) {
            $courses = Course::forCurrentSite()->visible()->orderBy('title')->get(['id', 'title', 'slug', 'category', 'format', 'facilitator_id', 'site_id']);

            $courseFilters = [
                'count' => $courses->count(),
                'categories' => collect(Course::CATEGORIES)->only($courses->pluck('category')->unique()->all())->all(),
                'formats' => collect(Course::FORMATS)->only($courses->pluck('format')->unique()->all())->all(),
            ];

            $trainers = Facilitator::query()
                ->whereIn('id', $courses->pluck('facilitator_id')->filter()->unique()->all())
                ->orderBy('name')->limit(4)->get()
                ->map(fn (Facilitator $f) => [
                    'name' => $f->name, 'role' => $f->role, 'photo' => $f->photoUrl(),
                    'courses' => $courses->where('facilitator_id', $f->id)->take(3)
                        ->map(fn (Course $c) => ['title' => $c->title, 'url' => route('courses.show', $c)])->values(),
                ]);
        }

        $faqItems = $settings->isModuleEnabled('faq') && \Illuminate\Support\Facades\Schema::hasTable('faqs')
            ? Faq::published()->limit(5)->get()
            : collect();

        return compact('courseFilters', 'trainers', 'faqItems');
    }

    /** Widoczne teraz slajdy strony głównej wskazanej witryny (bez względu na bieżącą witrynę). */
    private function heroSlidesOf(SiteSetting $site): Collection
    {
        $homeSliderId = \App\Models\Slider::query()->where('site_id', $site->id)->where('is_home', true)->orderBy('id')->value('id') ?? 0;

        return HeroSlide::query()->where('site_id', $site->id)
            ->where(fn ($q) => $q->whereNull('slider_id')->orWhere('slider_id', $homeSliderId))
            ->orderBy('order')->orderBy('id')->get()
            ->filter(fn (HeroSlide $slide) => $slide->isVisibleNow())->values();
    }

    /**
     * Zakładki portalu usług: dla każdej wpisanej w ustawieniach strony jej opublikowane podstrony jako „usługi”
     * (tytuł, opis z meta description). Zakładki bez usług są pomijane.
     *
     * @return \Illuminate\Support\Collection<int, array{label: string, services: \Illuminate\Support\Collection}>
     */
    private function servicesTabs(SiteSetting $settings): Collection
    {
        return collect($settings->servicesTabs())->map(function (array $tab) {
            $page = Page::forCurrentSite()->where('is_published', true)->where('slug', $tab['slug'])->first();
            $services = $page
                ? $page->publishedChildren()->get()->map(fn (Page $child) => [
                    'title' => $child->title,
                    'description' => $child->meta_description,
                    'icon' => ($child->layout_data ?? [])['icon'] ?? null,
                    'url' => $child->publicUrl(),
                ])
                : collect();

            return ['label' => $tab['label'], 'icon' => $tab['icon'], 'url' => $page?->publicUrl(), 'services' => $services];
        })->filter(fn (array $tab) => $tab['services']->isNotEmpty())->values();
    }

    /** Renderuje stronę główną w szablonie NGO/fundacja (rozbudowanym i mieszanym). */
    private function ngoHome(SiteSetting $settings, Collection $slides, Collection $partners, string $view = 'templates.ngo.home', ?Collection $quickLinks = null)
    {
        // Trzy aktualności — tyle samo co w szablonie klasycznym.
        $newsItems = $settings->isModuleEnabled('news')
            ? News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->limit(3)->get()
            : collect();

        // Tylko aktywne (nie zakończone) działania — teaser na stronie głównej ma
        // pokazywać bieżącą działalność, nie zamknięte/zarchiwizowane projekty.
        $projects = $settings->isModuleEnabled('projects')
            ? Project::forCurrentSite()->where('is_published', true)->where('is_completed', false)->onHome()->orderBy('order')->limit(6)->get()
            : collect();

        $events = $settings->isModuleEnabled('events')
            ? Event::upcoming()->forCurrentSite()->limit(3)->get()
            : collect();

        $quickLinks ??= collect();

        // Ankieta (moduł polls) — szablon FEER pokazuje ją obok „Na skróty”.
        $poll = $settings->isModuleEnabled('polls') ? Poll::active() : null;

        return view($view, compact('slides', 'newsItems', 'projects', 'events', 'partners', 'quickLinks', 'poll'));
    }

    /** Renderuje stronę główną w szablonie "ngo_3" (hero, skróty, statystyki, newsy, działania, wydarzenia, newsletter). */
    private function ngo3Home(SiteSetting $settings, Collection $slides, Collection $partners, Collection $quickLinks)
    {
        $newsItems = $settings->isModuleEnabled('news')
            ? News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->limit(3)->get()
            : collect();

        // Tylko aktywne (nie zakończone) działania — ngo_3 pokazuje bieżącą działalność, nie archiwum.
        $projects = $settings->isModuleEnabled('projects')
            ? Project::forCurrentSite()->with('category')->where('is_published', true)->where('is_completed', false)->onHome()->orderBy('order')->limit(6)->get()
            : collect();

        $events = $settings->isModuleEnabled('events')
            ? Event::upcoming()->forCurrentSite()->limit(3)->get()
            : collect();

        // Statystyki biorą się ze strony "O organizacji" (about_stats), żeby nie
        // duplikować tych samych liczb w dwóch miejscach panelu. Gdy strona
        // "O organizacji" nie istnieje albo nie ma jeszcze statystyk, spada do
        // domyślnego układu z ngo3Stats() (ustawienia szablonu).
        $aboutPage = Page::where('type', 'about')->forCurrentSite()->first();
        $stats = ($aboutPage && filled($aboutPage->about_stats)) ? $aboutPage->about_stats : $settings->ngo3Stats();

        return view('templates.ngo_3.home', compact('slides', 'newsItems', 'projects', 'events', 'partners', 'quickLinks', 'stats'));
    }

    /**
     * Strona główna szablonu „test3” (portal miejski): slider z kaflami skrótów, dziewięć najnowszych aktualności z kategoriami
     * (filtr na stronie), pas liczb na zdjęciu, galeria i partnerzy. Liczby bierzemy ze strony „O organizacji” albo z ustawień
     * szablonu NGO 3; przykładowych liczb domyślnych nie pokazujemy.
     */
    private function test3Home(SiteSetting $settings, Collection $slides, Collection $partners, Collection $quickLinks, Collection $gallery)
    {
        $newsItems = $settings->isModuleEnabled('news')
            ? News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->limit(9)->get()
            : collect();

        $aboutPage = Page::where('type', 'about')->forCurrentSite()->first();
        $stats = collect($aboutPage?->about_stats ?: ($settings->ngo_3_stats ?: []))
            ->filter(fn ($row) => is_array($row) && filled($row['value'] ?? null))->values()->all();

        // Zdjęcie pasa liczb: pierwsze zdjęcie slidera (slajd misji go nie ma).
        $statsBg = $slides->map(fn ($slide) => data_get($slide, 'image_url'))->filter()->first();

        return view('templates.test3.home', [
            'slides' => $slides, 'quickLinks' => $quickLinks, 'newsItems' => $newsItems, 'stats' => $stats,
            'statsBg' => $statsBg, 'statsText' => $settings->tagline, 'aboutUrl' => $aboutPage?->publicUrl(),
            'gallery' => $gallery, 'partners' => $partners,
        ]);
    }

    /**
     * Strona główna szablonu „elearning” (platforma kursów): hero, kursy pogrupowane w kategorie (moduł „courses”), liczby
     * z danych witryny, „Dla kogo?” z grup odbiorców kursów, eksperci (prowadzący kursów), partnerzy i FAQ. Sekcje bez danych
     * się nie pokazują; żadnych przykładowych liczb ani treści.
     */
    private function elearningHome(SiteSetting $settings, Collection $slides, Collection $partners)
    {
        $courses = $settings->isModuleEnabled('courses') && \Illuminate\Support\Facades\Schema::hasTable('courses')
            ? \App\Models\Course::query()->forCurrentSite()->visible()->with('facilitator')->orderByDesc('is_featured')->orderBy('order')->orderBy('title')->get()
            : collect();

        $groups = $courses->groupBy('category')->map(fn ($items, $key) => (object) [
            'key' => $key, 'label' => \App\Models\Course::CATEGORIES[$key] ?? ucfirst((string) $key), 'courses' => $items->values(),
        ])->values();

        $experts = $courses->pluck('facilitator')->filter()->unique('id')->values();

        $stats = [];
        if ($courses->isNotEmpty()) {
            $stats[] = ['value' => $courses->count(), 'label' => 'kursów na platformie'];
            $stats[] = ['value' => $groups->count(), 'label' => 'kategorii tematycznych'];
            if ($experts->isNotEmpty()) {
                $stats[] = ['value' => $experts->count(), 'label' => 'ekspertów prowadzących'];
            }
        }

        $audience = $courses->flatMap(fn ($course) => $course->listOf('audience'))->unique()->take(3)->values();

        $faqs = $settings->isModuleEnabled('faq') && \Illuminate\Support\Facades\Schema::hasTable('faqs')
            ? \App\Models\Faq::published()->orderBy('order')->limit(8)->get()
            : collect();

        $heroImage = $slides->map(fn ($slide) => data_get($slide, 'image_url'))->filter()->first();

        return view('templates.elearning.home', compact('groups', 'experts', 'stats', 'audience', 'faqs', 'partners', 'heroImage'));
    }

    /**
     * Strona główna szablonu „podcasts”: najnowszy odcinek w hero (z odtwarzaczem), siatka kolejnych dziewięciu odcinków
     * i partnerzy. Odcinki są wspólne dla serwisu (model Podcast nie jest przypisany do witryny).
     */
    private function podcastsHome(SiteSetting $settings, Collection $slides, Collection $partners)
    {
        $list = \Illuminate\Support\Facades\Schema::hasTable('podcasts')
            ? \App\Models\Podcast::published()->latest('published_at')->limit(10)->get()
            : collect();

        return view('templates.podcasts.home', ['latest' => $list->first(), 'episodes' => $list->slice(1)->values(), 'partners' => $partners]);
    }

    /**
     * Strona główna szablonu „bu2”: slider (slajdy strony głównej, gdy moduł „hero” jest włączony), karuzela dziewięciu
     * najnowszych aktualności i sekcja „Kontakt” z danymi z ustawień. Sekcje bez danych się nie pokazują.
     */
    private function bu2Home(SiteSetting $settings, Collection $slides)
    {
        $newsItems = $settings->isModuleEnabled('news')
            ? News::published()->forCurrentSite()->orderByDesc('published_at')->limit(9)->get()
            : collect();
        $slides = $settings->isModuleEnabled('hero') ? $slides->values() : collect();

        return view('templates.bu2.home', compact('slides', 'newsItems'));
    }

    /**
     * Strona główna szablonu „bezpieczenstwo”: hero (pierwszy slajd, a bez slajdów najnowsza aktualność ze zdjęciem)
     * z białą kartą, manifest z akapitów strony „Misja” / „O nas”, ciemny baner (drugi slajd), bloki zdjęcie + karta
     * (kolejne slajdy), trzy aktualności i partnerzy.
     */
    private function bezpieczenstwoHome(SiteSetting $settings, Collection $slides, Collection $partners)
    {
        $slides = $settings->isModuleEnabled('hero') ? $slides->values() : collect();
        $news = $settings->isModuleEnabled('news')
            ? News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->limit(4)->get()
            : collect();

        $slide = $slides->first();
        $lead = $slide ? null : $news->first(fn (News $item) => filled($item->imageUrlOrDefault())) ?? $news->first();
        $hero = match (true) {
            $slide !== null => [
                'eyebrow' => null, 'title' => $slide->title ?: $settings->site_name, 'text' => $slide->text,
                'image' => $slide->image_url, 'image_alt' => $slide->image_alt ?? '', 'focal' => null,
                'url' => $slide->button_url, 'label' => $slide->button_label ?: 'Więcej',
            ],
            $lead !== null => [
                'eyebrow' => $lead->category?->name ?? 'Aktualność', 'title' => $lead->title,
                'text' => \Illuminate\Support\Str::limit(trim(strip_tags((string) $lead->excerpt)), 220) ?: null,
                'image' => $lead->imageUrlOrDefault(), 'image_alt' => '',
                'focal' => ((int) ($lead->image_focal_x ?? 50)).'% '.((int) ($lead->image_focal_y ?? 50)).'%',
                'url' => route('news.show', $lead), 'label' => 'Więcej',
            ],
            default => [
                'eyebrow' => null, 'title' => $settings->site_name, 'text' => $settings->tagline,
                'image' => null, 'image_alt' => '', 'focal' => null, 'url' => null, 'label' => null,
            ],
        };
        $newsItems = $news->reject(fn (News $item) => $lead && $item->is($lead))->take(3)->values();

        // Manifest: akapity (do 3) strony misji albo „O nas”; zostają linki i pogrubienia, reszta znaczników znika.
        $page = Page::forCurrentSite()->where('is_published', true)
            ->where(fn ($q) => $q->whereIn('slug', ['nasza-misja', 'misja', 'manifest'])->orWhere('type', 'about'))
            ->orderByRaw("case when slug in ('nasza-misja', 'misja', 'manifest') then 0 else 1 end")->first();
        $manifesto = [];
        if ($page) {
            preg_match_all('#<p[^>]*>(.*?)</p>#si', (string) $page->content, $m);
            $manifesto = collect($m[1])
                ->map(fn ($p) => trim(preg_replace('/\s+/u', ' ', strip_tags($p, '<a><strong><em>'))))
                ->map(fn ($p) => preg_replace('#<(strong|em)\b[^>]*>#i', '<$1>', preg_replace_callback('#<a\b[^>]*>#i',
                    fn ($a) => preg_match('#href="([^"]*)"#i', $a[0], $h) ? '<a href="'.e(html_entity_decode($h[1])).'">' : '<a>', $p)))
                ->filter(fn ($p) => mb_strlen(strip_tags($p)) >= 30)
                ->take(3)->values()->all();
        }
        if ($manifesto === [] && filled($settings->meta_description)) {
            $manifesto = [e($settings->meta_description)];
        }

        // „Jak pomagamy” (jak na bezpieczenstwo.org): odbiorcy = zakładki z paska górnego, usługi = podstrony strony
        // „Nasze usługi” (tytuł, opis meta, ikona z pola ikony strony), przycisk do tej strony.
        $servicesPage = Page::forCurrentSite()->where('is_published', true)
            ->whereIn('slug', ['nasze-uslugi', 'uslugi', 'jak-pomagamy', 'oferta'])
            ->orderByRaw("case slug when 'nasze-uslugi' then 0 when 'uslugi' then 1 when 'jak-pomagamy' then 2 else 3 end")->first();
        $services = $servicesPage
            ? $servicesPage->publishedChildren()->limit(4)->get()->map(fn (Page $child) => [
                'title' => $child->title,
                'text' => $child->meta_description,
                'icon' => ($child->layout_data ?? [])['icon'] ?? null,
                'url' => $child->publicUrl(),
            ])
            : collect();
        $audiences = collect($settings->servicesTabs())->map(fn (array $tab) => ['label' => $tab['label'], 'url' => url($tab['slug'])]);

        $projects = $settings->isModuleEnabled('projects')
            ? Project::forCurrentSite()->where('is_published', true)->where('is_completed', false)->onHome()->orderBy('order')->limit(3)->get()
            : collect();

        return view('templates.bezpieczenstwo.home', [
            'servicesPage' => $servicesPage,
            'services' => $services,
            'audiences' => $audiences,
            'projects' => $projects,
            'hero' => $hero,
            'band' => $slides->get(1),
            'features' => $slides->slice(2)->values(),
            'newsItems' => $newsItems,
            'manifesto' => $manifesto,
            'partners' => $partners,
        ]);
    }

    /**
     * Strona główna szablonu „ready4it”: hero (pierwszy slajd), pasek najbliższego wydarzenia, mozaika projektów,
     * lista wydarzeń z kalendarzem, podstrony „Dołącz do nas”, partnerzy, newsletter i kontakt.
     */
    private function ready4itHome(SiteSetting $settings, Collection $slides, Collection $partners)
    {
        $showAgenda = $settings->isModuleEnabled('events');
        $agenda = $showAgenda ? \App\Support\Ready4it::agenda() : collect();

        $joinPage = Page::forCurrentSite()->where('is_published', true)->where('slug', 'dolacz-do-nas')->first();

        $newsletterForm = class_exists(\Modules\Newsletter\Models\NewsletterForm::class) && \Illuminate\Support\Facades\Schema::hasTable('newsletter_forms')
            ? \Modules\Newsletter\Models\NewsletterForm::defaultFor($settings->id) : null;

        return view('templates.ready4it.home', [
            'slide' => $settings->isModuleEnabled('hero') ? $slides->first() : null,
            'showAgenda' => $showAgenda,
            'agenda' => $agenda,
            'nextEvent' => $agenda->first(fn ($event) => ! $event->isPast()),
            'projects' => $settings->isModuleEnabled('projects') ? \App\Support\Ready4it::projects(6) : collect(),
            'joinPage' => $joinPage,
            'joinPages' => $joinPage ? $joinPage->publishedChildren()->limit(4)->get() : collect(),
            'partners' => $partners,
            'newsletterForm' => $newsletterForm,
            'contactPerson' => \App\Models\Coordinator::query()->where('site_id', $settings->id)->with('personPage')->orderBy('order')->first(),
        ]);
    }

    /**
     * Strona główna szablonu „pietrus”: pierwszy slajd jako hero, kolejne jako „Jak pomagamy”, trzy aktualności,
     * blok wsparcia (KRS, konto) i partnerzy.
     */
    private function pietrusHome(SiteSetting $settings, Collection $slides, Collection $partners)
    {
        $newsItems = $settings->isModuleEnabled('news')
            ? News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->limit(3)->get()
            : collect();
        $slides = $settings->isModuleEnabled('hero') ? $slides->values() : collect();

        return view('templates.pietrus.home', compact('slides', 'newsItems', 'partners'));
    }

    /** Renderuje stronę główną w szablonie "wrzos" (siatka aktualności 4×2, blok "Kim jesteśmy?", karty wartości). */
    private function wrzosHome(SiteSetting $settings, Collection $partners)
    {
        $newsItems = $settings->isModuleEnabled('news')
            ? News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->limit(8)->get()
            : collect();

        return view('templates.wrzos.home', compact('newsItems', 'partners'));
    }

    /** Renderuje stronę główną w szablonie "vm" (slider z kartą, blok powitalny, aktualności 4×, działania, Wiedza, współpraca, newsletter). */
    private function vmHome(SiteSetting $settings, Collection $slides, Collection $partners)
    {
        $newsItems = $settings->isModuleEnabled('news')
            ? News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->limit(4)->get()
            : collect();

        // Tylko aktywne (nie zakończone) działania — jak w pozostałych szablonach NGO.
        $projects = $settings->isModuleEnabled('projects')
            ? Project::forCurrentSite()->where('is_published', true)->where('is_completed', false)->onHome()->orderBy('order')->limit(6)->get()
            : collect();

        // Sekcja „Wiedza": wybrana w panelu strona i jej opublikowane podstrony.
        $knowledgePage = $settings->vm_knowledge_page_id
            ? Page::forCurrentSite()->where('is_published', true)->with('publishedChildren')->find($settings->vm_knowledge_page_id)
            : null;

        return view('templates.vm.home', compact('slides', 'newsItems', 'projects', 'knowledgePage', 'partners'));
    }

    /**
     * „/glowna”: zwykła strona główna, gdy pod „/” stoi strona typu „Intro”. Bez Intro na stronie głównej adres
     * należy do strony o adresie „glowna” (jeśli jest), a inaczej wraca na „/”.
     */
    public function main()
    {
        if (\App\PageTypes\Types\Intro::homePage()) {
            return $this->index();
        }
        if ($page = \App\Models\Page::forCurrentSite()->where('slug', 'glowna')->first()) {
            return app(PageController::class)->show(request(), $page);
        }

        return redirect()->route('home');
    }

    /** Wyświetla stronę główną z danymi wszystkich włączonych modułów (hero, aktualności, ankieta itp.). */
    public function index()
    {
        // Witryna sieci rodzaju „bip" (np. bip.feer.org.pl): stroną główną jest BIP.
        if (SiteSetting::current()->isBipSite()) {
            abort_unless(SiteSetting::current()->isModuleEnabled('bip'), 404);

            return app(\App\Http\Controllers\Bip\BipController::class)->index(request());
        }

        // Własna domena bloga Wiem FEER (np. wiem.feer.org.pl): strona główna to lista wpisów.
        // Na domenie głównej i innych witrynach nic się nie zmienia.
        if (class_exists(\Modules\Blog\Support\BlogSite::class) && \Modules\Blog\Support\BlogSite::servesOwnDomain(request())) {
            request()->attributes->set('blog_site', true);

            return app(\Modules\Blog\Http\Controllers\BlogController::class)->index(request());
        }

        // Strona typu „Intro” ustawiona jako strona główna: pod „/” stoi ekran wyboru, a zwykła strona główna
        // zostaje pod „/glowna” (trasa home.main; starszy adres „/?widok=witryna” też działa).
        if (! request()->routeIs('home.main') && request()->query('widok') !== 'witryna' && ($introPage = \App\PageTypes\Types\Intro::homePage())) {
            return response()->view('page.intro', ['page' => $introPage, 'preview' => false,
                'intro' => \App\PageTypes\Types\Intro::viewData($introPage, SiteSetting::current()->site_name)]);
        }

        $settings = SiteSetting::current();

        // Slajdy slidera „Strona główna” (Slidery); przed migracją — wszystkie slajdy jak dotąd.
        $slides = ! $settings->isModuleEnabled('hero') ? collect()
            : (\Illuminate\Support\Facades\Schema::hasTable('sliders')
                // Slajdy bez slidera (np. dodane przed wprowadzeniem sliderów albo importem) też są strony głównej.
                ? HeroSlide::forCurrentSite()
                    ->where(fn ($q) => $q->whereNull('slider_id')->orWhere('slider_id', \App\Models\Slider::forPlacement('home')?->id ?? 0))
                    ->orderBy('order')->orderBy('id')->get()
                : HeroSlide::forCurrentSite()->orderBy('order')->get())
                // Slajdy z terminem (od–do) poza nim pomijamy.
                ->filter(fn (HeroSlide $slide) => $slide->isVisibleNow())->values();

        // Witryna w sieci z motywem „FEER IS” dziedziczy z witryny głównej slajdy (gdy nie ma własnych) i misję.
        $parentSite = $settings->themeVariant() === 'feer_is' && $settings->parent_site_id
            ? SiteSetting::query()->notTrashed()->find($settings->parent_site_id)
            : null;

        if ($parentSite && $slides->isEmpty()) {
            $slides = $this->heroSlidesOf($parentSite);
        }

        $ownMotto = $parentSite ? Page::forCurrentSite()->where('type', 'about')->value('about_motto') : null;
        $missionSite = $parentSite && ! filled($ownMotto) ? $parentSite : $settings;

        if (($settings->hero_mission_slide || $missionSite->hero_mission_slide) && $slides->isNotEmpty()) {
            $mottoTtl    = $missionSite->cacheEnabled('pages') ? $missionSite->cacheTtl('page_item', 3600) : 0;
            $mottoQuery  = fn () => Page::withoutGlobalScopes()->where('site_id', $missionSite->id)->where('type', 'about')->value('about_motto');
            $missionText = ($missionSite->is($settings) && filled($ownMotto) ? $ownMotto : ($mottoTtl > 0
                ? Cache::remember("page_about_motto_{$missionSite->id}", $mottoTtl, $mottoQuery)
                : $mottoQuery())
            ) ?: $missionSite->tagline;
            if (filled($missionText)) {
                $missionSlide = (object) [
                    'mission_text'   => $missionText,
                    'logo_url'       => $missionSite->logoUrl(),
                    'site_name'      => $missionSite->site_name,
                    'mission_bg'     => $missionSite->hero_mission_bg ?? 'brand',
                    'mission_img_url' => $missionSite->missionSlideImageUrl(),
                ];
                $position = max(0, min((int) ($missionSite->hero_mission_order ?? 1) - 1, $slides->count()));
                $slides = $slides->values()->take($position)->push($missionSlide)->toBase()->merge($slides->values()->slice($position));
            }
        }

        $newsTtl = $settings->isModuleEnabled('news') && $settings->cacheEnabled('news')
            ? $settings->cacheTtl('news_item', 3600)
            : 0;
        $newsQuery = fn () => News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->limit(3)->get();
        $news = collect();
        if ($settings->isModuleEnabled('news')) {
            if ($newsTtl > 0) {
                $newsCacheKey = "news_latest3_{$settings->id}";
                $news = Cache::remember($newsCacheKey, $newsTtl, $newsQuery);
                if (! $news instanceof \Illuminate\Database\Eloquent\Collection) {
                    Cache::forget($newsCacheKey);
                    $news = $newsQuery();
                }
            } else {
                $news = $newsQuery();
            }
        }

        $events = $settings->isModuleEnabled('events')
            ? Event::upcoming()->forCurrentSite()->limit(3)->get()
            : collect();

        $poll = $settings->isModuleEnabled('polls') ? Poll::active() : null;

        $quickLinks = $settings->isModuleEnabled('quick_actions') ? QuickAction::forCurrentSite()->orderBy('order')->get() : collect();

        $gallery = $settings->isModuleEnabled('gallery') ? GalleryImage::forCurrentSite()->orderBy('order')->get() : collect();

        $partners = $settings->isModuleEnabled('partners') ? Partner::forCurrentSite()->orderBy('order')->get() : collect();

        $substackPosts = $settings->substack_url ? SubstackFeed::posts($settings->substack_url) : [];

        $sectionOrder = $settings->orderedHomepageSections(true);

        $template = $settings->site_template ?? 'default';
        if ($template === 'municipality') {
            return $this->municipalityHome($settings, $slides, $partners);
        }
        if ($template === 'ngo') {
            return $this->ngoHome($settings, $slides, $partners);
        }
        if ($template === 'ngo_mix') {
            return $this->ngoHome($settings, $slides, $partners, 'templates.ngo-mix.home');
        }

        if ($template === 'feer') {
            // Jeden przekaz: tylko pierwszy slajd (bez karuzeli), gdy włączono w Ustawienia → Strona główna.
            $heroSingle = (bool) ($settings->hero_single ?? false);
            if ($heroSingle) {
                $slides = $slides->take(1)->values();
            }
            if ($settings->themeVariant() === 'feer_is') {
                return $this->ngoHome($settings, $slides, $partners, 'templates.feer.home-feer-is', $quickLinks)
                    ->with('servicesTabs', $this->servicesTabs($settings))
                    ->with($this->trainingModules())
                    // Najbliższe terminy z oferty szkoleń (moduł „courses”), po jednym na szkolenie.
                    ->with('courseEditions', $this->upcomingCourseEditions($settings))
                    // Trzy najnowsze wpisy (blok pokazuje je, gdy sekcja „Aktualności” jest włączona w Ustawieniach).
                    ->with('newsItems', $settings->isModuleEnabled('news')
                        ? News::published()->forCurrentSite()->with('category')->orderByDesc('published_at')->limit(3)->get()
                        : collect())
                    ->with($this->portalExtras($settings));
            }

            return $this->ngoHome($settings, $slides, $partners, 'templates.feer.home', $quickLinks)
                ->with('gallery', $gallery)->with('heroSingle', $heroSingle)->with('substackPosts', $substackPosts);
        }
        if ($template === 'federation') {
            return $this->ngoHome($settings, $slides, $partners, 'templates.federation.home');
        }
        if ($template === 'test2') {
            return $this->ngoHome($settings, $slides, $partners, 'templates.test2.home', $quickLinks);
        }
        if ($template === 'test3') {
            return $this->test3Home($settings, $slides, $partners, $quickLinks, $gallery);
        }
        if ($template === 'elearning') {
            return $this->elearningHome($settings, $slides, $partners);
        }
        if ($template === 'podcasts') {
            return $this->podcastsHome($settings, $slides, $partners);
        }
        if ($template === 'materialy') {
            return app(EducationalMaterialController::class)->home(request());
        }
        if ($template === 'bu2') {
            return $this->bu2Home($settings, $slides);
        }
        if ($template === 'pietrus') {
            return $this->pietrusHome($settings, $slides, $partners);
        }
        if ($template === 'bezpieczenstwo') {
            return $this->bezpieczenstwoHome($settings, $slides, $partners);
        }
        if ($template === 'ready4it') {
            return $this->ready4itHome($settings, $slides, $partners);
        }
        if ($template === 'wrzos') {
            return $this->wrzosHome($settings, $partners);
        }
        if ($template === 'vm') {
            return $this->vmHome($settings, $slides, $partners);
        }
        if ($template === 'ngo_3') {
            return $this->ngo3Home($settings, $slides, $partners, $quickLinks);
        }

        return view('home', compact('slides', 'news', 'events', 'poll', 'quickLinks', 'gallery', 'partners', 'sectionOrder', 'substackPosts'));
    }

    /** Do sześciu najbliższych terminów aktywnych szkoleń witryny z otwartą rekrutacją, po jednym na szkolenie. */
    private function upcomingCourseEditions(SiteSetting $settings)
    {
        if (! $settings->isModuleEnabled('courses') || ! \Illuminate\Support\Facades\Schema::hasTable('course_editions')) {
            return collect();
        }

        return \App\Models\CourseEdition::query()
            ->whereHas('course', fn ($q) => $q->forCurrentSite()->visible())
            ->where('enrollment_status', 'open')
            ->whereDate('starts_on', '>=', today())
            ->with('course')
            ->orderBy('starts_on')
            ->limit(24)->get()
            ->unique('course_id')->take(6)->values();
    }
}
