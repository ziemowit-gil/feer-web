<?php

/*
 * Wydajność: full-page cache (App\Http\Middleware\FullPageCache), cache fragmentów i danych z grupami
 * (App\Support\Performance\TaggedCache), inwalidacja po zmianie treści (CacheInvalidator),
 * lazy loading i przepisywanie adresów na CDN (HtmlMediaOptimizer), czyszczenie Cloudflare (CloudflarePurger).
 * Opis architektury: docs/wydajnosc-cache.md.
 */
return [

    'page_cache' => [
        'enabled' => env('PAGE_CACHE', false),

        // Magazyn z config/cache.php; null = domyślny (CACHE_STORE).
        'store' => env('PAGE_CACHE_STORE'),

        'ttl' => (int) env('PAGE_CACHE_TTL', 1800),

        // Ścieżki, których nigdy nie buforujemy (wzorce jak Request::is()).
        'except' => [
            'admin', 'admin/*', 'login', 'logout', 'register', 'password/*', 'two-factor*', 'profile*',
            'api/*', 'mcp/*', 'up', 'install*', 'sklep/koszyk*', 'sklep/zamowienie*', 'koszyk*',
            'n/*', 'newsletter/potwierdz*', 'cookie-consent', 'livewire/*', 'sitemap*', 'feed*', 'rss*',
        ],

        // Parametry zapytania pomijane w kluczu (kampanie, kliknięcia reklam).
        'ignored_query' => ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'fbclid', 'gclid', 'msclkid', 'mc_cid', 'mc_eid'],

        // Strona z innymi parametrami jest buforowana tylko, gdy jest ich najwyżej tyle (np. ?page=2).
        'max_query_params' => 2,

        // Klucze sesji, które personalizują stronę (koszyk sklepu) — gdy są niepuste, strona idzie bez cache.
        'personal_session_keys' => ['sklep_cart', 'sklep_discount_code'],

        // Fragmenty HTML, przy których strona idzie bez cache (formularze z żetonem antyspamowym SpamGuard).
        'skip_markers' => ['name="form_check"'],

        // Nie zapisujemy stron większych niż tyle bajtów.
        'max_bytes' => 2 * 1024 * 1024,
    ],

    'fragments' => [
        'enabled' => env('FRAGMENT_CACHE', true),
        'ttl' => (int) env('FRAGMENT_CACHE_TTL', 3600),
    ],

    // Zapis/usunięcie tych modeli czyści cache stron i fragmentów witryny (site_id) albo całej sieci.
    'invalidate_on' => [
        App\Models\Page::class, App\Models\News::class, App\Models\NewsCategory::class, App\Models\Event::class,
        App\Models\EventFaq::class, App\Models\Banner::class, App\Models\BannerZone::class, App\Models\NavItem::class,
        App\Models\SiteSetting::class, App\Models\HeroSlide::class, App\Models\Slider::class, App\Models\Partner::class,
        App\Models\Faq::class, App\Models\Project::class, App\Models\Campaign::class, App\Models\GalleryImage::class,
        App\Models\PageImage::class, App\Models\EducationalMaterial::class, App\Models\Course::class,
        App\Models\CourseEdition::class, App\Models\Podcast::class, App\Models\JobOffer::class, App\Models\VolunteerAd::class,
        App\Models\LandingPage::class, App\Models\ListingSection::class, App\Models\ContentBlock::class,
        App\Models\TileSet::class, App\Models\QuickAction::class, App\Models\Organization::class, App\Models\Member::class,
        App\Models\Facilitator::class, App\Models\Coordinator::class, App\Models\AnnualReport::class,
        App\Models\BipDocument::class, App\Models\EtrContent::class, App\Models\FeerBand::class, App\Models\HelpPoint::class,
        App\Models\Tag::class, App\Models\Category::class, App\Models\Poll::class, App\Models\Redirect::class,
        App\Models\SiteAddressRedirect::class, App\Models\OfferDocumentChange::class, App\Models\Attachment::class,
    ],

    'media' => [
        // Dodawanie loading="lazy" i decoding="async" do <img>/<iframe> w odpowiedziach HTML.
        'lazy' => env('HTML_LAZY_MEDIA', true),

        // Tyle pierwszych obrazów (above the fold, LCP) zostaje bez lazy; pierwszy dostaje fetchpriority="high".
        'eager_images' => 2,
    ],

    'cdn' => [
        // Np. https://cdn.feer.org.pl — puste wyłącza przepisywanie adresów.
        'url' => env('CDN_URL'),

        // Przedrostki ścieżek zasobów statycznych przepisywanych na CDN.
        'paths' => ['/build/', '/storage/', '/media/', '/images/', '/img/', '/fonts/', '/vendor/'],

        // Czyszczenie Cloudflare przez API po zmianie treści.
        'cloudflare' => [
            'enabled' => env('CLOUDFLARE_PURGE', false),
            'zone_id' => env('CLOUDFLARE_ZONE_ID'),
            'token' => env('CLOUDFLARE_API_TOKEN'),
        ],
    ],
];
