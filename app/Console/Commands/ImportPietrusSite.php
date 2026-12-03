<?php

namespace App\Console\Commands;

use App\Models\AnnualReport;
use App\Models\BipDocument;
use App\Models\HeroSlide;
use App\Models\NavItem;
use App\Models\News;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\SiteSetting;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Przenosi witrynę Fundacji „Piętrus” z WordPressa (pietrus.org.pl, publiczne REST API wp/v2) do weCMS
 * w szablonie „pietrus”: dane fundacji i logo, strony z hierarchią, wszystkie wpisy jako aktualności ze zdjęciami,
 * slajdy strony głównej (hero + „Jak pomagamy”) i menu główne.
 *
 * Treść stron jest czyszczona z HTML motywu (Salonika/King Composer): zostają akapity, nagłówki, listy, tabele,
 * linki i zdjęcia; kafelki usług, slider, mapa, formularz i karuzela sponsorów znikają (w weCMS robi to menu boczne,
 * moduł Kontakt i strona główna szablonu). Zdjęcia i pliki z wp-content/uploads są pobierane do storage/app/public/wp,
 * linki wewnętrzne przepisywane na nowe adresy.
 *
 *   php artisan pietrus:import            # dopisuje/aktualizuje (po slugu)
 *   php artisan pietrus:import --fresh    # najpierw usuwa strony, aktualności, slajdy i menu witryny
 *   php artisan pietrus:import --redirects # tylko przekierowania 301 ze starych adresów (bez importu treści)
 *   php artisan pietrus:import --dzialania # podstrony „Działania” → moduł Działania (+ menu i przekierowania)
 */
class ImportPietrusSite extends Command
{
    protected $signature = 'pietrus:import {--source=https://www.pietrus.org.pl} {--fresh} {--redirects : tylko przekierowania ze starych adresów} {--dzialania : tylko przeniesienie stron „Działania” do modułu Działania}';

    protected $description = 'Import treści i danych z pietrus.org.pl (WordPress) do weCMS w szablonie „pietrus”';

    /** Strony WP pomijane: strona główna (→ slajdy), aktualności/kontakt/BIP/deklaracja (→ moduły CMS), duplikat. */
    private const SKIP = ['homepage-one', 'aktualnosci', 'kontakt', 'bip', 'deklaracja-dostepnosci', 'oferta-dla-rodzicow-2'];

    /** Slugi zajęte w weCMS przez trasy modułów. */
    private const SLUG_MAP = ['dzialania' => 'nasze-dzialania', 'uslugi-szkoleniowe' => 'projekty'];

    /** Kolejność stron w dziale (menu boczne); pozostałe za nimi. */
    private const ORDER = ['o-fundacji', 'nasza-misja', 'wladze-fundacji', 'nasi-specjalisci', 'nasze-dzialania', 'zajecia-dla-dzieci',
        'zajecia-dla-rodzicow', 'projekty', 'pfron-przystanek-swietlica', 'projekt-autyzm', 'projekty-autyzm', 'aktywni-obywatele', 'wesprzyj-nas'];

    private string $src;

    private SiteSetting $site;

    /** @var array<string,string> stary adres (ścieżka) → nowy adres */
    private array $links = [];

    /** @var array<string,string> adres pliku WP → lokalny URL */
    private array $files = [];

    public function handle(): int
    {
        $this->src = rtrim((string) $this->option('source'), '/');
        $this->site = SiteSetting::current();

        $pages = $this->wp('pages', ['_fields' => 'id,slug,title,parent,menu_order,link,content,excerpt,featured_media,date']);
        $posts = $this->wp('posts', ['_fields' => 'id,slug,title,link,content,excerpt,featured_media,date,modified']);
        $this->info('WordPress: '.count($pages).' stron, '.count($posts).' wpisów.');

        if ($this->option('dzialania')) {
            $this->planLinks($pages, $posts);
            $this->projects();
            $this->menu([]);
            $this->redirects();

            return self::SUCCESS;
        }

        if ($this->option('redirects')) {
            $this->planLinks($pages, $posts);
            $this->redirects();

            return self::SUCCESS;
        }

        if ($this->option('fresh')) {
            $this->fresh();
        }

        $this->settings($pages);
        $postSlugs = $this->planLinks($pages, $posts);
        $pageIds = $this->importPages($pages);
        $this->importPosts($posts, $postSlugs);
        $this->slides($pages);
        $this->projects();
        $this->menu($pageIds);
        $this->bip();
        $this->partners();
        $this->redirects();

        $this->info('Gotowe: '.count($pageIds).' stron, '.count($posts).' aktualności, '.count($this->files).' plików.');

        return self::SUCCESS;
    }

    // ── Działania: podstrony „Działania” jako moduł Działania ────────

