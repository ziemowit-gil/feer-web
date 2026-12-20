<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Event as EventModel;
use App\Models\NavItem;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Observers\BannerObserver;
use App\Observers\EventObserver;
use App\Observers\NewsCategoryObserver;
use App\Observers\NewsObserver;
use App\Observers\PageObserver;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Microsoft\Provider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Obsługa zapisu na webinar — domyślnie lokalna. Podmień to wiązanie,
        // aby przekierować zapisy do zewnętrznego systemu (izolacja integracji).
        $this->app->bind(
            \App\Services\Webinar\RegistrationHandler::class,
            \App\Services\Webinar\LocalRegistrationHandler::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Krótkie adresy portali kategorii: {adres}.feer.org.pl → /portal/{adres} (przed resztą grupy „web”).
        $this->app['router']->prependMiddlewareToGroup('web', \App\Http\Middleware\RedirectPortalSubdomain::class);
        // Ważność konta (od–do) i ograniczenia podczas przełączenia na cudze konto — dla każdej zalogowanej sesji.
        $this->app['router']->pushMiddlewareToGroup('web', \App\Http\Middleware\GuardAccountSession::class);

        // Pola zablokowane dla grupy (Użytkownicy → Grupy → „Pola, których grupa nie zmienia”): przy każdym zapisie
        // strony, aktualności i działania zostają stare wartości — niezależnie od formularza, który je wysłał.
        foreach ([\App\Models\Page::class, \App\Models\News::class, \App\Models\Project::class] as $lockedModel) {
            $lockedModel::updating(fn ($model) => \App\Support\EditorPermissions::guardLocked($model));
            $lockedModel::creating(fn ($model) => \App\Support\EditorPermissions::guardLockedOnCreate($model));
        }

        // Dziennik logowań (jak sys_log w TYPO3): udane, nieudane i wylogowania, z adresem IP (App\Models\Activity).
        // Przełączenie na cudze konto ma własne wpisy (ImpersonationController), więc jego logowania pomijamy.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($event) {
            if (\App\Http\Controllers\Admin\ImpersonationController::$switching || ! $event->user instanceof \App\Models\User) {
                return;
            }
            activity('auth')->causedBy($event->user)->performedOn($event->user)->event('login')
                ->withProperties(['label' => $event->user->name, 'remember' => (bool) $event->remember])->log('Logowanie');
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Failed::class, function ($event) {
            // Panel SektorCMS (baza centralna) ma własny dziennik (App\SaaS\Models\Activity).
            if ($event->guard === 'landlord') {
                return;
            }
            $logger = activity('auth')->event('login_failed')
                ->withProperties(['label' => mb_substr((string) ($event->credentials['email'] ?? ''), 0, 120)]);
            if ($event->user instanceof \App\Models\User) {
                $logger->performedOn($event->user);
            }
            $logger->log('Nieudane logowanie');
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Logout::class, function ($event) {
            if (\App\Http\Controllers\Admin\ImpersonationController::$switching || ! $event->user instanceof \App\Models\User) {
                return;
            }
            activity('auth')->causedBy($event->user)->performedOn($event->user)->event('logout')
                ->withProperty('label', $event->user->name)->log('Wylogowanie');
        });

        Blade::directive('shortcodes', fn ($expr) => "<?php echo \\App\\Support\\ShortcodeParser::render($expr); ?>");

        Banner::observe(BannerObserver::class);
        News::observe(NewsObserver::class);
        NewsCategory::observe(NewsCategoryObserver::class);
        Page::observe(PageObserver::class);
        EventModel::observe(EventObserver::class);

        // Rejestracja providera Microsoft 365 dla Laravel Socialite.
        Event::listen(function (SocialiteWasCalled $event) {
            $event->extendSocialite('microsoft', Provider::class);
        });

        // Transport „msgraph" (Microsoft 365 przez Graph API). Dane uwierzytelniające
        // rozwiązywane leniwie — w chwili budowy mailera — więc zmiany w panelu
        // działają bez restartu, a testy mogą podstawić ustawienia po starcie aplikacji.
        Mail::extend('msgraph', function (array $config) {
            try {
                $config = array_merge($config, array_filter(SiteSetting::current()->msGraphConfig(), fn ($v) => $v !== null));
            } catch (\Throwable $e) {
                // Brak bazy — zostają wartości z config/mail.php (.env).
            }

            return \App\Mail\Transport\MicrosoftGraphTransport::fromConfig($config);
        });

        // Konfiguracja poczty z panelu nadpisuje .env (SMTP). Owinięte w try/catch,
        // bo tabela ustawień może jeszcze nie istnieć (np. podczas instalacji).
        try {
            $settings = SiteSetting::current();
            $this->applySiteUrl($settings);
            $this->applyMailConfig($settings);
            config($settings->szoConfigOverrides());
            config($settings->cleantalkConfigOverrides());
        } catch (\Throwable $e) {
            // Brak zmigrowanej bazy / ustawień — zostajemy przy konfiguracji z .env.
        }

        View::composer(['partials.header', 'templates.municipality.partials.header', 'templates.ngo.partials.header', 'templates.wrzos.partials.header', 'templates.pietrus.partials.header', 'templates.bezpieczenstwo.partials.header', 'templates.vm.partials.header', 'templates.test2.partials.header', 'templates.test3.partials.header', 'templates.elearning.partials.header', 'templates.podcasts.partials.header', 'templates.materialy.partials.header'], function ($view) {
            // Only categories that have at least one active (non-completed)
            // project appear in the menu — mirroring the projects list and the
            // category pages, which hide completed projects. Categories with no
            // projects, or only archived ones, are left out entirely.
            $view->with(
                'navCategories',
                Category::with(['publishedProjects' => fn ($query) => $query->where('is_completed', false)])
                    ->orderBy('order')->orderBy('name')->get()
                    ->filter(fn ($category) => $category->publishedProjects->isNotEmpty())
            );

            // Whether any published, completed project exists — used to show the
            // "To już zrobiliśmy" (archive) link in the projects menu.
            $view->with(
                'navHasProjectArchive',
                Project::where('is_published', true)->where('is_completed', true)->exists()
            );

            $view->with(
                'navPages',
                // „Menu podstron”: strony główne z „Dodaj do menu”, bez „Ukryj w menu” i folderów systemowych.
                Page::excludeHiddenInMenu(Page::forCurrentSite()->whereNull('parent_id')->whereNull('project_id')->where('is_published', true)->where('show_in_menu', true)->where('type', '!=', 'sys_folder'))
                    ->with('menuChildren')->orderBy('order')->orderBy('title')->get()
            );

            $siteSettings = SiteSetting::current();

            // Najbliższe szkolenie do karty w mega menu działań: jedno zapytanie na kilka minut dla wszystkich
            // odwiedzających, a nie przy każdym renderze nagłówka. Brak modułu lub błąd = brak karty.
            $navNextEvent = null;
            if ($siteSettings->isModuleEnabled('events')) {
                try {
                    $navNextEvent = Cache::remember('nav_next_event:'.$siteSettings->id, 300, fn () => EventModel::upcoming()->orderBy('starts_at')->first());
                } catch (\Throwable) {
                    $navNextEvent = null;
                }
            }
            $view->with('navNextEvent', $navNextEvent);

            $view->with(
                'navItems',
                NavItem::forCurrentSite()->where('location', 'main')->whereNull('parent_id')->where('is_active', true)->with('children')
                    ->orderBy('order')->get()
                    ->filter(fn (NavItem $item) => ! $item->module || $siteSettings->isModuleEnabled($item->module))
            );
        });

        View::composer(['partials.footer', 'templates.municipality.partials.footer', 'templates.ngo.partials.footer', 'templates.wrzos.partials.footer', 'templates.pietrus.partials.footer', 'templates.bezpieczenstwo.partials.footer', 'templates.vm.partials.footer', 'templates.test2.partials.footer', 'templates.test3.partials.footer', 'templates.elearning.partials.footer', 'templates.podcasts.partials.footer', 'templates.materialy.partials.footer', 'templates.bu2.partials.footer'], function ($view) {
            $siteSettings = SiteSetting::current();

            $view->with(
                'footerNavItems',
                NavItem::forCurrentSite()->where('location', 'footer')->where('is_active', true)
                    ->orderBy('order')->get()
                    ->filter(fn (NavItem $item) => ! $item->module || $siteSettings->isModuleEnabled($item->module))
            );
        });

        // Kreator instalacji (install.*) działa na pustej bazie — bez ustawień witryny.
        View::composer('*', function ($view) {
            if (! str_starts_with($view->getName(), 'install.') && ! str_starts_with($view->getName(), 'saas.') && ! str_starts_with($view->getName(), 'sektorcms.')) {
                $view->with('siteSettings', SiteSetting::current());
            }
        });
    }

    /**
     * Nadpisz główny adres strony (config('app.url') oraz root URL generatora
     * linków) wartością ustawioną w panelu. Dzięki temu linki bezwzględne
     * (sitemap, e-maile, powiadomienia) używają adresu z panelu zamiast APP_URL.
     * Puste pole = dziedziczenie z .env, jak dotychczas.
     */
    private function applySiteUrl(SiteSetting $settings): void
    {
        $url = trim((string) $settings->site_url);

        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return;
        }

        $url = rtrim($url, '/');
        config(['app.url' => $url]);
        URL::forceRootUrl($url);

        if (str_starts_with($url, 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Nadpisz konfigurację poczty (config/mail) wartościami z panelu, gdy admin
     * skonfigurował własny serwer SMTP. Puste pola dziedziczą z .env.
     */
    private function applyMailConfig(SiteSetting $settings): void
    {
        if (filled($settings->mail_from_address)) {
            config(['mail.from.address' => $settings->mail_from_address]);
        }
        if (filled($settings->mail_from_name)) {
            config(['mail.from.name' => $settings->mail_from_name]);
        }

        // Wbudowana poczta PHP: użyj mailera „sendmail" (pipe do binarki systemowej),
        // bez potrzeby konfigurowania SMTP. Odpowiednik funkcji mail() na hostingu.
        if ($settings->mail_transport === 'sendmail') {
            config(['mail.default' => 'sendmail']);

            return;
        }

        // Microsoft 365 przez Graph API: cała poczta serwisu idzie przez skrzynkę
        // z panelu. Bez kompletu danych zostajemy przy .env — brak awarii wysyłki.
        if ($settings->mail_transport === 'msgraph') {
            if ($settings->msGraphConfigured()) {
                config(['mail.default' => 'msgraph']);
            }

            return;
        }

        if (! $settings->mailConfigured()) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => array_merge(config('mail.mailers.smtp'), array_filter([
                'host' => $settings->mail_host,
                'port' => $settings->mail_port,
                'username' => $settings->mail_username,
                'password' => $settings->mail_password,
                'scheme' => $settings->mail_encryption === 'ssl' ? 'smtps' : null,
            ], fn ($value) => filled($value))),
        ]);
    }
}
