<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Donations\Http\Controllers\Admin;
use Modules\Donations\Http\Controllers\Public\DonationController;
use Modules\Donations\Http\Controllers\Public\ManageController;
use Modules\Donations\Http\Middleware\EnsureDonationsAccess;

Route::middleware('web')->group(function (): void {
    // ── Publiczne ─────────────────────────────────────────────────────────────
    Route::prefix('wesprzyj')->name('donations.')->group(function (): void {
        // Samoobsługa wpłat cyklicznych (stałe adresy przed {campaign}).
        Route::get('moje-wplaty', [ManageController::class, 'requestForm'])->name('manage.request');
        Route::post('moje-wplaty', [ManageController::class, 'sendLink'])->name('manage.send')->middleware('throttle:5,10');
        Route::get('moje-wplaty/{donor}', [ManageController::class, 'show'])->name('manage')->middleware('signed');
        Route::post('moje-wplaty/subskrypcja/{subscription:uuid}/anuluj', [ManageController::class, 'cancel'])->name('manage.cancel');
        Route::post('moje-wplaty/subskrypcja/{subscription:uuid}/kwota', [ManageController::class, 'amount'])->name('manage.amount');
        Route::post('moje-wplaty/subskrypcja/{subscription:uuid}/karta', [ManageController::class, 'card'])->name('manage.card');

        Route::get('platnosc/{uuid}/symulator', [\Modules\Donations\Http\Controllers\Public\TestPaymentController::class, 'show'])->name('test.show')->whereUuid('uuid');
        Route::post('platnosc/{uuid}/symulator', [\Modules\Donations\Http\Controllers\Public\TestPaymentController::class, 'decide'])->name('test.decide')->whereUuid('uuid')->middleware('throttle:20,1');
        Route::get('platnosc/{uuid}', [DonationController::class, 'return'])->name('return')->whereUuid('uuid');
        Route::get('platnosc/{uuid}/status', [DonationController::class, 'status'])->name('status')->whereUuid('uuid')->middleware('throttle:90,1');

        Route::get('{campaign}', [DonationController::class, 'show'])->name('show');
        Route::post('{campaign}', [DonationController::class, 'store'])->name('store')->middleware('throttle:10,1');
    });

    // ── Panel ──────────────────────────────────────────────────────────────────
    // Administrator albo osoba z rolą w module (ModuleAccess::ROLES); każda grupa tras wymaga uprawnienia roli.
    $can = fn (string $ability) => EnsureDonationsAccess::class . ':' . $ability;
    Route::middleware(['auth', 'verified', '2fa', 'admin-site', EnsureDonationsAccess::class])
        ->prefix(config('app.admin_prefix', 'admin') . '/zbiorki-online')
        ->name('admin.donations_module.')
        ->group(function () use ($can): void {
            Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard')->middleware($can('dashboard.view'));

            Route::middleware($can('campaigns.manage'))->group(function (): void {
                Route::get('kampanie/create', [Admin\CampaignController::class, 'create'])->name('campaigns.create');
                Route::post('kampanie', [Admin\CampaignController::class, 'store'])->name('campaigns.store');
                Route::match(['put', 'patch'], 'kampanie/{campaign}', [Admin\CampaignController::class, 'update'])->name('campaigns.update');
                Route::delete('kampanie/{campaign}', [Admin\CampaignController::class, 'destroy'])->name('campaigns.destroy');
                // Edytor na żywo na stronie zbiórki: tekst sekcji i układ (kolejność, ukrycie).
                Route::patch('kampanie/{campaign}/na-zywo', [Admin\CampaignController::class, 'live'])->name('campaigns.live')->middleware('throttle:120,1');
                Route::patch('kampanie/{campaign}/na-zywo/uklad', [Admin\CampaignController::class, 'liveLayout'])->name('campaigns.live_layout')->middleware('throttle:60,1');
            });
            Route::middleware($can('campaigns.view'))->group(function (): void {
                Route::get('kampanie', [Admin\CampaignController::class, 'index'])->name('campaigns.index');
                Route::get('kampanie/{campaign}/edit', [Admin\CampaignController::class, 'edit'])->name('campaigns.edit');
            });

            Route::middleware($can('contributions.manage'))->group(function (): void {
                Route::post('kampanie/{campaign}/zewnetrzne', [Admin\ExternalContributionController::class, 'store'])->name('external.store');
                Route::post('kampanie/{campaign}/zewnetrzne/import', [Admin\ExternalContributionController::class, 'import'])->name('external.import');
                Route::delete('kampanie/{campaign}/zewnetrzne/{contribution}', [Admin\ExternalContributionController::class, 'destroy'])->name('external.destroy');
            });

            Route::middleware($can('payments.view'))->group(function () use ($can): void {
                Route::get('wplaty', [Admin\PaymentController::class, 'index'])->name('payments.index');
                Route::get('wplaty/eksport/{format}', [Admin\PaymentController::class, 'export'])->name('payments.export')->whereIn('format', ['csv', 'xlsx'])->middleware($can('payments.export'));
                Route::get('wplaty/{payment}', [Admin\PaymentController::class, 'show'])->name('payments.show');
                Route::get('wplaty/{payment}/pdf', [Admin\PaymentController::class, 'pdf'])->name('payments.pdf');
                Route::post('wplaty/{payment}/status', [Admin\PaymentController::class, 'status'])->name('payments.status')->middleware($can('payments.status'));
            });

            Route::middleware($can('subscriptions.manage'))->group(function (): void {
                Route::get('subskrypcje', [Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
                Route::post('subskrypcje/{subscription}/anuluj', [Admin\SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
            });

            Route::middleware($can('gateways.manage'))->group(function (): void {
                Route::get('bramki', [Admin\GatewayController::class, 'index'])->name('gateways.index');
                Route::put('bramki/testowy-dostawca', [Admin\GatewayController::class, 'testProvider'])->name('gateways.test_provider');
                Route::put('bramki/{code}', [Admin\GatewayController::class, 'update'])->name('gateways.update')->whereIn('code', ['payu', 'tpay', 'p24']);
                Route::post('bramki/{code}/test', [Admin\GatewayController::class, 'test'])->name('gateways.test')->whereIn('code', ['payu', 'tpay', 'p24']);
                Route::post('tryb-testowy/usun', [Admin\SettingsController::class, 'purgeTest'])->name('settings.purge_test');
            });

            Route::resource('rachunki', Admin\BankAccountController::class)->parameters(['rachunki' => 'account'])->except('show')->middleware($can('bank.manage'));

            // Uprawnienie zależy od strony: kampania — campaigns.manage, strony modułu — texts.manage (sprawdza kontroler).
            Route::get('tresc/{owner}/{locale}', [Admin\BlockContentController::class, 'edit'])->name('content.edit')
                ->where('owner', 'thanks|manage|campaign:[0-9]+')->whereIn('locale', ['pl', 'en', 'uk']);

            Route::middleware($can('texts.manage'))->group(function (): void {
                Route::get('teksty', [Admin\TextController::class, 'edit'])->name('texts.edit');
                Route::put('teksty', [Admin\TextController::class, 'update'])->name('texts.update');
                // Wizualny edytor maili do darczyńców.
                Route::get('maile', [Admin\MailController::class, 'edit'])->name('mails.edit');
                Route::put('maile', [Admin\MailController::class, 'update'])->name('mails.update');
                Route::put('maile/wyglad', [Admin\MailController::class, 'layout'])->name('mails.layout');
                Route::post('maile/podglad', [Admin\MailController::class, 'preview'])->name('mails.preview');
                Route::post('maile/test', [Admin\MailController::class, 'test'])->name('mails.test');
            });

            Route::middleware($can('settings.manage'))->group(function (): void {
                Route::get('ustawienia', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
                Route::put('ustawienia', [Admin\SettingsController::class, 'update'])->name('settings.update');
                Route::post('ustawienia/licencja', [Admin\SettingsController::class, 'checkLicense'])->name('settings.license');
                // Pasek zbiórki ustawiany prosto ze strony głównej (panel widoczny tylko dla uprawnionych).
                Route::put('ustawienia/pasek', [Admin\SettingsController::class, 'bar'])->name('settings.bar');
            });
            // Licencja i dostęp — tylko administrator.
            Route::put('ustawienia/plan', [Admin\SettingsController::class, 'plan'])->name('settings.plan')->middleware('admin');
            Route::put('ustawienia/dostep', [Admin\SettingsController::class, 'access'])->name('settings.access')->middleware('admin');
        });
});