    /**
     * Podstrony strony „Działania” (nasze-dzialania) przenosi do modułu Działania (Project): tytuł, adres, opis,
     * zajawka (opis meta albo początek treści), kolejność i zdjęcie z kafelków starej strony; podstrony podstron to poddziałania. Strony zostają
     * jako szkice (bez usuwania), moduł jest włączany dla witryny. Adresy działań /dzialania/{slug} to te same adresy,
     * pod którymi działania były na pietrus.org.pl.
     */
    /** Zdjęcia działań — z kafelków „Działania” na pietrus.org.pl (strona /dzialania), w pełnym rozmiarze. */
    private const PROJECT_IMAGES = [
        'zajecia-dla-dzieci' => '/wp-content/uploads/2018/05/dla_dzieci.jpg',
        'zajecia-dla-rodzicow' => '/wp-content/uploads/2018/05/dla_rodzicow.jpg',
        'projekty' => '/wp-content/uploads/2018/05/wsparcie.jpg',
        // Strona PFRON na starej witrynie ma tylko logotypy — zdjęcie dziecka ze slidera strony głównej.
        'pfron-przystanek-swietlica' => '/wp-content/uploads/2018/05/kid.jpg',
    ];

    private function projects(): void
    {
        $root = Page::query()->where('slug', 'nasze-dzialania')->first();
        if (! $root) {
            $this->warn('Działania: brak strony nasze-dzialania.');

            return;
        }

        // Działanie musi mieć kategorię (kolumna NOT NULL) — jedna wspólna „Działania”.
        $category = \App\Models\Category::query()->firstOrCreate(['slug' => 'dzialania'], ['name' => 'Działania', 'order' => 1]);

        $n = 0;
        $convert = function (Page $page, ?Project $parent) use (&$convert, &$n, $category): void {
            $content = (string) $page->content;
            $project = Project::query()->firstOrNew(['site_id' => $this->site->id, 'slug' => $page->slug]);
            $project->fill([
                'category_id' => $project->category_id ?: $category->id,
                'title' => $page->title,
                'nav_title' => $page->nav_title ?? null,
                'excerpt' => $page->meta_description ?: Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 220),
                'content' => $content,
                'meta_description' => $page->meta_description,
                'is_published' => true,
                'is_completed' => false,
                'order' => (int) ($page->order ?? 0),
                'parent_id' => $parent?->id,
            ])->save();
            if (isset(self::PROJECT_IMAGES[$project->slug]) && ! $project->getFirstMedia('image')) {
                $this->attach($project, self::PROJECT_IMAGES[$project->slug], 'image');
            }
            $page->forceFill(['is_published' => false])->saveQuietly();
            $n++;
            foreach (Page::query()->where('parent_id', $page->id)->orderBy('order')->get() as $child) {
                $convert($child, $project);
            }
        };
        foreach (Page::query()->where('parent_id', $root->id)->orderBy('order')->get() as $page) {
            $convert($page, null);
        }
        $root->forceFill(['is_published' => false])->saveQuietly();

