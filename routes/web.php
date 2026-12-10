<?php

use App\Http\Controllers\Auth\MemberMicrosoftAuthController;
use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\AnnualReportController as AdminAnnualReportController;
use App\Http\Controllers\Admin\ApprovalController as AdminApprovalController;
use App\Http\Controllers\Admin\CalendarController as AdminCalendarController;
use App\Http\Controllers\Admin\EditLockController as AdminEditLockController;
use App\Http\Controllers\Admin\HelpPointController as AdminHelpPointController;
use App\Http\Controllers\Admin\OrganizationController as AdminOrganizationController;
use App\Http\Controllers\FederationController;
use App\Http\Controllers\MemberOrganizationController;
use App\Http\Controllers\OrganizationLoginController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\RevisionController as AdminRevisionController;
use App\Http\Controllers\Admin\SearchController as AdminSearchController;
use App\Http\Controllers\Admin\TrashController as AdminTrashController;
use App\Http\Controllers\Admin\LinkCheckController as AdminLinkCheckController;
use App\Http\Controllers\Admin\LandingPageController as AdminLandingPageController;
use App\Http\Controllers\Admin\AttachmentController as AdminAttachmentController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ContentPortabilityController as AdminContentPortabilityController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EducationalMaterialController as AdminEducationalMaterialController;
use App\Http\Controllers\Admin\SklepOrderController as AdminSklepOrderController;
use App\Http\Controllers\Admin\SklepDiscountCodeController as AdminSklepDiscountCodeController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Admin\GalleryImageController;
use App\Http\Controllers\Admin\HeroSlideController;
use App\Http\Controllers\Admin\MaterialSubscriberController as AdminMaterialSubscriberController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\MediaToolsController;
use App\Http\Controllers\Admin\ContentA11yController;
use App\Http\Controllers\Admin\MeetingSignupController as AdminMeetingSignupController;
use App\Http\Controllers\Admin\NavItemController;
use App\Http\Controllers\Admin\NewsCategoryController as AdminNewsCategoryController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PageImageController as AdminPageImageController;
use App\Http\Controllers\Admin\PartnerController as AdminPartnerController;
use App\Http\Controllers\Admin\PollController as AdminPollController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\QuickActionController as AdminQuickActionController;
use App\Http\Controllers\Admin\RedirectController as AdminRedirectController;
use App\Http\Controllers\Admin\GdprClauseController as AdminGdprClauseController;
use App\Http\Controllers\Admin\AccessibilityReportController as AdminAccessibilityReportController;
use App\Http\Controllers\Admin\ColorController as AdminColorController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\TimelineController as AdminTimelineController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\UserGroupController as AdminUserGroupController;
use App\Http\Controllers\Admin\ContentTemplateController as AdminContentTemplateController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\Admin\VolunteerAdController as AdminVolunteerAdController;
use App\Http\Controllers\Admin\MailTemplateController as AdminMailTemplateController;
use App\Http\Controllers\Admin\ModuleController as AdminModuleController;
use App\Http\Controllers\Admin\WcagScanController as AdminWcagScanController;
use App\Http\Controllers\AccessibilityController;
use App\Http\Controllers\AccessibilityReportController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EducationalMaterialController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\HelpMapController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\MaterialSubscriberController;
use App\Http\Controllers\MeetingSignupController;
use App\Http\Controllers\NewsArchiveController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PollVoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ShortcutController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\Bip\BipController;
use App\Http\Controllers\Bip\BipDocumentController as AdminBipDocumentController;
use App\Http\Controllers\BannerTrackingController;
use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\BannerZoneController as AdminBannerZoneController;
use App\Http\Controllers\Admin\HomepageLayoutController;
use App\Http\Controllers\Admin\BrandAccessUserController as AdminBrandAccessUserController;
use App\Http\Controllers\Admin\DocxImportController;
use App\Http\Controllers\Admin\FacilitatorController as AdminFacilitatorController;
use App\Http\Controllers\Admin\EtrController as AdminEtrController;
use App\Http\Controllers\Admin\MemberInvitationController as AdminMemberInvitationController;
use App\Http\Controllers\Admin\CacheController as AdminCacheController;
use App\Http\Controllers\Admin\HealthCheckController as AdminHealthCheckController;
use App\Http\Controllers\EtrController;
use App\Http\Controllers\MemberInvitationController;
use App\Http\Controllers\VolunteerController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\Admin\CampaignController as AdminCampaignController;
use App\Http\Controllers\JobOfferController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\CourseNotificationController as AdminCourseNotificationController;
use App\Http\Controllers\Admin\CourseRegistrationController as AdminCourseRegistrationController;
use App\Http\Controllers\Admin\JobOfferController as AdminJobOfferController;
use App\Http\Controllers\SklepController;
use App\Http\Controllers\Przelewy24WebhookController;
use App\Http\Controllers\JoinUsController;
use App\Http\Controllers\CooperationFormController;
use App\Http\Controllers\Admin\CooperationRequestController as AdminCooperationRequestController;
use App\Http\Controllers\PodcastController;
use App\Http\Controllers\PayuWebhookController;
use App\Http\Controllers\Admin\PodcastController as AdminPodcastController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\Admin\FormularzeController as AdminFormularzeController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\InstallController;
use App\Http\Middleware\RedirectIfInstalled;
use Illuminate\Support\Facades\Route;

// ── Instalator ────────────────────────────────────────────────────────────────
Route::middleware([RedirectIfInstalled::class])->prefix('install')->group(function () {
    Route::get('/',  [InstallController::class, 'index'])->name('install.index');
    Route::post('/', [InstallController::class, 'post'])->name('install.post');
});

// Poza RedirectIfInstalled — instalacja jest już zakończona (installed.lock istnieje)
// w chwili, gdy wdrażający dociera do kroku "done" i pobiera certyfikat.
Route::get('/install/certificate', [InstallController::class, 'downloadCertificate'])->name('install.certificate');

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/etr', [EtrController::class, 'about'])->name('etr.about');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/mapa-strony', [SitemapController::class, 'page'])->name('sitemap.page');

// Szablon „kreatywni”: podstrona warsztatu z oferty (Mikrooferta – Kreatywni) — zdjęcie, opis, cena, zamówienie.
Route::get('/warsztat/{slug}', [\App\Http\Controllers\KreatywniOfferItemPageController::class, 'show'])->name('kreatywni.offer-item')->where('slug', '[A-Za-z0-9\-]+');

Route::middleware('module:projects')->group(function () {
    Route::get('/dzialania', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/dzialania/archiwum', [ProjectController::class, 'archive'])->name('projects.archive');
    Route::get('/dzialania/{project:slug}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/dzialania/{project:slug}/pytanie', [\App\Http\Controllers\ProjectQuestionController::class, 'show'])->name('projects.ask');
    Route::post('/dzialania/{project:slug}/pytanie', [\App\Http\Controllers\ProjectQuestionController::class, 'store'])->name('projects.ask.store')->middleware('throttle:10,1');
    // Dawne adresy „/projekty" → stałe przekierowania na „/dzialania" (zmiana nazwy sekcji).
    Route::get('/projekty', fn () => redirect()->to(url('/dzialania'), 301));
    Route::get('/projekty/archiwum', fn () => redirect()->to(url('/dzialania/archiwum'), 301));
    Route::get('/projekty/{slug}', fn (string $slug) => redirect()->to(url('/dzialania/'.$slug), 301))->where('slug', '[A-Za-z0-9\-]+');
    Route::get('/kategoria/{category:slug}', [ProjectController::class, 'category'])->name('categories.show');
    // Portal kategorii (subdomena {adres}.feer.org.pl przekierowuje tutaj — RedirectPortalSubdomain).
    Route::get('/portal/{portal}/rss.xml', [\App\Http\Controllers\PortalController::class, 'feed'])->name('portal.feed')->where('portal', '[a-z0-9-]+')->middleware('module:portals');
    Route::get('/portal/{portal}', [\App\Http\Controllers\PortalController::class, 'show'])->name('portal.show')->where('portal', '[a-z0-9-]+')->middleware('module:portals');
});

Route::get('/organizacje-czlonkowskie', [FederationController::class, 'organizations'])->name('federation.organizations');
Route::get('/organizacje-czlonkowskie/{organization:slug}', [FederationController::class, 'organizationShow'])->name('federation.organizations.show');
// Uwaga: /dolacz-do-nas jest już zajęte przez generyczną stronę „Dołącz do nas"
// (oferty pracy + wolontariat, JoinUsController) — członkostwo w federacji ma
// osobny, bardziej precyzyjny adres.
Route::get('/dolacz-do-federacji', [FederationController::class, 'joinUs'])->name('federation.join');
Route::post('/dolacz-do-federacji', [FederationController::class, 'submitApplication'])->name('federation.join.submit')->middleware('throttle:5,10');
Route::get('/dolacz-do-federacji/krs/{krs}', [FederationController::class, 'lookupKrs'])->name('federation.join.krs')->middleware('throttle:20,1')->where('krs', '[0-9]{1,10}');

Route::get('/mapa-pomocy', [HelpMapController::class, 'index'])->name('help-map.index')->middleware('module:help_map');

// Samoobsługowa edycja danych organizacji z poziomu Strefy członkowskiej
// (logowanie indywidualne per organizacja — patrz OrganizationLoginController).
Route::get('/organizacje/logowanie', [OrganizationLoginController::class, 'showLogin'])->name('organization.login');
Route::post('/organizacje/logowanie', [OrganizationLoginController::class, 'login'])->name('organization.login.submit')->middleware('throttle:10,1');
Route::post('/organizacje/wyloguj', [OrganizationLoginController::class, 'logout'])->name('organization.logout');
Route::get('/organizacje/panel', [MemberOrganizationController::class, 'edit'])->name('organization.panel.edit');
Route::put('/organizacje/panel', [MemberOrganizationController::class, 'update'])->name('organization.panel.update');
Route::delete('/organizacje/panel/zdjecia/{media}', [MemberOrganizationController::class, 'destroyPhoto'])->name('organization.panel.photos.destroy');

Route::middleware('module:news')->group(function () {
    Route::get('/aktualnosci', [NewsController::class, 'index'])->name('news.index');
    Route::get('/archiwum', [NewsArchiveController::class, 'index'])->name('news.archiwum');
    // Kanał RSS — przed trasą ze slugiem, inaczej „rss.xml" zostałoby uznane za slug aktualności.
    Route::get('/aktualnosci/rss.xml', [FeedController::class, 'news'])->name('news.feed');
    Route::get('/rss.xml', [FeedController::class, 'news'])->name('feed');
    Route::get('/aktualnosci/{news:slug}', [NewsController::class, 'show'])->name('news.show');
    Route::get('/aktualnosci/{news:slug}/pdf', [NewsController::class, 'pdf'])->name('news.pdf');
});

Route::post('/ankieta/{poll}/glosuj', [PollVoteController::class, 'store'])->name('polls.vote')->middleware(['module:polls', 'throttle:3,1']);

Route::middleware('module:materials')->group(function () {
    Route::get('/materialy', [EducationalMaterialController::class, 'index'])->name('materials.index');
    Route::post('/materialy/zapis', [MaterialSubscriberController::class, 'store'])->name('materials.subscribe')->middleware('throttle:5,1');
});

// Sklep — zakup materiałów edukacyjnych, płatność Przelewy24 (zakup jako gość).
Route::middleware('module:sklep')->prefix('sklep')->name('sklep.')->group(function () {
    Route::get('/', [SklepController::class, 'index'])->name('index');
    Route::get('pobierz/{token}', [SklepController::class, 'download'])->name('download');
    Route::get('zamowienie/{order}/potwierdzenie', [SklepController::class, 'confirmation'])->name('confirmation');
    Route::get('koszyk', [SklepController::class, 'cart'])->name('cart');
    Route::post('koszyk/rabat', [SklepController::class, 'applyDiscount'])->name('cart.discount')->middleware('throttle:10,1');
    Route::post('koszyk/checkout', [SklepController::class, 'checkout'])->name('checkout')->middleware('throttle:10,1');
    Route::post('koszyk/dodaj/{material}', [SklepController::class, 'addToCart'])->name('cart.add');
    Route::post('koszyk/usun/{material}', [SklepController::class, 'removeFromCart'])->name('cart.remove');
    Route::get('{material}', [SklepController::class, 'show'])->name('show');
});


Route::middleware('module:volunteering')->group(function () {
    Route::get('/wolontariat', [VolunteerController::class, 'index'])->name('volunteer.index');
    Route::get('/wolontariat/{ad:slug}', [VolunteerController::class, 'show'])->name('volunteer.show');
});

Route::middleware('module:courses')->group(function () {
    Route::get('/zajecia', [CourseController::class, 'index'])->name('courses.index');
    Route::post('/zajecia/{course:slug}/zapis', [CourseController::class, 'register'])->name('courses.register')->middleware('throttle:10,1');
    Route::post('/zajecia/{course:slug}/powiadom', [CourseController::class, 'notify'])->name('courses.notify')->middleware('throttle:10,1');
    Route::get('/zajecia/{course:slug}/termin/{edition}.ics', [CourseController::class, 'ics'])->whereNumber('edition')->name('courses.ics');
    Route::get('/zajecia/{course:slug}/karta.pdf', [CourseController::class, 'card'])->name('courses.card');
    Route::get('/zajecia/{course:slug}/zgloszenie/{reference}', [CourseController::class, 'done'])->name('courses.done');
    Route::get('/zajecia/{course:slug}', [CourseController::class, 'show'])->name('courses.show');
});

Route::middleware('module:jobs')->group(function () {
    Route::get('/praca', [JobOfferController::class, 'index'])->name('praca.index');
    Route::get('/praca/{offer:slug}/pdf', [JobOfferController::class, 'pdf'])->name('praca.pdf');
    Route::get('/praca/{offer:slug}', [JobOfferController::class, 'show'])->name('praca.show');
});

Route::get('/dolacz-do-nas', [JoinUsController::class, 'index'])->name('join-us.index');
// Dawna strona kafelków „/dolacz" → nowa strona „Dołącz do nas" (przed trasą stron, żeby wygrać z /{page:slug}).
Route::get('/dolacz', fn () => redirect()->to(url('/dolacz-do-nas'), 301));

Route::middleware('module:events')->group(function () {
    Route::get('/wydarzenia', [EventController::class, 'index'])->name('events.index');
    Route::get('/wydarzenia/{event:slug}', [EventController::class, 'show'])->name('events.show');
});

Route::get('/faq', [FaqController::class, 'index'])->name('faq.index')->middleware('module:faq');

Route::get('/sprawozdania', [ReportController::class, 'index'])->name('reports.index')->middleware('module:reports');

Route::middleware('module:landing')->group(function () {
    Route::get('/lp/{slug}', [LandingPageController::class, 'show'])->name('lp.show');
    Route::post('/lp/{slug}/rejestracja', [LandingPageController::class, 'register'])->name('lp.register')->middleware('throttle:10,1');
    Route::get('/lp/{slug}/kalendarz.ics', [LandingPageController::class, 'calendar'])->name('lp.calendar');
});

Route::get('/szukaj', [SearchController::class, 'index'])->name('search');

// /newsletter — strona systemowa zapisu: modules/Newsletter/routes/web.php

// Zbiórki (moduł Fundraising i darowizny): lista, strona zbiórki, wpłata P24, podziękowania.
// Wyłączony moduł „Zbiórki” = 404 na tych adresach (potwierdzenie PDF i płatności P24 działają dalej).
Route::get('/kampanie', [CampaignController::class, 'index'])->name('kampanie.index')->middleware('module:campaigns');
Route::get('/kampanie/{slug}', [CampaignController::class, 'show'])->name('kampanie.show')->middleware('module:campaigns');
Route::post('/kampanie/{slug}/wplata', [CampaignController::class, 'donate'])->name('kampanie.donate')->middleware(['module:campaigns', 'edition:donations', 'throttle:10,1']);
Route::get('/kampanie/{slug}/wplata/{donation}', [CampaignController::class, 'thanks'])->name('kampanie.thanks')->middleware('module:campaigns');
Route::post('/kampanie/{slug}/wplata/{donation}/ponow', [CampaignController::class, 'retry'])->name('kampanie.retry')->middleware(['module:campaigns', 'edition:donations', 'throttle:10,1']);
// Potwierdzenie darowizny w PDF (każda zaksięgowana wpłata; adres z losowym UUID wpłaty).
Route::get('/darowizna/{donation}/potwierdzenie', [DonationController::class, 'receipt'])->name('donation.receipt')->middleware('throttle:30,1');

// Subskrypcje tematyczne

Route::get('/wsparcie', [SupportController::class, 'index'])->name('support.show')->middleware('module:support');

// Darowizna jednorazowa online (Przelewy24 → rejestr darowizn SZO).
Route::middleware(['module:support', 'edition:donations'])->prefix('wsparcie/darowizna')->name('donation.')->group(function () {
    Route::get('/', [DonationController::class, 'show'])->name('show');
    Route::post('/', [DonationController::class, 'store'])->name('store')->middleware('throttle:10,1');
    Route::get('/druk-przelewu', [DonationController::class, 'slip'])->name('slip')->middleware('throttle:20,1');
    Route::get('/{donation}/dziekujemy', [DonationController::class, 'thanks'])->name('thanks');
    Route::post('/{donation}/ponow', [DonationController::class, 'retry'])->name('retry')->middleware('throttle:10,1');
});

// Podcasty
// Wyłączony moduł „Podcasty” (Ustawienia → Moduły) = 404 na tych adresach.
Route::get('/podcasty', [PodcastController::class, 'index'])->name('podcasts.index')->middleware('module:podcasts');
Route::get('/podcasty/{podcast:slug}', [PodcastController::class, 'show'])->name('podcasts.show')->middleware('module:podcasts');
Route::get('/podcasty/{podcast}/audio', [PodcastController::class, 'stream'])->name('podcasts.stream')->middleware('module:podcasts'); // premium: canAccess() w kontrolerze

// PayU — webhook bez CSRF (przyjmuje JSON od serwera PayU)
Route::post('/payu/webhook', [PayuWebhookController::class, 'handle'])->name('payu.webhook')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Przelewy24 — webhook bez CSRF (przyjmuje JSON od serwera P24, urlStatus)
Route::post('/przelewy24/webhook', [Przelewy24WebhookController::class, 'handle'])->name('przelewy24.webhook')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// BIP: strona główna, rejestr zmian i szczegół dokumentu — kontrolowane przez moduł.
Route::middleware('module:bip')->group(function () {
    Route::get('/bip', [BipController::class, 'index'])->name('bip');
    Route::get('/bip/rejestr-zmian', [BipController::class, 'changeLog'])->name('bip.changelog');
    Route::get('/bip/instrukcja', [BipController::class, 'instructions'])->name('bip.instructions');
    Route::get('/bip/{bipSlug}', [BipController::class, 'show'])->name('bip.document');
});
Route::get('/instagram', [ShortcutController::class, 'instagram'])->name('shortcut.instagram');
Route::get('/fb', [ShortcutController::class, 'facebook'])->name('shortcut.fb');
Route::get('/facebook', [ShortcutController::class, 'facebook'])->name('shortcut.facebook');
Route::get('/li', [ShortcutController::class, 'linkedin'])->name('shortcut.li');
Route::get('/linkedin', [ShortcutController::class, 'linkedin'])->name('shortcut.linkedin');

// Deklaracja dostępności (ustawa o dostępności cyfrowej) + formularz zgłaszania barier.
Route::get('/deklaracja-dostepnosci', [AccessibilityController::class, 'show'])->name('accessibility.show');
// Informacja o plikach cookies: lista tego, co strona zapisuje (App\Support\CookieInventory), i zmiana decyzji.
Route::get('/informacja-o-cookies', [\App\Http\Controllers\CookieInfoController::class, 'show'])->name('cookies.info');
Route::get('/wylaczenia', [\App\Http\Controllers\ExclusionsController::class, 'index'])->name('exclusions.index');
Route::post('/deklaracja-dostepnosci/zglos', [AccessibilityReportController::class, 'store'])->name('accessibility.report')->middleware('throttle:5,1');

// Śledzenie bannerów (wyświetlenia + kliknięcia).
Route::post('/b/imp/{banner}', [BannerTrackingController::class, 'impression'])
    ->name('banner.impression')
    ->middleware('throttle:120,1');
Route::get('/b/click/{banner}', [BannerTrackingController::class, 'click'])
    ->name('banner.click');

// Książka telefoniczna zawsze pod jednym adresem (strona albo lista z modułu); dawny adres przekierowuje (301).
Route::get('/nasze-numery-telefonow', [\App\Http\Controllers\PhoneBookController::class, 'show'])->name('phonebook.show');
Route::get('/ksiazka-telefoniczna', [\App\Http\Controllers\PhoneBookController::class, 'legacy'])->name('phonebook.legacy');
Route::get('/kontakt', [ContactController::class, 'index'])->name('contact.show');
Route::post('/kontakt', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:5,1');
Route::post('/kontakt/przyjde', [MeetingSignupController::class, 'store'])->name('meeting.signup')->middleware('throttle:5,1');

// Samodzielny moduł rezerwacji spotkań (bez panelu CMS, dostępny publicznie).
Route::get('/rezerwuj-spotkanie-modul', [MeetingSignupController::class, 'publicShow'])->name('booking.show');
Route::post('/rezerwuj-spotkanie-modul', [MeetingSignupController::class, 'publicStore'])->name('booking.store')->middleware('throttle:5,1');

// Pułapka na boty: gdy prawdziwy panel działa pod innym adresem (ADMIN_PREFIX), pod /admin jest tylko pusta strona.
// Wejścia są logowane (IP), a limit zapytań spowalnia skanery.
if (config('app.admin_prefix', 'admin') !== 'admin') {
    Route::any('/admin/{any?}', function (\Illuminate\Http\Request $request) {
        \Illuminate\Support\Facades\Log::warning('Wejście na adres-pułapkę /admin', ['ip' => $request->ip(), 'path' => $request->path(), 'ua' => $request->userAgent()]);

        return response()->view('honeypot-admin', [], 410);
    })->where('any', '.*')->middleware('throttle:20,1')->name('honeypot.admin');
}

Route::redirect('/dashboard', '/'.config('app.admin_prefix', 'admin'))->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/powiadomienia', [ProfileController::class, 'updateNotifications'])->name('profile.notifications');
    Route::patch('/profile/edytor', [ProfileController::class, 'updateEditor'])->name('profile.editor');
    Route::patch('/profile/wyglad', [ProfileController::class, 'updateScheme'])->name('profile.scheme');
    Route::patch('/profile/menu', [ProfileController::class, 'updateNavStyle'])->name('profile.nav-style');
    Route::post('/profile/edytor/pozniej', [ProfileController::class, 'dismissEditorPrompt'])->name('profile.editor.dismiss');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', '2fa', 'admin-site'])->prefix(config('app.admin_prefix', 'admin'))->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    // Osobny pulpit bloga „Wiem FEER” (dostęp do modułu weryfikowany w kontrolerze).
    Route::get('wiem/pulpit', [\App\Http\Controllers\Admin\BlogDashboardController::class, 'index'])->name('wiem.dashboard');

    // Powrót z cudzego konta na własne (dostępny dla konta, na które przełączono — bez wymogu roli administratora).
    Route::post('przelacz/wroc', [\App\Http\Controllers\Admin\ImpersonationController::class, 'stop'])->name('przelacz.wroc');

    // Historia zmian treści (dostęp weryfikowany per moduł w kontrolerze).
    Route::get('historia/{type}/{id}', [AdminRevisionController::class, 'index'])->name('historia.index');
    Route::get('historia/{type}/{id}/json', [AdminRevisionController::class, 'json'])->name('historia.json');
    Route::post('historia/{type}/{id}/przywroc/{revision}', [AdminRevisionController::class, 'restore'])->name('historia.restore');

    // Edytor blokowy — strony, aktualności i działania (dostęp do modułu weryfikowany w kontrolerze).
    Route::get('edytor-blokowy/linki', [\App\Http\Controllers\Admin\BlockEditorController::class, 'links'])->name('edytor-blokowy.links');
    Route::post('edytor-blokowy/podglad-shortcode', [\App\Http\Controllers\Admin\BlockEditorController::class, 'shortcodePreview'])->name('edytor-blokowy.shortcode');
    Route::post('edytor-blokowy/opublikuj-siatke/{page}', [\App\Http\Controllers\Admin\BlockEditorController::class, 'publishTilesGrid'])->whereNumber('page')->name('edytor-blokowy.publish');
    Route::post('edytor-blokowy/blok-wspolny', [\App\Http\Controllers\Admin\BlockEditorController::class, 'storeShared'])->name('edytor-blokowy.blok-wspolny');
    Route::get('edytor-blokowy/{type}/{id}', [\App\Http\Controllers\Admin\BlockEditorController::class, 'edit'])->whereIn('type', ['page', 'news', 'project', 'listing', 'shared'])->whereNumber('id')->name('edytor-blokowy.edit');
    Route::put('edytor-blokowy/{type}/{id}', [\App\Http\Controllers\Admin\BlockEditorController::class, 'update'])->whereIn('type', ['page', 'news', 'project', 'listing', 'shared'])->whereNumber('id')->name('edytor-blokowy.update');
    Route::get('edytor-blokowy/miejsce/{key}', [\App\Http\Controllers\Admin\BlockEditorController::class, 'editListing'])->where('key', '[a-z_]+')->name('edytor-blokowy.listing');

    // Globalna wyszukiwarka panelu (paleta poleceń).
    Route::get('szukaj', AdminSearchController::class)->name('search');
    // Asystent AI przy pisaniu tekstów (Claude API) — klucz zostaje na serwerze.
    Route::post('asystent-ai', \App\Http\Controllers\Admin\AiAssistantController::class)->name('asystent-ai')->middleware('throttle:20,1');
    // Lista nazw Bootstrap Icons dla selektora ikon w formularzach (resources/data).
    Route::get('ikony-material.json', fn () => response()->file(resource_path('data/material-symbols.json'), [
        'Content-Type' => 'application/json',
        'Cache-Control' => 'private, max-age=86400',
    ]))->name('ikony-material');
    Route::get('ikony.json', fn () => response()->file(resource_path('data/bootstrap-icons.json'), [
        'Content-Type' => 'application/json',
        'Cache-Control' => 'public, max-age=86400',
    ]))->name('ikony');

    // Centrum powiadomień — oznaczanie jako przejrzane.
    Route::post('powiadomienia/widziano', [AdminNotificationController::class, 'seen'])->name('powiadomienia.seen');

    // Zadania (lista + CRUD + szybkie oznaczenie jako done).
    Route::middleware('edition:tasks')->group(function () {
        Route::resource('zadania', AdminTaskController::class)->parameters(['zadania' => 'zadanie'])->except('show');
        Route::post('zadania/{zadanie}/done', [AdminTaskController::class, 'done'])->name('zadania.done');
    });

    // Blokada równoczesnej edycji (heartbeat, dostęp per moduł w kontrolerze).
    Route::post('blokada-edycji', AdminEditLockController::class)->name('edit-lock');

    // Szablony treści — API JSON (dla JS w formularzach) + zarządzanie.
    Route::get('szablony', [AdminContentTemplateController::class, 'index'])->name('szablony.index');
    Route::get('szablony/zarzadzaj', [AdminContentTemplateController::class, 'manage'])->name('szablony.manage');
    Route::get('szablony/{template}/dane', [AdminContentTemplateController::class, 'load'])->name('szablony.load');
    Route::post('szablony', [AdminContentTemplateController::class, 'store'])->name('szablony.store')->middleware('edition:content_templates');
    Route::delete('szablony/{template}', [AdminContentTemplateController::class, 'destroy'])->name('szablony.destroy');
    Route::put('szablony/{template}', [AdminContentTemplateController::class, 'update'])->name('szablony.update');

    // Kalendarz redakcyjny.
    Route::get('kalendarz', [AdminCalendarController::class, 'index'])->name('kalendarz.index');

    // Kosz — miękkie usuwanie treści (dostęp per moduł w kontrolerze).
    Route::get('kosz', [AdminTrashController::class, 'index'])->name('kosz.index');
    Route::post('kosz/{type}/{id}/przywroc', [AdminTrashController::class, 'restore'])->name('kosz.restore');
    Route::delete('kosz', [AdminTrashController::class, 'empty'])->name('kosz.empty');
    Route::delete('kosz/{type}/{id}', [AdminTrashController::class, 'forceDelete'])->name('kosz.force');

    Route::middleware(['module:pages', 'module-access:pages'])->group(function () {
        // Moduł „Osoby” (Ustawienia → Moduły): wyłączony = „Moduł dezaktywowany” na ekranach listy osób.
        Route::middleware('module:persons')->group(function () {
            Route::get('osoby', [AdminPageController::class, 'persons'])->name('osoby.index');
            Route::get('osoby/create', [AdminPageController::class, 'createPerson'])->name('osoby.create');
            Route::get('osoby/{page}/scal', [AdminPageController::class, 'showMergePerson'])->name('osoby.scal');
            Route::post('osoby/{page}/scal', [AdminPageController::class, 'performMergePerson'])->name('osoby.scal.wykonaj');
            Route::delete('osoby/{page}', [AdminPageController::class, 'destroy'])->name('osoby.destroy');
        });
        Route::get('podstrony/eksport', [AdminPageController::class, 'export'])->name('podstrony.eksport');
        Route::get('mapa-zaleznosci-stron', [\App\Http\Controllers\Admin\PageGraphController::class, 'index'])->name('podstrony.mapa');
        Route::get('raporty/brakujace-alt', [AdminPageController::class, 'missingAltReport'])->name('raporty.brakujace-alt');
        Route::resource('podstrony', AdminPageController::class)->parameters(['podstrony' => 'page']);
        Route::put('edycja-na-zywo', [\App\Http\Controllers\Admin\InlineEditController::class, 'update'])->name('inline-edit.update');
        // Edytor blokowy (styl Gutenberga) — pełnoekranowy, na stylach frontu.
        Route::get('podstrony/{page}/edytor-blokowy', [\App\Http\Controllers\Admin\BlockEditorController::class, 'editPage'])->name('podstrony.bloki.edit');
        Route::put('podstrony/{page}/edytor-blokowy', [\App\Http\Controllers\Admin\BlockEditorController::class, 'updatePage'])->name('podstrony.bloki.update');
        // „Treść strony” w karcie Strony Nawigator: blok wyżej/niżej, ukryj/pokaż, szybka edycja tekstu.
        Route::post('podstrony/{page}/blok/{index}/przesun', [\App\Http\Controllers\Admin\PageBlocksController::class, 'move'])->whereNumber('index')->name('podstrony.blok.przesun');
        Route::post('podstrony/{page}/blok/{index}/widocznosc', [\App\Http\Controllers\Admin\PageBlocksController::class, 'toggle'])->whereNumber('index')->name('podstrony.blok.widocznosc');
        Route::put('podstrony/{page}/blok/{index}', [\App\Http\Controllers\Admin\PageBlocksController::class, 'update'])->whereNumber('index')->name('podstrony.blok.zapisz');
        Route::post('podstrony/{page}/blok/{index}/udostepnij', [\App\Http\Controllers\Admin\PageBlocksController::class, 'share'])->whereNumber('index')->name('podstrony.blok.udostepnij');
        Route::post('podstrony/{page}/blok/{index}/odlacz', [\App\Http\Controllers\Admin\PageBlocksController::class, 'detach'])->whereNumber('index')->name('podstrony.blok.odlacz');
        Route::post('podstrony/{page}/blok-wspolny', [\App\Http\Controllers\Admin\PageBlocksController::class, 'insertShared'])->name('podstrony.blok-wspolny.wstaw');
        // Wersja robocza opublikowanej strony (Workspaces): publikacja, zgłoszenie do akceptacji, odrzucenie.
        Route::post('podstrony/{page}/robocza/opublikuj', [\App\Http\Controllers\Admin\PageDraftController::class, 'publish'])->name('podstrony.robocza.opublikuj');
        Route::post('podstrony/{page}/robocza/zglos', [\App\Http\Controllers\Admin\PageDraftController::class, 'submit'])->name('podstrony.robocza.zglos');
        Route::delete('podstrony/{page}/robocza', [\App\Http\Controllers\Admin\PageDraftController::class, 'discard'])->name('podstrony.robocza.odrzuc');
        Route::put('podstrony/{page}/blok-wspolny/{block}', [\App\Http\Controllers\Admin\PageBlocksController::class, 'updateShared'])->whereNumber('block')->name('podstrony.blok-wspolny.zapisz');
        Route::post('podstrony/{page}/ustawienia-na-podstrony', [AdminPageController::class, 'copySettingsToChildren'])->name('podstrony.ustawienia-na-podstrony');
        Route::post('podstrony/{page}/styl-menu-na-podstrony', [AdminPageController::class, 'copyNavStyleToChildren'])->name('podstrony.styl-na-podstrony');
        Route::post('podstrony/{page}/pliki', [AdminAttachmentController::class, 'storeForPage'])->name('podstrony.pliki.store');
        Route::get('podstrony/{page}/dostep/eksport', [AdminBrandAccessUserController::class, 'export'])->name('podstrony.dostep.eksport');
        Route::get('podstrony/{page}/dostep', [AdminBrandAccessUserController::class, 'index'])->name('podstrony.dostep.index');
        Route::post('podstrony/{page}/dostep', [AdminBrandAccessUserController::class, 'store'])->name('podstrony.dostep.store');
        Route::post('podstrony/{page}/dostep/{user}/reset-haslo', [AdminBrandAccessUserController::class, 'resetPassword'])->name('podstrony.dostep.reset');
        Route::patch('podstrony/{page}/dostep/{user}/aktywuj', [AdminBrandAccessUserController::class, 'toggleActive'])->name('podstrony.dostep.aktywuj');
        Route::delete('podstrony/{page}/dostep/{user}', [AdminBrandAccessUserController::class, 'destroy'])->name('podstrony.dostep.destroy');
        Route::post('podstrony/{page}/zdjecia', [AdminPageImageController::class, 'store'])->name('podstrony.zdjecia.store');
        Route::put('podstrony/zdjecia/{image}', [AdminPageImageController::class, 'update'])->name('podstrony.zdjecia.update');
        Route::delete('podstrony/zdjecia/{image}', [AdminPageImageController::class, 'destroy'])->name('podstrony.zdjecia.destroy');
        Route::post('podstrony/zbiorczo', [AdminPageController::class, 'bulk'])->name('podstrony.bulk');
        Route::post('podstrony/{page}/klonuj', [AdminPageController::class, 'clone'])->name('podstrony.clone');
        Route::post('podstrony/{page}/duplikuj-z-podstronami', [AdminPageController::class, 'duplicateBranch'])->name('podstrony.duplikuj-galaz');
        Route::post('podstrony/{page}/zapisz-jako-szablon', [AdminContentTemplateController::class, 'storeFromPage'])->name('podstrony.zapisz-szablon')->middleware('edition:content_templates');
        Route::post('podstrony/{page}/wklej-kopie', [AdminPageController::class, 'pasteCopy'])->name('podstrony.wklej-kopie');
        Route::post('podstrony/{page}/sprawdz-linki', [AdminPageController::class, 'checkLinks'])->name('podstrony.sprawdz-linki');
        Route::post('podstrony/{page}/kopiuj-do-witryny', [AdminPageController::class, 'copyToSite'])->name('podstrony.copy-to-site');
        Route::patch('podstrony/{page}/kolejnosc', [AdminPageController::class, 'updateOrder'])->name('podstrony.kolejnosc');
        Route::patch('podstrony/{page}/przenies', [AdminPageController::class, 'move'])->name('podstrony.przenies');
        Route::post('podstrony/{page}/do-projektu', [AdminPageController::class, 'moveToProject'])->name('podstrony.do-projektu');
        Route::post('podstrony/uloz', [AdminPageController::class, 'reorder'])->name('podstrony.uloz');
        Route::patch('podstrony/{page}/widocznosc', [AdminPageController::class, 'toggleVisibility'])->name('podstrony.widocznosc');
        Route::patch('podstrony/{page}/wylacz', [AdminPageController::class, 'toggleDisabled'])->name('podstrony.wylacz');
        Route::patch('podstrony/{page}/wyroznienie', [AdminPageController::class, 'toggleFeatured'])->name('podstrony.wyroznienie');

    });

    // Oś czasu (historia) strony „O organizacji" jako osobna pozycja w menu — moduł niezależny od "Podstrony".
    Route::middleware(['module:pages', 'module:timeline', 'module-access:pages'])->group(function () {
        Route::get('os-czasu', [AdminTimelineController::class, 'edit'])->name('os-czasu.edit');
        Route::put('os-czasu/{page}', [AdminTimelineController::class, 'update'])->name('os-czasu.update');
    });

    // Zgłoszenia z formularzy współpracy — moduł niezależny od "Podstrony".
    Route::middleware(['module:pages', 'module:cooperation', 'module-access:pages'])->group(function () {
        Route::get('wspolpraca-zgloszenia', [AdminCooperationRequestController::class, 'index'])->name('wspolpraca-zgloszenia.index');
        Route::get('wspolpraca-zgloszenia/{cooperationRequest}', [AdminCooperationRequestController::class, 'show'])->name('wspolpraca-zgloszenia.show');
        Route::delete('wspolpraca-zgloszenia/{cooperationRequest}', [AdminCooperationRequestController::class, 'destroy'])->name('wspolpraca-zgloszenia.destroy');
    });

    // Mapa pomocy — punkty wsparcia na interaktywnej mapie (szablon federation).
    Route::middleware(['module:help_map', 'module-access:help_map'])->group(function () {
        Route::resource('mapa-pomocy', AdminHelpPointController::class)->parameters(['mapa-pomocy' => 'helpPoint'])->except('show');
    });

    // Organizacje członkowskie — katalog i wizytówki (tylko szablon federation, patrz OrganizationController).
    Route::resource('organizacje', AdminOrganizationController::class)->parameters(['organizacje' => 'organization'])->except('show');
    Route::delete('organizacje/{organization}/zdjecia/{media}', [AdminOrganizationController::class, 'destroyPhoto'])->name('organizacje.photos.destroy');

    Route::middleware(['module:hero', 'module-access:hero'])->group(function () {
        Route::resource('hero', HeroSlideController::class)->parameters(['hero' => 'heroSlide'])->except('show');
        Route::patch('hero-misja-slajd', [HeroSlideController::class, 'updateMissionSlide'])->name('hero.mission-slide');
        // Slidery: zestawy slajdów dla strony głównej, bloga i wybranych stron.
        Route::post('slidery', [\App\Http\Controllers\Admin\SliderController::class, 'store'])->name('slidery.store');
        Route::get('slidery/{slider}', [\App\Http\Controllers\Admin\SliderController::class, 'show'])->name('slidery.show');
        Route::put('slidery/{slider}', [\App\Http\Controllers\Admin\SliderController::class, 'update'])->name('slidery.update');
        Route::delete('slidery/{slider}', [\App\Http\Controllers\Admin\SliderController::class, 'destroy'])->name('slidery.destroy');
        Route::post('slidery/{slider}/kopiuj', [\App\Http\Controllers\Admin\SliderController::class, 'copy'])->name('slidery.kopiuj');
        Route::post('slidery/{slider}/slajdy/{heroSlide}/przesun', [\App\Http\Controllers\Admin\SliderController::class, 'move'])->name('slidery.move');
    });

    Route::middleware(['module:gallery', 'module-access:gallery'])->group(function () {
        Route::resource('galeria', GalleryImageController::class)->parameters(['galeria' => 'galleryImage'])->except('show');
    });

    Route::middleware(['module:projects', 'module-access:projects'])->group(function () {
        Route::resource('kategorie', AdminCategoryController::class)->parameters(['kategorie' => 'category'])->except('show');
        Route::middleware('module:portals')->group(function () {
            Route::get('portale', [\App\Http\Controllers\Admin\PortalController::class, 'index'])->name('portale.index');
            Route::get('portale/{category}/edytuj', [\App\Http\Controllers\Admin\PortalController::class, 'edit'])->name('portale.edit');
            Route::put('portale/{category}', [\App\Http\Controllers\Admin\PortalController::class, 'update'])->name('portale.update');
        });
        Route::resource('projekty', AdminProjectController::class)->parameters(['projekty' => 'project'])->except('show');
        Route::post('projekty/zbiorczo', [AdminProjectController::class, 'bulk'])->name('projekty.bulk');
        Route::post('projekty/{project}/kopiuj', [AdminProjectController::class, 'duplicate'])->name('projekty.kopiuj');
        Route::patch('projekty/{project}/widocznosc', [AdminProjectController::class, 'toggleVisibility'])->name('projekty.widocznosc');
        Route::patch('projekty/{project}/przenies', [AdminProjectController::class, 'move'])->name('projekty.przenies');
    });

    Route::middleware(['module:news', 'module-access:news'])->group(function () {
        Route::get('newsy/eksport', [AdminNewsController::class, 'export'])->name('newsy.eksport');
        Route::get('newsy/sprawdz-duplikat', [AdminNewsController::class, 'checkDuplicate'])->name('newsy.sprawdz-duplikat');
        Route::resource('newsy', AdminNewsController::class)->parameters(['newsy' => 'news'])->except('show');
        Route::patch('newsy/{news}/szybka-edycja', [AdminNewsController::class, 'quickUpdate'])->name('newsy.szybka-edycja');
        Route::post('newsy/{news}/pliki', [AdminAttachmentController::class, 'storeForNews'])->name('newsy.pliki.store');
        Route::post('newsy/{news}/klonuj', [AdminNewsController::class, 'clone'])->name('newsy.klonuj');
        Route::post('newsy/{news}/kopiuj-do-witryny', [AdminNewsController::class, 'copyToSite'])->name('newsy.copy-to-site');
        Route::post('newsy/zbiorczo', [AdminNewsController::class, 'bulk'])->name('newsy.bulk');
        Route::post('kategorie-newsow/{newsCategory}/przesun', [AdminNewsCategoryController::class, 'move'])->name('kategorie-newsow.move');
        Route::resource('kategorie-newsow', AdminNewsCategoryController::class)->parameters(['kategorie-newsow' => 'newsCategory'])->except('show');
        Route::get('tagi', [AdminTagController::class, 'index'])->name('tagi.index');
        Route::put('tagi/{tag}', [AdminTagController::class, 'update'])->name('tagi.update');
        Route::delete('tagi/{tag}', [AdminTagController::class, 'destroy'])->name('tagi.destroy');
    });

    Route::middleware('module:podcasts')->group(function () {
        Route::resource('podcasty', AdminPodcastController::class)
            ->parameters(['podcasty' => 'podcast'])
            ->except('show');
        Route::patch('podcasty/{id}/przywroc', [AdminPodcastController::class, 'restore'])->name('podcasty.restore');
    });

    Route::middleware(['module:polls', 'module-access:polls'])->group(function () {
        Route::resource('ankiety', AdminPollController::class)->parameters(['ankiety' => 'poll'])->except('show');
        Route::post('ankiety/{poll}/reset-glosow', [AdminPollController::class, 'resetVotes'])->name('ankiety.reset-votes');
    });

    Route::middleware(['module:phone_book', 'module-access:phone_book'])->group(function () {
        Route::put('ksiazka-telefoniczna/ustawienia', [\App\Http\Controllers\Admin\PhoneBookController::class, 'settings'])->name('ksiazka-telefoniczna.ustawienia');
        Route::resource('ksiazka-telefoniczna', \App\Http\Controllers\Admin\PhoneBookController::class)->parameters(['ksiazka-telefoniczna' => 'entry'])->except('show');
    });

    Route::middleware(['module:feer_bands', 'module-access:feer_bands'])->group(function () {
        Route::resource('feer-paski', \App\Http\Controllers\Admin\FeerBandController::class)->parameters(['feer-paski' => 'band'])->except('show');
    });

    Route::middleware(['module:quick_actions', 'module-access:quick_actions'])->group(function () {
        Route::post('szybkie-akcje/uklad', [AdminQuickActionController::class, 'layout'])->name('szybkie-akcje.uklad');
        Route::resource('szybkie-akcje', AdminQuickActionController::class)->parameters(['szybkie-akcje' => 'quickAction'])->except('show');
    });

    Route::middleware(['module:partners', 'module-access:partners'])->group(function () {
        Route::post('partnerzy/{partner}/kopiuj-do-witryny', [AdminPartnerController::class, 'copyToSite'])->name('partnerzy.copy-to-site');
        Route::resource('partnerzy', AdminPartnerController::class)->parameters(['partnerzy' => 'partner'])->except('show');
    });

    // Moduł „Warsztaty – Kreatywni” (Ustawienia → Moduły, klucz workshops): terminy do strony typu „Kalendarz warsztatów”.
    // Wyłączony = „Moduł dezaktywowany”; uprawnienie jak inne moduły (grupy, koordynator).
    Route::middleware(['module:workshops', 'module-access:workshops'])->group(function () {
        Route::resource('kreatywni-warsztaty', \App\Http\Controllers\Admin\KreatywniWorkshopController::class)->parameters(['kreatywni-warsztaty' => 'workshop'])->except('show');
    });

    // Szablon „kreatywni”: mikro moduł „Osoby – Kreatywni” (sekcja „Kto prowadzi warsztaty”), z uprawnieniem do Stron.
    Route::middleware('module-access:pages')->group(function () {
        Route::post('kreatywni-osoby/import', [\App\Http\Controllers\Admin\KreatywniPersonController::class, 'import'])->name('kreatywni-osoby.import');
        Route::post('kreatywni-osoby/{person}/przesun', [\App\Http\Controllers\Admin\KreatywniPersonController::class, 'move'])->name('kreatywni-osoby.przesun');
        Route::resource('kreatywni-osoby', \App\Http\Controllers\Admin\KreatywniPersonController::class)->parameters(['kreatywni-osoby' => 'person'])->except('show');
        // Mikro moduł „Mikrooferta – Kreatywni” (blok sprzedażowy oferty na stronie głównej i stronie „Oferta”).
        Route::post('kreatywni-oferty/import', [\App\Http\Controllers\Admin\KreatywniOfferController::class, 'import'])->name('kreatywni-oferty.import');
        Route::post('kreatywni-oferty/{offer}/przesun', [\App\Http\Controllers\Admin\KreatywniOfferController::class, 'move'])->name('kreatywni-oferty.przesun');
        Route::resource('kreatywni-oferty', \App\Http\Controllers\Admin\KreatywniOfferController::class)->parameters(['kreatywni-oferty' => 'offer'])->except('show');
        // Warsztaty (karty) oferty: grafika, opis, cena, podstrona /warsztat/{slug}, kolejność i widoczność.
        Route::post('kreatywni-oferty/{offer}/warsztaty/{item}/przesun', [\App\Http\Controllers\Admin\KreatywniOfferItemController::class, 'move'])->name('kreatywni-oferty.warsztaty.przesun');
        Route::resource('kreatywni-oferty.warsztaty', \App\Http\Controllers\Admin\KreatywniOfferItemController::class)->parameters(['kreatywni-oferty' => 'offer', 'warsztaty' => 'item'])->except(['index', 'show']);
        // Mikro moduł „Dokumenty – Kreatywni” (sekcja „Dokumenty” na stronie „O nas”).
        Route::post('kreatywni-dokumenty/import', [\App\Http\Controllers\Admin\KreatywniDocumentController::class, 'import'])->name('kreatywni-dokumenty.import');
        Route::post('kreatywni-dokumenty/{document}/przesun', [\App\Http\Controllers\Admin\KreatywniDocumentController::class, 'move'])->name('kreatywni-dokumenty.przesun');
        Route::resource('kreatywni-dokumenty', \App\Http\Controllers\Admin\KreatywniDocumentController::class)->parameters(['kreatywni-dokumenty' => 'document'])->except('show');
    });

    Route::middleware(['module:materials', 'module-access:materials'])->group(function () {
        Route::resource('materialy-edukacyjne', AdminEducationalMaterialController::class)->parameters(['materialy-edukacyjne' => 'material'])->except('show');
        Route::post('materialy-edukacyjne/zbiorczo', [AdminEducationalMaterialController::class, 'bulk'])->name('materialy-edukacyjne.bulk');
        Route::get('zapisy-materialy', [AdminMaterialSubscriberController::class, 'index'])->name('zapisy-materialy.index');
        Route::get('zapisy-materialy/eksport', [AdminMaterialSubscriberController::class, 'export'])->name('zapisy-materialy.export');
        Route::delete('zapisy-materialy/{subscriber}', [AdminMaterialSubscriberController::class, 'destroy'])->name('zapisy-materialy.destroy');
    });

    // Zamówienia sklepu — dane finansowe/PII, dostęp tylko dla administratorów.
    Route::middleware(['module:sklep', 'admin'])->prefix('sklep')->name('sklep.')->group(function () {
        Route::get('/', [AdminSklepOrderController::class, 'index'])->name('orders.index');
        Route::resource('kody-rabatowe', AdminSklepDiscountCodeController::class)->parameters(['kody-rabatowe' => 'discountCode'])->except('show');
        Route::get('{order}', [AdminSklepOrderController::class, 'show'])->name('orders.show');
        Route::post('{order}/wyslij-ponownie', [AdminSklepOrderController::class, 'resend'])->name('orders.resend');
    });

    Route::middleware(['module:volunteering', 'module-access:volunteering'])->group(function () {
        Route::resource('wolontariat', AdminVolunteerAdController::class)->parameters(['wolontariat' => 'wolontariat'])->except('show');
        Route::put('wolontariat/{wolontariat}/archiwizuj', [AdminVolunteerAdController::class, 'archive'])->name('wolontariat.archive');
        Route::put('wolontariat/{wolontariat}/przywroc', [AdminVolunteerAdController::class, 'restore'])->name('wolontariat.restore');
        Route::post('wolontariat/{wolontariat}/klonuj', [AdminVolunteerAdController::class, 'clone'])->name('wolontariat.klonuj');
        Route::post('wolontariat/zbiorczo', [AdminVolunteerAdController::class, 'bulk'])->name('wolontariat.bulk');
    });

    Route::middleware(['module:courses', 'module-access:courses'])->prefix('szkolenia-oferta')->name('kursy.')->group(function () {
        Route::get('/', [AdminCourseController::class, 'index'])->name('index');
        Route::get('nowe', [AdminCourseController::class, 'create'])->name('create');
        Route::post('/', [AdminCourseController::class, 'store'])->name('store');
        Route::get('{course}/edytuj', [AdminCourseController::class, 'edit'])->name('edit');
        Route::put('{course}', [AdminCourseController::class, 'update'])->name('update');
        Route::delete('{course}', [AdminCourseController::class, 'destroy'])->name('destroy');
        Route::post('{course}/terminy', [AdminCourseController::class, 'storeEdition'])->name('editions.store');
        Route::put('terminy/{edition}', [AdminCourseController::class, 'updateEdition'])->name('editions.update');
        Route::delete('terminy/{edition}', [AdminCourseController::class, 'destroyEdition'])->name('editions.destroy');
        Route::get('terminy/{edition}/uczestnicy', [AdminCourseRegistrationController::class, 'index'])->name('registrations.index');
        Route::post('terminy/{edition}/uczestnicy', [AdminCourseRegistrationController::class, 'store'])->name('registrations.store');
        Route::post('{course}/powiadomienia/wyslij', [AdminCourseNotificationController::class, 'send'])->name('notifications.send');
        Route::delete('powiadomienia/{notification}', [AdminCourseNotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::put('uczestnicy/{registration}/status', [AdminCourseRegistrationController::class, 'status'])->name('registrations.status');
        Route::delete('uczestnicy/{registration}', [AdminCourseRegistrationController::class, 'destroy'])->name('registrations.destroy');
    });

    Route::middleware(['module:jobs', 'module-access:jobs'])->group(function () {
        Route::resource('praca', AdminJobOfferController::class)->parameters(['praca' => 'praca'])->except('show');
        Route::put('praca/{praca}/archiwizuj', [AdminJobOfferController::class, 'archive'])->name('praca.archive');
        Route::put('praca/{praca}/przywroc', [AdminJobOfferController::class, 'restore'])->name('praca.restore');
        Route::post('praca/{praca}/klonuj', [AdminJobOfferController::class, 'clone'])->name('praca.klonuj');
        Route::post('praca/zbiorczo', [AdminJobOfferController::class, 'bulk'])->name('praca.bulk');
        Route::post('praca/{praca}/pliki', [AdminAttachmentController::class, 'storeForJobOffer'])->name('praca.pliki.store');
    });

    Route::middleware(['module:events', 'module-access:events'])->group(function () {
        Route::get('wydarzenia/statystyki', [AdminEventController::class, 'stats'])->name('wydarzenia.statystyki');
        Route::resource('wydarzenia', AdminEventController::class)->parameters(['wydarzenia' => 'event'])->except('show');
        Route::post('wydarzenia/{event}/na-aktualnosc', [AdminEventController::class, 'toNews'])->name('wydarzenia.na-aktualnosc');
        Route::post('wydarzenia/{event}/na-landing', [AdminEventController::class, 'toLanding'])->name('wydarzenia.na-landing');
        Route::put('wydarzenia/{event}/archiwizuj', [AdminEventController::class, 'archive'])->name('wydarzenia.archive');
        Route::put('wydarzenia/{event}/przywroc', [AdminEventController::class, 'restore'])->name('wydarzenia.restore');
        Route::post('wydarzenia/{event}/klonuj', [AdminEventController::class, 'clone'])->name('wydarzenia.klonuj');
        Route::post('wydarzenia/{event}/kopiuj-do-witryny', [AdminEventController::class, 'copyToSite'])->name('wydarzenia.copy-to-site');
        Route::post('wydarzenia/zbiorczo', [AdminEventController::class, 'bulk'])->name('wydarzenia.bulk');

        Route::resource('prowadzacy', AdminFacilitatorController::class)
            ->parameters(['prowadzacy' => 'prowadzacy'])
            ->except('show');
    });

    Route::middleware(['module:faq', 'module-access:faq'])->group(function () {
        Route::resource('faq', AdminFaqController::class)->parameters(['faq' => 'faq'])->except('show');
    });

    Route::middleware(['module:reports', 'module-access:reports'])->group(function () {
        Route::resource('sprawozdania', AdminAnnualReportController::class)->parameters(['sprawozdania' => 'annualReport'])->except('show');
    });

    Route::middleware(['module:bip', 'module-access:bip'])->group(function () {
        Route::resource('bip-dokumenty', AdminBipDocumentController::class)->parameters(['bip-dokumenty' => 'bipDocument'])->except('show');
        Route::patch('bip-dokumenty/{bipDocument}/widocznosc', [AdminBipDocumentController::class, 'toggleVisibility'])->name('bip-dokumenty.widocznosc');
    });

    // Kolejka moderacji — dostęp pilnuje kontroler (canApproveContent).
    Route::get('zatwierdzanie', [AdminApprovalController::class, 'index'])->name('zatwierdzanie.index');
    Route::post('zatwierdzanie/{type}/{id}/zatwierdz', [AdminApprovalController::class, 'approve'])->name('zatwierdzanie.approve');
    Route::post('zatwierdzanie/{type}/{id}/odrzuc', [AdminApprovalController::class, 'reject'])->name('zatwierdzanie.reject');

    Route::middleware(['module:landing', 'module-access:landing'])->group(function () {
        Route::resource('lp', AdminLandingPageController::class)->parameters(['lp' => 'landing'])->except('show');
        Route::get('lp/{landing}/zapisy', [AdminLandingPageController::class, 'registrations'])->name('lp.registrations');
        Route::get('lp/{landing}/zapisy/eksport', [AdminLandingPageController::class, 'exportRegistrations'])->name('lp.registrations.export');
    });

    Route::middleware(['module:forms', 'module-access:forms'])->group(function () {
        Route::resource('formularze', AdminFormularzeController::class)
            ->parameters(['formularze' => 'formularz'])
            ->except('show');
        Route::get('formularze/{formularz}/zgloszenia', [AdminFormularzeController::class, 'zgloszenia'])->name('formularze.zgloszenia');
        Route::get('formularze/{formularz}/zgloszenia/eksport', [AdminFormularzeController::class, 'eksportZgloszen'])->name('formularze.zgloszenia.eksport');
        Route::delete('formularze/{formularz}/zgloszenia/{submission}', [AdminFormularzeController::class, 'destroyZgloszenie'])->name('formularze.zgloszenia.destroy');
        Route::get('formularze/{formularz}/zgloszenia/{submission}/plik/{key}', [AdminFormularzeController::class, 'plik'])->name('formularze.zgloszenia.plik');
    });

    // Blog „Wiem FEER" — gdy moduł włączony, dostępny dla każdego użytkownika
    // panelu (jak multimedia); wyłączenie modułu chowa całą sekcję.
    // Przegląd treści: opublikowane treści bez zmian od wielu miesięcy.
    Route::get('przeglad-tresci', [\App\Http\Controllers\Admin\ContentReviewController::class, 'index'])->name('przeglad-tresci.index');
    Route::post('przeglad-tresci/sprawdzone', [\App\Http\Controllers\Admin\ContentReviewController::class, 'reviewed'])->name('przeglad-tresci.reviewed');
    // Dostępność treści: raport dla serwisu i sprawdzanie na żywo z edytora (strony, aktualności, działania).
    Route::get('dostepnosc-tresci', [ContentA11yController::class, 'index'])->name('content-a11y.index');
    Route::post('dostepnosc-tresci/sprawdz', [ContentA11yController::class, 'check'])->name('content-a11y.check')->middleware('throttle:60,1');
    Route::post('dostepnosc-tresci/popraw', [ContentA11yController::class, 'fix'])->name('content-a11y.fix')->middleware('throttle:20,1');
    Route::get('multimedia', [MediaLibraryController::class, 'index'])->name('multimedia.index');
    Route::get('multimedia/obrazy', [MediaLibraryController::class, 'imagesJson'])->name('multimedia.images');
    Route::get('multimedia/audyt-alt', [MediaLibraryController::class, 'altAudit'])->name('multimedia.alt-audit');
    Route::get('multimedia/dostepnosc-dokumentow', [MediaToolsController::class, 'documents'])->name('multimedia.documents');
    Route::get('multimedia/porzadki', [MediaToolsController::class, 'cleanup'])->name('multimedia.cleanup');
    Route::get('multimedia/{media}/szczegoly', [MediaToolsController::class, 'panel'])->name('multimedia.panel');
    Route::get('multimedia/{media}/zrodlo', [MediaToolsController::class, 'source'])->name('multimedia.source');
    Route::post('multimedia/{media}/edytuj-obraz', [MediaToolsController::class, 'editImage'])->name('multimedia.edit-image');
    Route::post('multimedia/{media}/podmien', [MediaToolsController::class, 'replace'])->name('multimedia.replace');
    Route::post('multimedia/{media}/sprawdz-dostepnosc', [MediaToolsController::class, 'recheck'])->name('multimedia.recheck');
    Route::get('multimedia/{media}/wersje/{version}', [MediaToolsController::class, 'versionDownload'])->name('multimedia.versions.download');
    Route::post('multimedia/{media}/wersje/{version}/przywroc', [MediaToolsController::class, 'versionRestore'])->name('multimedia.versions.restore');
    Route::get('multimedia/unsplash', [MediaLibraryController::class, 'unsplashSearch'])->name('multimedia.unsplash.search');
    Route::post('multimedia/unsplash', [MediaLibraryController::class, 'unsplashImport'])->name('multimedia.unsplash.import');
    Route::post('editor/importuj-docx', [DocxImportController::class, 'import'])->name('editor.docx.import')->middleware('edition:docx_import');
    Route::post('multimedia/onedrive', [MediaLibraryController::class, 'oneDriveImport'])->name('multimedia.onedrive.import');
    Route::post('multimedia/upload-ajax', [MediaLibraryController::class, 'uploadAjax'])->name('multimedia.upload-ajax');
    Route::get('bloki-tresci', [\App\Http\Controllers\Admin\ContentBlockController::class, 'index'])->name('bloki-tresci.index');
    Route::post('bloki-tresci', [\App\Http\Controllers\Admin\ContentBlockController::class, 'store'])->name('bloki-tresci.store');
    Route::get('bloki-tresci/{block}', [\App\Http\Controllers\Admin\ContentBlockController::class, 'show'])->name('bloki-tresci.show');
    Route::put('bloki-tresci/{block}', [\App\Http\Controllers\Admin\ContentBlockController::class, 'update'])->name('bloki-tresci.update');
    Route::get('zestawy-kafelkow', [\App\Http\Controllers\Admin\TileSetController::class, 'index'])->name('zestawy-kafelkow.index');
    Route::post('zestawy-kafelkow', [\App\Http\Controllers\Admin\TileSetController::class, 'store'])->name('zestawy-kafelkow.store');
    Route::get('zestawy-kafelkow/{tileSet}', [\App\Http\Controllers\Admin\TileSetController::class, 'show'])->name('zestawy-kafelkow.show');
    Route::put('zestawy-kafelkow/{tileSet}', [\App\Http\Controllers\Admin\TileSetController::class, 'update'])->name('zestawy-kafelkow.update');
    Route::get('multimedia/eksport', [MediaLibraryController::class, 'export'])->name('multimedia.export');
    Route::post('multimedia/import', [MediaLibraryController::class, 'import'])->name('multimedia.import');
    Route::post('multimedia', [MediaLibraryController::class, 'store'])->name('multimedia.store');
    Route::post('multimedia/zbiorczo', [MediaLibraryController::class, 'bulk'])->name('multimedia.bulk');
    Route::post('multimedia/eksport-zaznaczonych', [MediaLibraryController::class, 'exportSelected'])->name('multimedia.export-selected');
    Route::put('multimedia/{media}/alt', [MediaLibraryController::class, 'updateAlt'])->name('multimedia.alt');
    Route::put('multimedia/{media}/autor', [MediaLibraryController::class, 'updateAuthor'])->name('multimedia.author');
    Route::put('multimedia/{media}/nazwa', [MediaLibraryController::class, 'rename'])->name('multimedia.rename');
    Route::put('multimedia/{media}/tagi', [MediaLibraryController::class, 'updateTags'])->name('multimedia.tags');
    Route::delete('multimedia/kosz', [MediaLibraryController::class, 'emptyArchive'])->name('multimedia.empty-archive');
    Route::put('multimedia/{media}/folder', [MediaLibraryController::class, 'move'])->name('multimedia.move');
    Route::put('multimedia/{media}/archiwizuj', [MediaLibraryController::class, 'archive'])->name('multimedia.archive');
    Route::put('multimedia/{media}/przywroc', [MediaLibraryController::class, 'restore'])->name('multimedia.restore');
    Route::delete('multimedia/{media}', [MediaLibraryController::class, 'destroy'])->name('multimedia.destroy');

    Route::post('multimedia/foldery', [MediaLibraryController::class, 'storeFolder'])->name('multimedia.foldery.store');
    Route::put('multimedia/foldery/{folder}', [MediaLibraryController::class, 'updateFolder'])->name('multimedia.foldery.update');
    Route::delete('multimedia/foldery/{folder}', [MediaLibraryController::class, 'destroyFolder'])->name('multimedia.foldery.destroy');
    Route::put('multimedia/foldery/{folder}/uprawnienia', [MediaToolsController::class, 'folderPermissions'])->name('multimedia.foldery.permissions');

    Route::get('pliki/lista', [AdminAttachmentController::class, 'lista'])->name('pliki.lista');
    Route::delete('pliki/{attachment}', [AdminAttachmentController::class, 'destroy'])->name('pliki.destroy');

    Route::middleware('admin')->group(function () {
        // Układ strony głównej (drag-and-drop z frontendu).
        Route::post('homepage/section-order', [HomepageLayoutController::class, 'updateSectionOrder'])
            ->name('homepage.section-order');

        Route::get('kolory', [AdminColorController::class, 'edit'])->name('kolory.edit');
        Route::put('kolory', [AdminColorController::class, 'update'])->name('kolory.update');
        Route::post('kolory/brandbook-akcje', [AdminColorController::class, 'applyBrandbook'])->name('kolory.brandbook-akcje');
        Route::post('kolory/wyczysc-menu', [AdminColorController::class, 'clearNavColors'])->name('kolory.wyczysc-menu');

        Route::get('ustawienia', [SiteSettingController::class, 'edit'])->name('ustawienia.edit');
        Route::put('ustawienia', [SiteSettingController::class, 'update'])->name('ustawienia.update');
        // Ustawienia → Moduły: akcje masowe w tabelach modułów i typów treści (zapis od razu, bez „Zapisz”).
        Route::post('ustawienia/moduly/masowo', [\App\Http\Controllers\Admin\SiteModulesController::class, 'modules'])->name('ustawienia.moduly.masowo');
        Route::post('ustawienia/typy-tresci/masowo', [\App\Http\Controllers\Admin\SiteModulesController::class, 'options'])->name('ustawienia.typy-tresci.masowo');
        Route::post('ustawienia/test-poczty', [SiteSettingController::class, 'mailTest'])->name('ustawienia.mail-test');
        Route::post('ustawienia/cleantalk/sprawdz', [SiteSettingController::class, 'cleantalkCheck'])->name('ustawienia.cleantalk-check')->middleware('throttle:10,1');
        Route::post('ustawienia/szo/sprawdz', [SiteSettingController::class, 'szoCheck'])->name('ustawienia.szo-check')->middleware('throttle:10,1');
        Route::post('ustawienia/poczta/wykryj', [SiteSettingController::class, 'mailDetect'])->name('ustawienia.mail-detect')->middleware('throttle:20,1');
        Route::post('ustawienia/poczta/sprawdz-graph', [SiteSettingController::class, 'mailGraphCheck'])->name('ustawienia.mail-graph-check')->middleware('throttle:10,1');
        Route::post('ustawienia/token-awaryjny', [SiteSettingController::class, 'regenerateEmergencyToken'])->name('ustawienia.emergency-token');
        Route::post('ustawienia/strefa-nadpisz', [SiteSettingController::class, 'overwriteStrefa'])->name('strefa.overwrite');
        Route::post('ustawienia/prefix-panelu', [SiteSettingController::class, 'updateAdminPrefix'])->name('ustawienia.prefix');
        Route::get('ustawienia/dev', [SiteSettingController::class, 'dev'])->name('ustawienia.dev');
        Route::get('ustawienia/env', [SiteSettingController::class, 'envEdit'])->name('ustawienia.env');
        Route::post('ustawienia/env', [SiteSettingController::class, 'envUpdate'])->name('ustawienia.env.update');
        Route::post('push/wyslij', [SiteSettingController::class, 'sendPush'])->name('push.send');
    });

    // Sub-witryny sieci (federacja + Ośrodki) — tworzenie i przełącznik aktywnej
    // witryny w panelu (patrz ResolveAdminActiveSite). Bramka „can-manage-sites"
    // (nie zwykłe „admin") — patrz EnsureCanManageSites: dopuszcza rolę admin
    // oraz jawną furtkę awaryjną (konto serwis@local).
    Route::middleware('can-manage-sites')->group(function () {
        Route::resource('witryny', \App\Http\Controllers\Admin\SiteController::class)
            ->except(['show'])
            ->middleware('edition:multisite')
            ->parameters(['witryny' => 'site']);
        Route::get('wybor-witryny', [\App\Http\Controllers\Admin\SiteChooserController::class, 'index'])->name('wybor-witryny');
        Route::post('wybor-witryny/{site}', [\App\Http\Controllers\Admin\SiteChooserController::class, 'choose'])->name('wybor-witryny.choose');
        Route::get('witryny-ustawienia', [\App\Http\Controllers\Admin\SiteChooserController::class, 'settingsForm'])->name('witryny.ustawienia');
        Route::post('witryny-ustawienia', [\App\Http\Controllers\Admin\SiteChooserController::class, 'copySettings'])->name('witryny.ustawienia.copy');
        Route::post('witryny/{site}/przelacz', [\App\Http\Controllers\Admin\ActiveSiteController::class, 'switch'])
            ->name('witryny.przelacz');
        Route::get('witryny/{site}/nazwa-i-adres', [\App\Http\Controllers\Admin\SiteController::class, 'identity'])
            ->middleware('edition:multisite')->name('witryny.nazwa');
        Route::put('witryny/{site}/nazwa-i-adres', [\App\Http\Controllers\Admin\SiteController::class, 'updateIdentity'])
            ->middleware('edition:multisite')->name('witryny.nazwa.update');
        Route::delete('witryny/{site}/przekierowania/{redirect}', [\App\Http\Controllers\Admin\SiteController::class, 'destroyRedirect'])
            ->middleware('edition:multisite')->name('witryny.przekierowania.destroy');
        // „witryny-pozostale”, nie „witryny/pozostale” — to drugie złapałby zasób witryny/{site}.
        Route::get('witryny-pozostale', [\App\Http\Controllers\Admin\SiteController::class, 'confirmOthers'])
            ->middleware('edition:multisite')->name('witryny.pozostale');
        Route::delete('witryny-pozostale', [\App\Http\Controllers\Admin\SiteController::class, 'destroyOthers'])
            ->middleware('edition:multisite')->name('witryny.pozostale.destroy');
        Route::get('witryny/{site}/glowna', [\App\Http\Controllers\Admin\SiteController::class, 'confirmMain'])
            ->middleware('edition:multisite')->name('witryny.glowna');
        Route::post('witryny/{site}/glowna', [\App\Http\Controllers\Admin\SiteController::class, 'makeMain'])
            ->middleware('edition:multisite')->name('witryny.glowna.update');
        Route::get('witryny/{site}/usun', [\App\Http\Controllers\Admin\SiteController::class, 'confirmDestroy'])
            ->middleware('edition:multisite')->name('witryny.confirm-destroy');
        Route::post('witryny/{site}/przywroc', [\App\Http\Controllers\Admin\SiteController::class, 'restore'])
            ->middleware('edition:multisite')->name('witryny.restore');
        Route::delete('witryny/{site}/trwale', [\App\Http\Controllers\Admin\SiteController::class, 'forceDestroy'])
            ->middleware('edition:multisite')->name('witryny.force-destroy');
    });

    Route::middleware('admin')->group(function () {
        Route::get('moduly', [AdminModuleController::class, 'index'])->name('moduly.index');
        // Tabela modułów instalowanych: Aktywuj / Dezaktywuj zaznaczone (cała instalacja).
        Route::post('moduly/masowo', [AdminModuleController::class, 'bulk'])->name('moduly.masowo');
        Route::post('moduly/{identifier}/install', [AdminModuleController::class, 'install'])->name('moduly.install');
        Route::post('moduly/{identifier}/activate', [AdminModuleController::class, 'activate'])->name('moduly.activate');
        Route::post('moduly/{identifier}/deactivate', [AdminModuleController::class, 'deactivate'])->name('moduly.deactivate');

        // Skrzynki, zbiórki i wpłaty jako osobne moduły (Ustawienia → Moduły): wyłączony = „Moduł wyłączony” w panelu.
        Route::middleware('module:meetings')->group(function () {
            Route::get('zgloszenia-spotkania', [AdminMeetingSignupController::class, 'index'])->name('zgloszenia-spotkania.index');
            Route::get('zgloszenia-spotkania/eksport', [AdminMeetingSignupController::class, 'export'])->name('zgloszenia-spotkania.export');
            Route::delete('zgloszenia-spotkania/{signup}', [AdminMeetingSignupController::class, 'destroy'])->name('zgloszenia-spotkania.destroy');
        });

        Route::middleware('module:barriers')->group(function () {
            Route::get('zgloszenia-barier', [AdminAccessibilityReportController::class, 'index'])->name('zgloszenia-barier.index');
            Route::get('zgloszenia-barier/eksport', [AdminAccessibilityReportController::class, 'export'])->name('zgloszenia-barier.export');
            Route::delete('zgloszenia-barier/{report}', [AdminAccessibilityReportController::class, 'destroy'])->name('zgloszenia-barier.destroy');
        });

        Route::middleware('module:contact_inbox')->group(function () {
            Route::get('wiadomosci-kontaktowe', [AdminContactMessageController::class, 'index'])->name('wiadomosci-kontaktowe.index');
            Route::get('wiadomosci-kontaktowe/{contactMessage}', [AdminContactMessageController::class, 'show'])->name('wiadomosci-kontaktowe.show');
            Route::post('wiadomosci-kontaktowe/{contactMessage}/replied', [AdminContactMessageController::class, 'markReplied'])->name('wiadomosci-kontaktowe.replied');
            Route::delete('wiadomosci-kontaktowe', [AdminContactMessageController::class, 'destroyAll'])->name('wiadomosci-kontaktowe.destroy-all');
            Route::delete('wiadomosci-kontaktowe/{contactMessage}', [AdminContactMessageController::class, 'destroy'])->name('wiadomosci-kontaktowe.destroy');
        });

        Route::middleware('module:campaigns')->group(function () {
            Route::resource('kampanie', AdminCampaignController::class)->parameters(['kampanie' => 'campaign'])->except('show')->middleware('edition:campaigns');
            Route::post('kampanie/zbiorczo', [AdminCampaignController::class, 'bulk'])->name('kampanie.bulk')->middleware('edition:campaigns');
            Route::get('zbiorki-teksty', [\App\Http\Controllers\Admin\FundraisingSettingsController::class, 'edit'])->name('zbiorki-teksty.edit')->middleware('edition:campaigns');
            Route::put('zbiorki-teksty', [\App\Http\Controllers\Admin\FundraisingSettingsController::class, 'update'])->name('zbiorki-teksty.update')->middleware('edition:campaigns');
        });
        // Moduł Fundraising i darowizny: wpłaty (lista, ręczne dodanie, eksport).
        Route::middleware('module:donations')->group(function () {
            Route::get('darowizny', [\App\Http\Controllers\Admin\DonationController::class, 'index'])->name('darowizny.index')->middleware('edition:donations');
            Route::get('darowizny/eksport', [\App\Http\Controllers\Admin\DonationController::class, 'export'])->name('darowizny.export')->middleware('edition:donations');
            Route::get('darowizny/dodaj', [\App\Http\Controllers\Admin\DonationController::class, 'create'])->name('darowizny.create')->middleware('edition:donations');
            Route::post('darowizny', [\App\Http\Controllers\Admin\DonationController::class, 'store'])->name('darowizny.store')->middleware('edition:donations');
            Route::get('darowizny/{donation}', [\App\Http\Controllers\Admin\DonationController::class, 'edit'])->name('darowizny.edit')->middleware('edition:donations');
            Route::put('darowizny/{donation}', [\App\Http\Controllers\Admin\DonationController::class, 'update'])->name('darowizny.update')->middleware('edition:donations');
            Route::post('darowizny/{donation}/podziekowanie', [\App\Http\Controllers\Admin\DonationController::class, 'resendThanks'])->name('darowizny.thanks')->middleware('edition:donations');
        });

        Route::resource('pozycje-menu', NavItemController::class)->parameters(['pozycje-menu' => 'navItem'])->except('show');
        // „Strony i nawigacja”: menu ustawiane z panelu strony w drzewie stron.
        Route::post('podstrony/{page}/menu', [\App\Http\Controllers\Admin\PageMenuController::class, 'store'])->name('podstrony.menu.store');
        Route::patch('podstrony/{page}/menu/{navItem}', [\App\Http\Controllers\Admin\PageMenuController::class, 'update'])->name('podstrony.menu.update');
        Route::delete('podstrony/{page}/menu/{navItem}', [\App\Http\Controllers\Admin\PageMenuController::class, 'destroy'])->name('podstrony.menu.destroy');
        Route::patch('podstrony/{page}/menu-auto', [\App\Http\Controllers\Admin\PageMenuController::class, 'disableAuto'])->name('podstrony.menu.auto');
        Route::patch('pozycje-menu/{navItem}/przenies', [NavItemController::class, 'move'])->name('pozycje-menu.przenies');
        // Drzewo menu jak w TYPO3: przeniesienie w dowolne miejsce (także do innego menu), kopia, etykieta z tytułu strony.
        Route::post('pozycje-menu/{navItem}/umiesc', [NavItemController::class, 'place'])->name('pozycje-menu.umiesc');
        Route::post('pozycje-menu/{navItem}/kopiuj', [NavItemController::class, 'copy'])->name('pozycje-menu.kopiuj');
        Route::patch('pozycje-menu/{navItem}/etykieta-ze-strony', [NavItemController::class, 'labelFromPage'])->name('pozycje-menu.etykieta');
        Route::post('pozycje-menu/kolejnosc', [NavItemController::class, 'reorder'])->name('pozycje-menu.reorder');
        Route::post('pozycje-menu/ze-stron', [NavItemController::class, 'storeFromPages'])->name('pozycje-menu.ze-stron');
        // Szablon „kreatywni”: dobudowywane podmenu zapisane jako podpozycje (panel = strona 1:1).
        Route::post('pozycje-menu/kreatywni-odwzoruj', [\App\Http\Controllers\Admin\KreatywniMenuController::class, 'store'])->name('pozycje-menu.kreatywni-odwzoruj');
        Route::get('pozycje-menu/podglad', \App\Http\Controllers\Admin\NavItemPreviewController::class)->name('pozycje-menu.podglad');
        Route::get('pozycje-menu/eksport-xml', [\App\Http\Controllers\Admin\NavItemXmlController::class, 'export'])->name('pozycje-menu.eksport-xml');
        Route::post('pozycje-menu/import-xml', [\App\Http\Controllers\Admin\NavItemXmlController::class, 'import'])->name('pozycje-menu.import-xml');
        Route::resource('koordynatorzy', \App\Http\Controllers\Admin\CoordinatorController::class)->except('show')->middleware('module:coordinators');
        Route::patch('pozycje-menu/{navItem}/aktywna', [NavItemController::class, 'toggleActive'])->name('pozycje-menu.aktywna');

        Route::resource('grupy', AdminUserGroupController::class)->parameters(['grupy' => 'group'])->except('show')->middleware('edition:user_groups');

        // Przenośność treści (eksport/import) między instalacjami.
        Route::get('tresc', [AdminContentPortabilityController::class, 'index'])->name('tresc.index');
        Route::get('tresc/eksport', [AdminContentPortabilityController::class, 'export'])->name('tresc.export');
        Route::post('tresc/import', [AdminContentPortabilityController::class, 'import'])->name('tresc.import');

        // Jakość tekstów: przegląd wzorców do poprawy w opublikowanych treściach (tylko odczyt).
        Route::get('jakosc-tekstow', [\App\Http\Controllers\Admin\TextQualityController::class, 'index'])->name('jakosc-tekstow.index');

        // Klauzule RODO z SZO — import i widoczność na stronie ([klauzule-rodo]).
        Route::get('klauzule-rodo', [AdminGdprClauseController::class, 'index'])->name('klauzule-rodo.index');
        Route::post('klauzule-rodo/import', [AdminGdprClauseController::class, 'import'])->name('klauzule-rodo.import');
        Route::put('klauzule-rodo', [AdminGdprClauseController::class, 'update'])->name('klauzule-rodo.update');

        // Przekierowania 301.
        Route::get('przekierowania', [AdminRedirectController::class, 'index'])->name('przekierowania.index');
        Route::post('przekierowania', [AdminRedirectController::class, 'store'])->name('przekierowania.store');
        Route::put('przekierowania/{przekierowanie}', [AdminRedirectController::class, 'update'])->name('przekierowania.update');
        Route::delete('przekierowania/{przekierowanie}', [AdminRedirectController::class, 'destroy'])->name('przekierowania.destroy');
        // Dodawanie, usuwanie i filtrowanie bez przeładowania (data-request, HandlesCmsAjax).
        Route::cmsAjax('przekierowania/ajax', AdminRedirectController::class)->name('przekierowania.ajax');
        Route::get('przekierowania-eksport', [AdminRedirectController::class, 'export'])->name('przekierowania.export');
        Route::post('przekierowania-import', [AdminRedirectController::class, 'import'])->name('przekierowania.import');

        // ETR — wersja łatwa do czytania (polimorficzna, dotyczy newsów i podstron).
        Route::put('etr/{type}/{id}', [AdminEtrController::class, 'update'])->name('etr.update');
        Route::delete('etr/{type}/{id}', [AdminEtrController::class, 'destroy'])->name('etr.destroy');
        Route::put('pjm/{type}/{id}', [\App\Http\Controllers\Admin\PjmController::class, 'update'])->name('pjm.update');

        // Bannery i strefy wyświetlania.
        Route::middleware('module:banners')->group(function () {
            Route::resource('banery', AdminBannerController::class)
                ->parameters(['banery' => 'banner'])
                ->except('show');
            Route::post('banery/zbiorczo', [AdminBannerController::class, 'bulk'])->name('banery.bulk');
            Route::post('banery/{banner}/toggle', [AdminBannerController::class, 'toggle'])
                ->name('banery.toggle');
            Route::resource('strefy-bannerow', AdminBannerZoneController::class)
                ->parameters(['strefy-bannerow' => 'strefaBanneru'])
                ->except('show');
        });
    });

    Route::middleware('admin')->group(function () {
        Route::get('uzytkownicy/uprawnienia', [AdminUserController::class, 'permissions'])->name('uzytkownicy.uprawnienia');
        Route::get('uzytkownicy/podglad-menu', [AdminUserController::class, 'menuPreview'])->name('uzytkownicy.podglad-menu');
        Route::resource('uzytkownicy', AdminUserController::class)->parameters(['uzytkownicy' => 'user'])->except('show');
        Route::delete('uzytkownicy/{user}/microsoft', [AdminUserController::class, 'unlinkMicrosoft'])->name('uzytkownicy.microsoft.unlink');
        // Przełączanie na konto redaktora (jak „Switch user” w TYPO3) — tylko administrator.
        Route::post('uzytkownicy/{user}/przelacz', [\App\Http\Controllers\Admin\ImpersonationController::class, 'start'])->name('uzytkownicy.przelacz');

        Route::resource('zaproszenia-strefy', AdminMemberInvitationController::class)
            ->parameters(['zaproszenia-strefy' => 'zaproszenieStrefy'])
            ->only(['index', 'create', 'store', 'destroy'])
            ->middleware('edition:invitations');

        Route::get('health', [AdminHealthCheckController::class, 'index'])->name('health.index');
        Route::post('health/wyczysc-log', [AdminHealthCheckController::class, 'clearLog'])->name('health.clear-log');
        Route::get('mcp', [\App\Http\Controllers\Admin\McpTokenController::class, 'index'])->name('mcp.index');
        Route::post('mcp', [\App\Http\Controllers\Admin\McpTokenController::class, 'store'])->name('mcp.store');
        Route::delete('mcp/{token}', [\App\Http\Controllers\Admin\McpTokenController::class, 'destroy'])->name('mcp.destroy');
        Route::get('cache', [AdminCacheController::class, 'index'])->name('cache.index');
        Route::put('cache', [AdminCacheController::class, 'update'])->name('cache.update');
        Route::post('cache/full-page/flush', [AdminCacheController::class, 'flushPages'])->name('cache.flush-pages');
        Route::post('cache/{group}/flush', [AdminCacheController::class, 'flush'])->name('cache.flush');
        Route::post('cache/flush-all', [AdminCacheController::class, 'flushAll'])->name('cache.flush-all');

        Route::get('harmonogram', [\App\Http\Controllers\Admin\CronController::class, 'index'])->name('cron.index');
        // Zmiany crontaba: ponowne podanie hasła (konta bez hasła, np. tylko Microsoft SSO — bez tego kroku).
        Route::middleware(\App\Http\Middleware\ConfirmPasswordIfSet::class)->group(function () {
            Route::post('harmonogram/napraw', [\App\Http\Controllers\Admin\CronController::class, 'repair'])->name('cron.repair');
            Route::put('harmonogram', [\App\Http\Controllers\Admin\CronController::class, 'update'])->name('cron.update');
            Route::post('harmonogram/przywroc', [\App\Http\Controllers\Admin\CronController::class, 'restore'])->name('cron.restore');
        });

        Route::get('baza-mysql', [\App\Http\Controllers\Admin\DatabaseConverterController::class, 'index'])->name('baza-mysql.index');
        Route::post('baza-mysql/sprawdz', [\App\Http\Controllers\Admin\DatabaseConverterController::class, 'check'])->name('baza-mysql.check');
        Route::post('baza-mysql/konwertuj', [\App\Http\Controllers\Admin\DatabaseConverterController::class, 'convert'])->name('baza-mysql.convert');
        Route::post('baza-mysql/przelacz', [\App\Http\Controllers\Admin\DatabaseConverterController::class, 'switch'])->name('baza-mysql.switch');
        Route::post('baza-mysql/powrot', [\App\Http\Controllers\Admin\DatabaseConverterController::class, 'revert'])->name('baza-mysql.revert');
        Route::delete('baza-mysql/poprzednia', [\App\Http\Controllers\Admin\DatabaseConverterController::class, 'deleteOld'])->name('baza-mysql.delete-old');

        Route::get('kopie-zapasowe', [\App\Http\Controllers\Admin\BackupController::class, 'index'])->name('kopie.index');
        Route::post('kopie-zapasowe', [\App\Http\Controllers\Admin\BackupController::class, 'store'])->name('kopie.store');
        Route::post('kopie-zapasowe/wgraj', [\App\Http\Controllers\Admin\BackupController::class, 'upload'])->name('kopie.upload');
        Route::put('kopie-zapasowe/ustawienia', [\App\Http\Controllers\Admin\BackupController::class, 'updateSettings'])->name('kopie.settings');
        Route::post('kopie-zapasowe/test-zdalny', [\App\Http\Controllers\Admin\BackupController::class, 'testRemote'])->name('kopie.test-remote');
        Route::get('kopie-zapasowe/{name}', [\App\Http\Controllers\Admin\BackupController::class, 'download'])->name('kopie.download');
        Route::post('kopie-zapasowe/{name}/przywroc', [\App\Http\Controllers\Admin\BackupController::class, 'restore'])->name('kopie.restore');
        Route::delete('kopie-zapasowe/{name}', [\App\Http\Controllers\Admin\BackupController::class, 'destroy'])->name('kopie.destroy');

        Route::get('dziennik', [AdminActivityController::class, 'index'])->name('dziennik.index');
        Route::get('dziennik/archiwum/{file}', [AdminActivityController::class, 'archive'])->where('file', 'dziennik-\d{4}-\d{2}\.txt')->name('dziennik.archive');
        Route::get('martwe-linki', [AdminLinkCheckController::class, 'index'])->name('martwe-linki.index');
        Route::post('martwe-linki/skanuj', [AdminLinkCheckController::class, 'scan'])->name('martwe-linki.scan')->middleware('edition:link_check');
        Route::get('skaner-wcag', [AdminWcagScanController::class, 'index'])->name('wcag-scans.index');
        Route::post('skaner-wcag/skanuj', [AdminWcagScanController::class, 'scan'])->name('wcag-scans.scan')->middleware('edition:wcag_scan');
        Route::get('skaner-wcag/{wcagScan}', [AdminWcagScanController::class, 'show'])->name('wcag-scans.show');
        Route::delete('skaner-wcag/{wcagScan}', [AdminWcagScanController::class, 'destroy'])->name('wcag-scans.destroy');
    });

    Route::middleware('admin')->group(function () {
        Route::get('szablony-maili', [AdminMailTemplateController::class, 'index'])->name('mail-templates.index');
        Route::get('szablony-maili/{mailTemplate}/edytuj', [AdminMailTemplateController::class, 'edit'])->name('mail-templates.edit');
        Route::put('szablony-maili/{mailTemplate}', [AdminMailTemplateController::class, 'update'])->name('mail-templates.update');
    });

    // Strona „O weCMS” — opis systemu i autor (dostępna dla każdego zalogowanego użytkownika panelu).
    Route::view('o-cms', 'admin.about')->name('o-cms');

    // Dokumentacja techniczna (tylko admin).
    Route::get('dokumentacja/{plik?}', function (string $plik = 'controllers') {
        $allowed = ['controllers', 'deployment'];
        $plik = in_array($plik, $allowed, true) ? $plik : 'controllers';
        $path = base_path("docs/{$plik}.html");
        abort_unless(file_exists($path), 404);
        return response()->file($path, ['Content-Type' => 'text/html; charset=utf-8']);
    })->middleware('admin')->name('dokumentacja');
});

// Rejestr decyzji z banera cookies (akceptacja / odmowa) — bez CSRF, patrz kontroler.
Route::post('/cookie-consent', [\App\Http\Controllers\CookieConsentController::class, 'store'])->name('cookie-consent.store')->middleware('throttle:20,1');

// Subskrypcje Web Push — rejestracja i wyrejestrowanie.
Route::post('/push/subscribe',   [\App\Http\Controllers\PushController::class, 'subscribe'])->name('push.subscribe');
Route::post('/push/unsubscribe', [\App\Http\Controllers\PushController::class, 'unsubscribe'])->name('push.unsubscribe');

// Manifest PWA — dynamicznie generowany z ustawień serwisu.
Route::get('/manifest.webmanifest', function () {
    $s = App\Models\SiteSetting::current();
    return response()
        ->view('pwa.manifest', ['settings' => $s])
        ->header('Content-Type', 'application/manifest+json');
})->name('pwa.manifest');

require __DIR__.'/auth.php';

// Przekierowanie ze starego adresu /strefa na nowy slug strony strefy.
// Ścieżki MS OAuth (/strefa/logowanie itd.) działają niezależnie — ten redirect
// dotyczy tylko dokładnego GET /strefa, nie podścieżek.
Route::redirect('/strefa', '/strefa-wspolpracownika-feer', 301);

// Strefa wewnętrzna: osobne logowanie współpracowników przez Microsoft 365
// (guard „member"), niezależne od logowania do panelu.
Route::prefix('strefa')->group(function () {
    Route::get('logowanie', [MemberMicrosoftAuthController::class, 'create'])->name('member.login');
    Route::get('microsoft/redirect', [MemberMicrosoftAuthController::class, 'redirect'])->name('member.microsoft.redirect');
    Route::get('microsoft/callback', [MemberMicrosoftAuthController::class, 'callback'])->name('member.microsoft.callback');
    Route::post('wyloguj', [MemberMicrosoftAuthController::class, 'destroy'])->name('member.logout');

    // Zaproszenia indywidualne (magic link lub przekierowanie do MS365).
    Route::get('zaproszenie/{token}',             [MemberInvitationController::class, 'show'])->name('member.zaproszenie.show');
    Route::post('zaproszenie/{token}/magic',      [MemberInvitationController::class, 'magic'])->name('member.zaproszenie.magic');
    Route::get('zaproszenie/{token}/microsoft',   [MemberInvitationController::class, 'redirectToMicrosoft'])->name('member.zaproszenie.microsoft');
});

// Panel zarządzania rezerwacjami/terminami — dostęp przez Microsoft 365 (guard „member").
Route::prefix('rezerwacje')->name('rezerwacje.')->group(function () {
    Route::get('/',                                    [\App\Http\Controllers\ReserwacjeController::class, 'index'])->name('index');
    Route::post('/termin',                             [\App\Http\Controllers\ReserwacjeController::class, 'storeTermin'])->name('termin.store');
    Route::post('/termin/{index}',                     [\App\Http\Controllers\ReserwacjeController::class, 'destroyTermin'])->name('termin.destroy');
    Route::post('/powiadom',                           [\App\Http\Controllers\ReserwacjeController::class, 'notify'])->name('notify');
    Route::post('/zgloszenie/{signup}/potwierdz',      [\App\Http\Controllers\ReserwacjeController::class, 'confirmSignup'])->name('signup.confirm');
    Route::post('/zgloszenie/{signup}/usun',           [\App\Http\Controllers\ReserwacjeController::class, 'destroySignup'])->name('signup.destroy');
    Route::get('/eksport',                             [\App\Http\Controllers\ReserwacjeController::class, 'export'])->name('export');
});

// Odblokowanie strony wewnętrznej hasłem (przed catch-all, dwuczłonowa ścieżka).
Route::post('/{page:slug}/odblokuj', [PageController::class, 'unlock'])->name('page.unlock')->middleware('module:pages');

// Logowanie do strony z zasobami marki (login + indywidualne hasło).
Route::get('/{page:slug}/logowanie', [PageController::class, 'brandLogin'])->name('page.brand-login')->middleware('module:pages');
Route::post('/{page:slug}/logowanie', [PageController::class, 'brandLoginPost'])->name('page.brand-login.post')->middleware(['module:pages', 'throttle:10,1']);
Route::post('/{page:slug}/wyloguj', [PageController::class, 'brandLogout'])->name('page.brand-logout')->middleware('module:pages');

// Strona osoby: /{org-slug}/osoba/{person-slug} (musi być przed catch-all).
Route::get('/{parentSlug}/osoba/{personSlug}', [PageController::class, 'showPerson'])
    ->name('page.person')
    ->middleware('module:pages');

// Formularz współpracy (musi być przed catch-all /{page:slug}).
Route::get('/{page:slug}/formularz', [CooperationFormController::class, 'show'])->name('cooperation.form.show')->middleware(['module:pages', 'module:cooperation']);
Route::post('/{page:slug}/formularz', [CooperationFormController::class, 'store'])->name('cooperation.form.store')->middleware(['module:pages', 'module:cooperation', 'throttle:5,10']);

// Kreator formularzy — publiczne wyświetlenie i zapis zgłoszenia.
Route::middleware('module:forms')->group(function () {
    Route::get('/formularz/{formularz:slug}', [FormController::class, 'show'])->name('formularz.show');
    Route::post('/formularz/{formularz:slug}', [FormController::class, 'store'])->name('formularz.store')->middleware('throttle:5,10');
    // Pole „Numer KRS”: dane podmiotu z API KRS do automatycznego uzupełnienia formularza.
    Route::get('/krs/{numer}', \App\Http\Controllers\KrsLookupController::class)->where('numer', '[0-9]{1,10}')->name('krs.lookup')->middleware('throttle:30,1');
});

// ── Dawny blog „Wiem FEER” → Substack ──────────────────────────────────────────
// Gdy moduł bloga jest wyłączony, jego adresy przekierowujemy (przy włączonym wygrywają trasy modułu).
// Przed sub-witrynami i catch-allem stron, żeby /wiem/… nie trafiło do witryny sieci „wiem” ani na 404.
Route::get('/{blogPrefix}/{path?}', \App\Http\Controllers\BlogMovedController::class)
    ->where(['blogPrefix' => 'wiem|blog|wiem-feer', 'path' => '.*'])
    ->name('blog.moved');

// ── Sub-witryny sieci (federacja + Ośrodki) ─────────────────────────────────
// Nie mają osobnych tras: witrynę rozpoznaje middleware ResolveCurrentSite po domenie albo po prefiksie ścieżki
// (/{slug}/…), a router widzi zwykłe trasy witryny głównej (patrz opis w tym middleware).

// Catch-all for top-level pages (e.g. /fundacja instead of /strona/fundacja).
// Kept last so every more specific route above always wins; a page whose
// slug collides with one of those is unreachable here, which is why
// AdminPageController's slug generator treats reserved words as taken.
Route::get('/{page:slug}', [PageController::class, 'show'])->name('page.show')->middleware('module:pages');

// Adres, którego nie obsługuje żadna trasa, kończy się 404 w kontekście witryny: w panelu (/edycja/…) z aktywną
// witryną z sesji, na froncie z witryną rozpoznaną z domeny albo prefiksu. Bez tej trasy wyjątek 404 powstaje, zanim
// ruszy sesja i middleware panelu, więc strona błędu pokazywała zawsze witrynę główną.
Route::fallback(fn () => abort(404))->middleware('admin-site');