        $this->site->forceFill(['disabled_modules' => array_values(array_diff($this->site->disabled_modules ?? [], ['projects']))])->save();
        $this->info('Działania: '.$n.' (strony zostały jako szkice).');
    }

    // ── Przekierowania ze starych adresów ────────────────────────────

    /**
     * Zapisuje przekierowania 301 (tabela redirects, HandleRedirects) ze starych adresów WordPressa na nowe:
     * strony (także zagnieżdżone /o-fundacji/nasi-specjalisci), wpisy (/{slug} → /aktualnosci/{slug}), /bip → /sprawozdania
     * oraz pliki z /wp-content/uploads → /storage/wp. Adres, który działa w weCMS bez zmian, jest pomijany.
     */
    private function redirects(): void
    {
        $map = [];
        foreach ($this->links as $old => $new) {
            if (! str_starts_with($old, '/?')) {
                $map[Redirect::normalizePath($old)] = $new;
            }
        }
        foreach ($this->files as $abs => $local) {
            if ($local && str_contains($abs, '/wp-content/')) {
                $map[Redirect::normalizePath(rawurldecode((string) parse_url($abs, PHP_URL_PATH)))] = $local;
            }
        }
        // Bez pełnego importu: pliki już pobrane do storage/app/public/wp (nazwy bez znaków zamienionych przy zapisie).
        foreach (Storage::disk('public')->allFiles('wp') as $rel) {
            $map['/wp-content/uploads/'.Str::after($rel, 'wp/')] ??= '/storage/'.$rel;
        }

        // Strony przeniesione do modułu Działania: stary adres strony → adres działania.
        $projectSlugs = Project::query()->where('site_id', $this->site->id)->pluck('slug')->flip();
        foreach ($map as $from => $to) {
            $slug = ltrim((string) $to, '/');
            if (isset($projectSlugs[$slug])) {
                $map[$from] = '/dzialania/'.$slug;
            } elseif ($to === '/nasze-dzialania' && $projectSlugs->isNotEmpty()) {
                $map[$from] = '/dzialania';
            }
        }
        foreach ($projectSlugs->keys() as $slug) {
            $map['/'.$slug] ??= '/dzialania/'.$slug;
        }
        if ($projectSlugs->isNotEmpty()) {
            $map['/nasze-dzialania'] = '/dzialania';
        }

        // Adresy, które działają w weCMS (opublikowane strony, działania, BIP), nie mogą być przekierowane —
        // HandleRedirects działa przed trasami. Wcześniej zapisane przekierowania z takich adresów są usuwane.
        $live = collect(Page::query()->where('is_published', true)->pluck('slug'))->map(fn ($slug) => '/'.$slug)
            ->merge($projectSlugs->keys()->map(fn ($slug) => '/dzialania/'.$slug))
            ->push('/'.config('bip.path', 'bip'), '/aktualnosci', '/kontakt', '/sprawozdania', ...($projectSlugs->isNotEmpty() ? ['/dzialania'] : []))
            ->flip();
        Redirect::query()->whereIn('from_path', $live->keys())->delete();

        $n = 0;
        foreach ($map as $from => $to) {
            if ($from === '/' || $from === Redirect::normalizePath($to) || isset($live[$from])) {
                continue;
            }
            Redirect::updateOrCreate(['from_path' => $from], ['to_url' => $to, 'is_active' => true]);
            $n++;
        }
        $this->info('Przekierowania ze starych adresów: '.$n.'.');
    }

    // ── WordPress API ────────────────────────────────────────────────

    private function http()
    {
        return Http::withUserAgent('weCMS import')->timeout(60)->retry(2, 500);
    }

    private function wp(string $type, array $query = []): array
    {
        $all = [];
        for ($page = 1; $page < 50; $page++) {
            $res = $this->http()->get($this->src.'/wp-json/wp/v2/'.$type, $query + ['per_page' => 100, 'page' => $page]);
            if (! $res->ok()) {
                break;
            }
            $all = array_merge($all, $res->json());
            if ($page >= (int) $res->header('X-WP-TotalPages')) {
                break;
            }
        }

        return $all;
    }

    private function mediaUrl(int $id): ?string
    {
        if ($id <= 0) {
            return null;
        }
        $res = $this->http()->get($this->src.'/wp-json/wp/v2/media/'.$id, ['_fields' => 'source_url']);

        return $res->ok() ? $res->json('source_url') : null;
    }

    // ── Dane witryny ─────────────────────────────────────────────────

    private function settings(array $pages): void
    {
        $support = collect($pages)->firstWhere('slug', 'wesprzyj-nas');
        $account = null;
        if ($support && preg_match('/\b(\d{2}(?:[ \x{00a0}]?\d{4}){6})\b/u', strip_tags($support['content']['rendered']), $m)) {
            $account = preg_replace('/\s+/u', ' ', $m[1]);
        }

        $this->site->forceFill(array_filter([
            'site_name' => 'Fundacja Piętrus',
            'site_name_genitive' => 'Fundacji Piętrus',
            'tagline' => 'Fundacja na rzecz wspierania rozwoju osób z niepełnosprawnością',
            'meta_description' => 'Fundacja „Piętrus” z Krakowa wspiera rozwój dzieci z niepełnosprawnością, szczególnie w spektrum autyzmu: terapia, edukacja pozaszkolna, integracja i wsparcie rodziców.',
            'site_template' => 'pietrus',
            'brand_color' => '#b83a07',
            'contact_email' => 'fundacja.pietrus@gmail.com',
            'contact_phone' => '576 631 464',
            'contact_address' => 'ul. Królewska 55',
            'contact_city' => '30-081 Kraków',
            'krs_number' => '0000602943',
            'nip_number' => '6793123001',
            'regon_number' => '363759287',
            'facebook_url' => 'https://www.facebook.com/Fundacja-Pi%C4%99trus-752137504958594/',
            'bank_account_number' => $account,
        ], fn ($v) => $v !== null))->save();

        if (! $this->site->getFirstMedia('logo')) {
            try {
                $this->site->addMediaFromUrl($this->src.'/wp-content/themes/salonika/images/logo.png')->toMediaCollection('logo');
            } catch (\Throwable $e) {
                $this->warn('Logo: '.$e->getMessage());
            }
        }
        $this->line('Dane fundacji, szablon „pietrus” i logo ustawione'.($account ? ', konto '.$account : '').'.');
    }

    // ── Adresy ───────────────────────────────────────────────────────

    /** Buduje mapę starych adresów na nowe (strony i wpisy) i zwraca slugi aktualności (wp id → slug). */
    private function planLinks(array $pages, array $posts): array
    {
        foreach ($pages as $p) {
            $path = $this->path($p['link']);
            $this->links[$path] = match ($p['slug']) {
                'homepage-one' => '/',
                'aktualnosci' => '/aktualnosci',
                'kontakt' => '/kontakt',
                // Stara strona /bip to była lista sprawozdań — prowadzi do sprawozdań, BIP jest pod config('bip.path').
                'bip' => '/sprawozdania',
                'deklaracja-dostepnosci' => '/deklaracja-dostepnosci',
                'oferta-dla-rodzicow-2' => '/zajecia-dla-rodzicow',
                default => '/'.(self::SLUG_MAP[$p['slug']] ?? $p['slug']),
            };
        }

        $slugs = [];
        $used = [];
        foreach ($posts as $post) {
            $title = html_entity_decode(strip_tags($post['title']['rendered']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $base = ctype_digit((string) $post['slug']) || $post['slug'] === '' ? Str::slug($title) : $post['slug'];
            $base = $base !== '' ? Str::limit($base, 90, '') : 'wpis-'.$post['id'];
            $slug = $base;
            for ($i = 2; isset($used[$slug]); $i++) {
                $slug = $base.'-'.$i;
            }
            $used[$slug] = true;
            $slugs[$post['id']] = $slug;
            $this->links[$this->path($post['link'])] = '/aktualnosci/'.$slug;
            $this->links['/?p='.$post['id']] = '/aktualnosci/'.$slug;
        }

        return $slugs;
    }

    private function path(string $url): string
    {
        $p = parse_url($url, PHP_URL_PATH) ?: '/';

        return '/'.trim($p, '/');
    }

    // ── Strony ───────────────────────────────────────────────────────

    /** @return array<string,int> slug w weCMS → id strony */
    private function importPages(array $pages): array
    {
        $ids = [];
        $byWp = [];
        // Rodzice przed dziećmi.
        usort($pages, fn ($a, $b) => ($a['parent'] <=> $b['parent']) ?: ($a['menu_order'] <=> $b['menu_order']));
        $order = 0;
        foreach ($pages as $p) {
            if (in_array($p['slug'], self::SKIP, true)) {
                continue;
            }
            $slug = self::SLUG_MAP[$p['slug']] ?? $p['slug'];
            $title = $this->title($p);
            if ($slug === 'zajecia-dla-dzieci') {
                $title = 'Zajęcia dla dzieci';
            } elseif ($slug === 'zajecia-dla-rodzicow') {
                $title = 'Zajęcia dla rodziców';
            }
            $html = in_array($slug, ['nasi-specjalisci', 'wladze-fundacji'], true)
                ? $this->people($p['content']['rendered'])
                : $this->clean($p['content']['rendered']);
            if ($slug === 'nasze-dzialania' && trim(strip_tags($html)) === '') {
                $html = $this->actionsIntro($pages);
            }

            $page = Page::withoutGlobalScopes()->firstOrNew(['site_id' => $this->site->id, 'slug' => $slug]);
            $page->forceFill([
                'title' => $title,
                'type' => 'standard',
                'is_published' => true,
                'content' => $html,
                'blocks' => null,
                'parent_id' => $p['parent'] ? ($byWp[$p['parent']] ?? null) : null,
                'order' => (($i = array_search($slug, self::ORDER, true)) !== false ? $i + 1 : 100 + ++$order),
                // Bez opisu meta: w szablonie byłby zajawką pod tytułem, powtarzającą pierwszy akapit.
                'meta_description' => null,
            ])->save();

            if ($url = $this->mediaUrl((int) $p['featured_media'])) {
                $this->attach($page, $url, 'image');
            }
            $byWp[$p['id']] = $page->id;
            $ids[$slug] = $page->id;
            $this->line('  strona: '.$slug);
        }

        return $ids;
    }

    private function title(array $item): string
    {
        return trim(html_entity_decode(strip_tags($item['title']['rendered']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    // ── Aktualności ──────────────────────────────────────────────────

    private function importPosts(array $posts, array $slugs): void
    {
        $bar = $this->output->createProgressBar(count($posts));
        foreach ($posts as $post) {
            $html = $this->clean($post['content']['rendered']);
            $excerpt = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($post['excerpt']['rendered'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $excerpt = preg_replace('/\s*(\[(…|&hellip;|\.\.\.)\]|Czytaj dalej.*)$/u', '…', $excerpt);

            $news = News::withoutGlobalScopes()->firstOrNew(['site_id' => $this->site->id, 'slug' => $slugs[$post['id']]]);
            $news->forceFill([
                'title' => $this->title($post),
                'content' => $html,
                'blocks' => null,
                'excerpt' => Str::limit($excerpt, 240, '…') ?: null,
                'published_at' => $post['date'],
                'is_published' => true,
            ])->save();

            // Tylko zdjęcie wyróżniające: pierwsze zdjęcie z treści to zwykle logo grantodawcy (PFRON, FIO).
            $image = $this->mediaUrl((int) $post['featured_media']);
            if (! $image) {
                $news->clearMediaCollection('image');
            } elseif (! $news->getFirstMedia('image')) {
                $this->attach($news, $image, 'image');
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();
    }

    private function attach($model, string $url, string $collection): void
    {
        try {
            $model->addMediaFromUrl($this->absolute($url))->toMediaCollection($collection);
        } catch (\Throwable $e) {
            $this->warn('  zdjęcie '.$url.': '.$e->getMessage());
        }
    }

    // ── Strona główna ────────────────────────────────────────────────

    private function slides(array $pages): void
    {
        HeroSlide::query()->where('site_id', $this->site->id)->get()->each->delete();
        $home = collect($pages)->firstWhere('slug', 'homepage-one');
        $text = $home ? $home['content']['rendered'] : '';
        $para = function (string $heading) use ($text): ?string {
            if (! preg_match('~<h2[^>]*>\s*'.preg_quote($heading, '~').'\s*</h2>(.*?)<a ~su', $text, $m)) {
                return null;
            }

            return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        };

        $slides = [
            ['Kompleksowe wsparcie Twojego dziecka i całej rodziny', 'Pomagamy dzieciom z niepełnosprawnością, szczególnie w spektrum autyzmu, i ich rodzicom: terapia, edukacja pozaszkolna, integracja i wsparcie specjalistów.',
                '/wp-content/uploads/2018/05/s1.jpg', 'Poznaj fundację', '/o-fundacji', 'Wesprzyj nas', '/wesprzyj-nas'],
            ['Wsparcie dla dzieci', $para('Wsparcie dla dzieci'), '/wp-content/uploads/2018/05/kid.jpg', 'Czytaj więcej', '/zajecia-dla-dzieci', null, null],
            ['Wsparcie dla rodziców', $para('Wsparcie dla rodziców'), '/wp-content/uploads/2018/05/wsparcie.jpg', 'Czytaj więcej', '/zajecia-dla-rodzicow', null, null],
        ];
        foreach ($slides as $i => [$title, $body, $img, $label, $url, $label2, $url2]) {
            $slide = HeroSlide::create([
                'site_id' => $this->site->id, 'title' => $title, 'text' => $body, 'image_alt' => '',
                'button_label' => $label, 'button_url' => $url, 'button2_label' => $label2, 'button2_url' => $url2, 'order' => $i + 1,
            ]);
            $this->attach($slide, $img, 'image');
        }
        $this->line('Slajdy strony głównej: '.count($slides).'.');
    }

    // ── Menu ─────────────────────────────────────────────────────────

    private function menu(array $pageIds): void
    {
        NavItem::query()->where('location', 'main')->where(fn ($q) => $q->where('site_id', $this->site->id)->orWhereNull('site_id'))->delete();

        $tree = [
            // Podmenu „O Fundacji” CMS buduje sam z podstron powiązanej strony; „Działania” to działania z modułu.
            ['O Fundacji', '/o-fundacji', []],
            ['Aktualności', '/aktualnosci', []],
            ['Działania', '/dzialania', Project::query()->where('site_id', $this->site->id)->where('is_published', true)->whereNull('parent_id')
                ->orderBy('order')->get()->map(fn (Project $p) => [$p->nav_title ?: $p->title, '/dzialania/'.$p->slug])->all()],
            ['Przystanek Świetlica', '/projekt-autyzm', []],
            ['Projekt PFRON', Project::query()->where('slug', 'pfron-przystanek-swietlica')->exists() ? '/dzialania/pfron-przystanek-swietlica' : '/pfron-przystanek-swietlica', []],
            ['BIP', '/'.config('bip.path', 'bip'), []],
            ['Kontakt', '/kontakt', []],
        ];
        foreach ($tree as $i => [$label, $url, $children]) {
            $parent = NavItem::create(['site_id' => $this->site->id, 'label' => $label, 'url' => $url, 'type' => 'link', 'location' => 'main', 'is_active' => true, 'order' => $i + 1]);
            foreach ($children as $j => [$cl, $cu]) {
                NavItem::create(['site_id' => $this->site->id, 'parent_id' => $parent->id, 'label' => $cl, 'url' => $cu, 'type' => 'link', 'location' => 'main', 'is_active' => true, 'order' => $j + 1]);
            }
        }
        $this->line('Menu główne: '.count($tree).' pozycji.');
    }

    // ── BIP: sprawozdania roczne i dokumenty ze strony /bip ──────────

    /**
     * Strona /bip na pietrus.org.pl to lista plików: statut, standardy ochrony małoletnich, sprawozdania
     * finansowe i merytoryczne z lat. Sprawozdania trafiają do modułu „Sprawozdania” (tabela „Sprawozdania
     * roczne” na /bip), pozostałe pliki do dokumentów BIP. Link, którego nazwa pliku wskazuje inny rok niż
     * opis (pomyłka na starej stronie), jest pomijany z ostrzeżeniem.
     */
    private function bip(): void
    {
        $page = $this->wp('pages', ['slug' => 'bip', '_fields' => 'content'])[0] ?? null;
        if (! $page) {
            $this->warn('BIP: brak strony /bip w WordPressie.');

            return;
        }
        preg_match_all('~<a[^>]+href="([^"#][^"]*)"[^>]*>(.*?)</a>~su', $page['content']['rendered'], $m, PREG_SET_ORDER);

        $reports = 0;
        $docs = [];
        foreach ($m as [, $href, $label]) {
            $label = trim(html_entity_decode(strip_tags($label), ENT_QUOTES, 'UTF-8'));
            if (! str_contains($href, '/wp-content/uploads/') || $label === '') {
                continue;
            }
            if (preg_match('~Sprawozdanie\s+(finansowe|merytoryczne).*?(\d{4})~iu', $label, $r)) {
                $type = mb_strtolower($r[1]) === 'finansowe' ? 'financial' : 'substantive';
                $year = (int) $r[2];
                $fileName = basename(parse_url($href, PHP_URL_PATH));
                if (preg_match('~(20\d\d)~', $fileName, $fy) && (int) $fy[1] !== $year) {
                    $this->warn("  BIP: pomijam „{$label}” — plik {$fileName} jest z innego roku.");
                    continue;
                }
                $report = AnnualReport::firstOrCreate(['year' => $year], [
                    'is_published' => true, 'substantive_status' => 'not_yet', 'financial_status' => 'not_yet',
                ]);
                try {
                    $report->addMediaFromUrl($this->absolute($href))->toMediaCollection($type);
                    $report->update([$type.'_status' => 'published', 'is_published' => true]);
                    $reports++;
                } catch (\Throwable $e) {
                    $this->warn('  BIP '.$href.': '.$e->getMessage());
                }

                continue;
            }
            $docs[] = [$label, $href];
        }

        foreach ($docs as $i => [$label, $href]) {
            $category = Str::contains(mb_strtolower($label), 'statut') ? 'subject_status' : 'operations';
            $doc = BipDocument::withoutGlobalScopes()->updateOrCreate(
                ['site_id' => $this->site->id, 'slug' => Str::slug($label)],
                ['title' => $label, 'category' => $category, 'content' => '<p>Dokument do pobrania poniżej.</p>',
                    'is_published' => true, 'published_at' => now(), 'order' => $i + 1],
            );
            $doc->clearMediaCollection('files');
            $this->attach($doc, $href, 'files');
        }
        $this->line('BIP: '.$reports.' plików sprawozdań, '.count($docs).' dokumentów.');
    }

    // ── Partnerzy: grantodawcy z logotypów w bibliotece mediów ───────

    /**
     * pietrus.org.pl nie ma sekcji partnerów, ale w bibliotece mediów są logotypy grantodawców fundacji
     * (PFRON, NIW-CRSO / program NOWEFIO, Województwo Małopolskie). Znak NIW jest tylko w pasku kilku logotypów,
     * więc wycinamy go (współrzędne w pliku źródłowym); każdy logotyp dostaje przycięte białe marginesy.
     */
    private function partners(): void
    {
        $list = [
            ['Państwowy Fundusz Rehabilitacji Osób Niepełnosprawnych', 'https://www.pfron.org.pl', '/wp-content/uploads/2023/08/logo-PFRON.png', null],
            ['Narodowy Instytut Wolności – Centrum Rozwoju Społeczeństwa Obywatelskiego', 'https://niw.gov.pl', '/wp-content/uploads/2022/08/NOWE_FIO_zestawienie_2_KOLOR.png', ['x' => 3450, 'y' => 600, 'width' => 1250, 'height' => 900]],
            ['Województwo Małopolskie', 'https://www.malopolska.pl', '/wp-content/uploads/2024/10/logo.jpg', null],
        ];
        Partner::query()->where('site_id', $this->site->id)->get()->each->delete();

        foreach ($list as $i => [$name, $url, $src, $crop]) {
            $partner = Partner::create(['site_id' => $this->site->id, 'name' => $name, 'url' => $url, 'order' => $i + 1]);
            $res = $this->http()->get($this->absolute($src));
            $im = $res->ok() ? @imagecreatefromstring($res->body()) : false;
            if (! $im) {
                $this->warn('  partner '.$name.': nie udało się pobrać logo.');

                continue;
            }
            if ($crop) {
                $im = imagecrop($im, $crop);
            }
            $im = $this->trimWhite($im);
            if (imagesx($im) > 600) {
                $im = imagescale($im, 600);
            }
            imagesavealpha($im, true);
            $tmp = tempnam(sys_get_temp_dir(), 'ptlogo').'.png';
            imagepng($im, $tmp);
            $partner->addMedia($tmp)->usingFileName(Str::slug(Str::limit($name, 40, '')).'.png')->toMediaCollection('logo');
        }
        $this->line('Partnerzy: '.count($list).'.');
    }

    /** Przycina jasne marginesy obrazka (z zapasem 4% szerokości). */
    private function trimWhite(\GdImage $im): \GdImage
    {
        $w = imagesx($im);
        $h = imagesy($im);
        [$minX, $minY, $maxX, $maxY] = [$w, $h, 0, 0];
        $step = max(1, (int) floor(min($w, $h) / 400));
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                $c = imagecolorsforindex($im, imagecolorat($im, $x, $y));
                if ($c['alpha'] < 100 && ($c['red'] < 235 || $c['green'] < 235 || $c['blue'] < 235)) {
                    $minX = min($minX, $x); $maxX = max($maxX, $x); $minY = min($minY, $y); $maxY = max($maxY, $y);
                }
            }
        }
        if ($maxX <= $minX || $maxY <= $minY) {
            return $im;
        }
        $pad = (int) round(($maxX - $minX) * .04);
        $x0 = max(0, $minX - $pad);
        $y0 = max(0, $minY - $pad);

        return imagecrop($im, ['x' => $x0, 'y' => $y0, 'width' => min($w - $x0, $maxX - $minX + 2 * $pad), 'height' => min($h - $y0, $maxY - $minY + 2 * $pad)]);
    }

    private function fresh(): void
    {
        $sid = $this->site->id;
        Page::withoutGlobalScopes()->where('site_id', $sid)->orderByDesc('parent_id')->get()->each->forceDelete();
        News::withoutGlobalScopes()->where('site_id', $sid)->get()->each->forceDelete();
        HeroSlide::query()->where('site_id', $sid)->get()->each->delete();
        AnnualReport::query()->get()->each->delete();
        $this->warn('Usunięto dotychczasowe strony, aktualności i slajdy witryny.');
    }

    // ── Osoby (specjaliści, władze) ─────────────────────────────────

    /** Lista osób z motywu (team-member) + biogramy z wizytówek /teams/… (typ bunch_team, poza REST API). */
    private function people(string $raw): string
    {
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div>'.$raw.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $xp = new DOMXPath($doc);

        $out = '';
        foreach ($xp->query('//div[contains(concat(" ", normalize-space(@class), " "), " team-member ")]') as $box) {
            $link = $xp->query('.//h3/a', $box)->item(0);
            if (! $link) {
                continue;
            }
            $name = trim($link->textContent);
            $role = trim((string) $xp->query('.//*[contains(@class, "designation")]', $box)->item(0)?->textContent);
            $img = $xp->query('.//img', $box)->item(0)?->getAttribute('src');
            $photo = $img ? $this->file($img) : null;

            $bio = '';
            $href = $this->absolute($link->getAttribute('href'));
            try {
                $res = preg_match('~^https?://~', $href) ? $this->http()->get($href) : null;
            } catch (\Throwable $e) {
                $this->warn('  wizytówka '.$name.' ('.$href.'): '.Str::limit($e->getMessage(), 120));
                $res = null;
            }
            if ($res?->ok()) {
                $pd = new DOMDocument;
                libxml_use_internal_errors(true);
                $pd->loadHTML('<?xml encoding="utf-8"?>'.$res->body());
                libxml_clear_errors();
                $text = (new DOMXPath($pd))->query('//*[contains(@class, "lower-content")]//*[contains(concat(" ", normalize-space(@class), " "), " text ")]')->item(0);
                if ($text) {
                    foreach (iterator_to_array($text->getElementsByTagName('h6')) as $h6) {
                        $role = trim($h6->textContent) ?: $role;
                        $h6->parentNode->removeChild($h6);
                    }
                    $bio = $this->clean($pd->saveHTML($text));
                }
            }

            $out .= '<article class="pt-person">'
                .($photo ? '<img src="'.e($photo).'" alt="'.e($name).'" loading="lazy">' : '')
                .'<div><h2>'.e($name).'</h2>'.($role !== '' ? '<p class="pt-person-role">'.e($role).'</p>' : '').$bio.'</div></article>'."\n";
        }

        return $out !== '' ? '<div class="pt-people">'."\n".$out.'</div>' : $this->clean($raw);
    }

    /** Wstęp „Naszych działań” (w WP strona miała same kafelki): akapity „Wsparcie dla dzieci/rodziców” ze strony głównej. */
    private function actionsIntro(array $pages): string
    {
        $home = collect($pages)->firstWhere('slug', 'homepage-one');
        $text = $home ? $home['content']['rendered'] : '';
        $out = '';
        foreach (['Wsparcie dla dzieci' => '/zajecia-dla-dzieci', 'Wsparcie dla rodziców' => '/zajecia-dla-rodzicow'] as $heading => $url) {
            if (preg_match('~<h2[^>]*>\s*'.preg_quote($heading, '~').'\s*</h2>(.*?)<a ~su', $text, $m)) {
                $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                $out .= '<h2>'.e($heading).'</h2><p>'.e($plain).'</p><p><a href="'.$url.'">Czytaj więcej: '.e(mb_strtolower($heading)).'</a></p>';
            }
        }

        return $out;
    }

    // ── Czyszczenie HTML ─────────────────────────────────────────────

    private const KEEP = ['p', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'a', 'strong', 'em', 'b', 'i', 'u', 'img', 'br',
        'table', 'thead', 'tbody', 'tr', 'td', 'th', 'blockquote', 'figure', 'figcaption', 'hr', 'iframe'];

    private const DROP_CLASSES = ['services-section', 'sponsors-section', 'main-slider', 'map-section', 'contact-form', 'map-outer', 'rev_slider_wrapper', 'arrow-box', 'icon-box', 'overlay-box', 'social-icon-one', 'social-icon-three', 'new-posts'];

    private function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="wp-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $xp = new DOMXPath($doc);

        foreach (iterator_to_array($xp->query('//script|//style|//link|//noscript|//form|//comment()|//input|//button|//select|//textarea')) as $n) {
            $n->parentNode?->removeChild($n);
        }
        foreach (self::DROP_CLASSES as $cls) {
            foreach (iterator_to_array($xp->query('//*[contains(concat(" ", normalize-space(@class), " "), " '.$cls.' ")]')) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        // Odstępy King Composera (puste divy z wysokością).
        foreach (iterator_to_array($xp->query('//div[contains(@style, "height") and not(normalize-space()) and not(.//img)]')) as $n) {
            $n->parentNode?->removeChild($n);
        }

        $root = $doc->getElementById('wp-root') ?? $doc->documentElement;
        $out = $this->walk($root);

        // Sprzątanie: puste akapity, wielokrotne <br>, nagłówek H1 → H2.
        for ($i = 0; $i < 3; $i++) {
            $out = preg_replace(['~<(p|li|h\d|strong|em|b|i|u)>(\s|&nbsp;|\x{00a0}|<br\s*/?>)*</\1>~u', '~<(ul|ol)>\s*</\1>~'], '', $out);
        }
        $out = preg_replace('~(<br\s*/?>\s*){3,}~', '<br><br>', $out);
        $out = preg_replace('~Sorry, nothing found\.?~', '', $out);

        return trim(preg_replace("~\n{3,}~", "\n\n", $out));
    }

    private function walk(DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $html .= htmlspecialchars($child->nodeValue, ENT_QUOTES | ENT_HTML5, 'UTF-8', false);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if ($tag === 'h1') {
                $tag = 'h2';
            }
            $inner = $this->walk($child);

            if (! in_array($tag, self::KEEP, true)) {
                // Kontenery (div, section, span…): bez znacznika; blokowe dostają podział akapitu.
                $html .= in_array($tag, ['div', 'section', 'article'], true) && trim(strip_tags($inner, '<img><iframe>')) !== ''
                    && ! preg_match('~<(p|h\d|ul|ol|table|figure|blockquote)\b~', $inner)
                    ? "\n<p>".trim($inner)."</p>\n" : $inner;

                continue;
            }

            switch ($tag) {
                case 'a':
                    $href = $this->rewrite((string) $child->getAttribute('href'));
                    if ($href === '' || $href === '#' || trim(strip_tags($inner, '<img>')) === '') {
                        $html .= $inner;
                        break;
                    }
                    $ext = preg_match('~^https?://~', $href) && ! str_contains($href, (string) parse_url(config('app.url'), PHP_URL_HOST));
                    $html .= '<a href="'.e($href).'"'.($ext ? ' target="_blank" rel="noopener"' : '').'>'.$inner.'</a>';
                    break;
                case 'img':
                    $src = $child->getAttribute('src');
                    $local = $src !== '' ? $this->file($src) : null;
                    if ($local) {
                        $html .= '<img src="'.e($local).'" alt="'.e(trim($child->getAttribute('alt'))).'" loading="lazy">';
                    }
                    break;
                case 'iframe':
                    $src = $child->getAttribute('src');
                    if (preg_match('~^https://(www\.)?(youtube\.com|youtube-nocookie\.com|player\.vimeo\.com)/~', $src)) {
                        $html .= '<iframe src="'.e($src).'" title="Film" allowfullscreen loading="lazy"></iframe>';
                    }
                    break;
                case 'br':
                case 'hr':
                    $html .= '<'.$tag.'>';
                    break;
                case 'td':
                case 'th':
                    $span = '';
                    foreach (['colspan', 'rowspan'] as $a) {
                        if ($child->hasAttribute($a)) {
                            $span .= ' '.$a.'="'.(int) $child->getAttribute($a).'"';
                        }
                    }
                    $html .= '<'.$tag.$span.'>'.trim($inner).'</'.$tag.'>';
                    break;
                default:
                    if (in_array($tag, ['strong', 'b', 'em', 'i', 'u'], true) && trim($inner) === '') {
                        break;
                    }
                    $block = in_array($tag, ['p', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'table', 'tr', 'blockquote', 'figure'], true);
                    $html .= ($block ? "\n" : '').'<'.$tag.'>'.($block ? trim($inner) : $inner).'</'.$tag.'>'.($block ? "\n" : '');
            }
        }

        return $html;
    }

    /** Link: adres na pietrus.org.pl → nowy adres w weCMS (pliki z uploads pobierane lokalnie). */
    private function rewrite(string $href): string
    {
        $href = trim($href);
        if ($href === '' || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:') || str_starts_with($href, '#')) {
            return $href;
        }
        $host = parse_url($href, PHP_URL_HOST);
        $own = $host === null || preg_match('~(^|\.)pietrus\.org\.pl$~', (string) $host);
        if (! $own) {
            return $href;
        }
        if (str_contains($href, '/wp-content/uploads/')) {
            return $this->file($href) ?? $href;
        }
        $path = $this->path($href);
        $query = parse_url($href, PHP_URL_QUERY);
        if ($query && preg_match('~(^|&)p=(\d+)~', $query, $m) && isset($this->links['/?p='.$m[2]])) {
            return $this->links['/?p='.$m[2]];
        }
        if (isset($this->links[$path])) {
            return $this->links[$path];
        }
        // /dzialania/zajecia-dla-dzieci → ostatni segment, jeśli to znana strona.
        $last = '/'.basename($path);
        foreach ($this->links as $old => $new) {
            if (basename($old) === basename($path) && $new !== '/') {
                return $new;
            }
        }

        return $path === '/' ? '/' : $last;
    }

    /** Pobiera plik z wp-content/uploads do storage/app/public/wp i zwraca jego adres. */
    private function file(string $url): ?string
    {
        $abs = $this->absolute($url);
        if (! str_contains($abs, '/wp-content/')) {
            return preg_match('~^https?://~', $abs) ? $abs : null;
        }
        if (isset($this->files[$abs])) {
            return $this->files[$abs];
        }
        $rel = 'wp/'.ltrim(Str::after(parse_url($abs, PHP_URL_PATH), '/wp-content/uploads/'), '/');
        $rel = preg_replace('~[^A-Za-z0-9/._-]~', '-', rawurldecode($rel));
        if (! Storage::disk('public')->exists($rel)) {
            $res = $this->http()->get($abs);
            if (! $res->ok()) {
                $this->warn('  plik '.$abs.': HTTP '.$res->status());

                return $this->files[$abs] = null;
            }
            Storage::disk('public')->put($rel, $res->body());
        }

        return $this->files[$abs] = '/storage/'.$rel;
    }

    private function absolute(string $url): string
    {
        $url = html_entity_decode(trim($url), ENT_QUOTES, 'UTF-8');
        if (str_starts_with($url, '//')) {
            return 'https:'.$url;
        }
        if (str_starts_with($url, '/')) {
            return $this->src.$url;
        }

        $url = preg_replace('~^http://~', 'https://', $url);
        // Polskie znaki i spacje w nazwach plików: koduj każdy segment ścieżki.
        $parts = parse_url($url);
        if (! empty($parts['host']) && ! empty($parts['path'])) {
            $path = implode('/', array_map(fn ($seg) => rawurlencode(rawurldecode($seg)), explode('/', $parts['path'])));
            $url = ($parts['scheme'] ?? 'https').'://'.$parts['host'].$path.(isset($parts['query']) ? '?'.$parts['query'] : '');
        }

        return $url;
    }
}
