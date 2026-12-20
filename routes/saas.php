<?php

use App\Http\Controllers\SaaS\ActivityController;
use App\Http\Controllers\SaaS\AdminController;
use App\Http\Controllers\SaaS\AnnouncementController;
use App\Http\Controllers\SaaS\AuthController;
use App\Http\Controllers\SaaS\CustomerController;
use App\Http\Controllers\SaaS\DashboardController;
use App\Http\Controllers\SaaS\DomainController;
use App\Http\Controllers\SaaS\OperationsController;
use App\Http\Controllers\SaaS\InvoiceController;
use App\Http\Controllers\SaaS\PaymentController;
use App\Http\Controllers\SaaS\PlanController;
use App\Http\Controllers\SaaS\TenantController;
use App\Http\Controllers\TenantSsoController;
use Illuminate\Support\Facades\Route;

// Panel SektorCMS: app.sektorcms.pl/panel (baza centralna, osobne konta). Działa tylko z SEKTORCMS_TENANCY=true.
Route::domain(config('sektorcms.central_domain'))
    ->prefix(trim((string) config('sektorcms.panel_path', 'panel'), '/'))
    ->middleware('saas')
    ->name('saas.')
    ->group(function () {
        Route::get('logowanie', [AuthController::class, 'show'])->name('login');
        Route::post('logowanie', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');

        Route::middleware('saas.auth')->group(function () {
            Route::post('wyloguj', [AuthController::class, 'logout'])->name('logout');
            Route::get('/', DashboardController::class)->name('dashboard');

            Route::get('instalacje', [TenantController::class, 'index'])->name('tenants.index');
            Route::get('instalacje/nowa', [TenantController::class, 'create'])->name('tenants.create');
            Route::post('instalacje', [TenantController::class, 'store'])->middleware('throttle:10,1')->name('tenants.store');
            Route::get('instalacje/{tenant}', [TenantController::class, 'show'])->whereNumber('tenant')->name('tenants.show');
            Route::get('instalacje/{tenant}/edytuj', [TenantController::class, 'edit'])->whereNumber('tenant')->name('tenants.edit');
            Route::put('instalacje/{tenant}', [TenantController::class, 'update'])->whereNumber('tenant')->name('tenants.update');
            Route::post('instalacje/{tenant}/zaloguj', [TenantController::class, 'login'])->whereNumber('tenant')->middleware('throttle:20,1')->name('tenants.login');
            Route::post('instalacje/{tenant}/wstrzymaj', [TenantController::class, 'suspend'])->whereNumber('tenant')->name('tenants.suspend');
            Route::post('instalacje/{tenant}/przywroc', [TenantController::class, 'resume'])->whereNumber('tenant')->name('tenants.resume');
            Route::post('instalacje/{tenant}/sprawdz', [TenantController::class, 'inspect'])->whereNumber('tenant')->middleware('throttle:20,1')->name('tenants.inspect');
            Route::post('instalacje/{tenant}/migracje', [TenantController::class, 'migrate'])->whereNumber('tenant')->middleware('throttle:10,1')->name('tenants.migrate');
            Route::post('instalacje/{tenant}/domena', [TenantController::class, 'verifyDomain'])->whereNumber('tenant')->middleware('throttle:20,1')->name('tenants.verify-domain');
            Route::post('instalacje/{tenant}/naleznosc', [TenantController::class, 'issuePayment'])->whereNumber('tenant')->name('tenants.issue-payment');
            Route::post('instalacje/{tenant}/archiwum', [TenantController::class, 'archive'])->whereNumber('tenant')->name('tenants.archive');
            Route::post('instalacje/{tenant}/z-archiwum', [TenantController::class, 'restore'])->whereNumber('tenant')->name('tenants.restore');

            Route::get('klienci', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('klienci/nowy', [CustomerController::class, 'create'])->name('customers.create');
            Route::post('klienci', [CustomerController::class, 'store'])->name('customers.store');
            Route::get('klienci/{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
            Route::get('klienci/{customer}/edytuj', [CustomerController::class, 'edit'])->whereNumber('customer')->name('customers.edit');
            Route::put('klienci/{customer}', [CustomerController::class, 'update'])->whereNumber('customer')->name('customers.update');
            Route::delete('klienci/{customer}', [CustomerController::class, 'destroy'])->whereNumber('customer')->name('customers.destroy');

            Route::get('plany', [PlanController::class, 'index'])->name('plans.index');
            Route::get('plany/nowy', [PlanController::class, 'create'])->name('plans.create');
            Route::post('plany', [PlanController::class, 'store'])->name('plans.store');
            Route::get('plany/{plan}/edytuj', [PlanController::class, 'edit'])->whereNumber('plan')->name('plans.edit');
            Route::put('plany/{plan}', [PlanController::class, 'update'])->whereNumber('plan')->name('plans.update');

            Route::get('faktury', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::post('faktury/ksef', [InvoiceController::class, 'sync'])->name('invoices.sync');
            Route::get('faktury/{invoice}/xml', [InvoiceController::class, 'xml'])->whereNumber('invoice')->name('invoices.xml');
            Route::get('faktury/{invoice}/upo', [InvoiceController::class, 'upo'])->whereNumber('invoice')->name('invoices.upo');
            Route::post('faktury/{invoice}/wyslij', [InvoiceController::class, 'send'])->whereNumber('invoice')->name('invoices.send');
            Route::post('platnosci/{payment}/faktura', [InvoiceController::class, 'issue'])->whereNumber('payment')->name('payments.invoice');

            Route::get('platnosci', [PaymentController::class, 'index'])->name('payments.index');
            Route::get('platnosci/nowa', [PaymentController::class, 'create'])->name('payments.create');
            Route::post('platnosci', [PaymentController::class, 'store'])->name('payments.store');
            Route::post('platnosci/{payment}/oplacona', [PaymentController::class, 'pay'])->whereNumber('payment')->name('payments.pay');
            Route::post('platnosci/{payment}/anuluj', [PaymentController::class, 'cancel'])->whereNumber('payment')->name('payments.cancel');

            Route::get('komunikaty', [AnnouncementController::class, 'index'])->name('announcements.index');
            Route::get('komunikaty/nowy', [AnnouncementController::class, 'create'])->name('announcements.create');
            Route::post('komunikaty', [AnnouncementController::class, 'store'])->name('announcements.store');
            Route::get('komunikaty/{announcement}/edytuj', [AnnouncementController::class, 'edit'])->whereNumber('announcement')->name('announcements.edit');
            Route::put('komunikaty/{announcement}', [AnnouncementController::class, 'update'])->whereNumber('announcement')->name('announcements.update');
            Route::delete('komunikaty/{announcement}', [AnnouncementController::class, 'destroy'])->whereNumber('announcement')->name('announcements.destroy');

            Route::get('domeny', DomainController::class)->name('domains.index');

            Route::get('operacje', [OperationsController::class, 'index'])->name('operations.index');
            Route::post('operacje/migracje', [OperationsController::class, 'migrate'])->middleware('throttle:5,1')->name('operations.migrate');
            Route::post('operacje/sprawdz', [OperationsController::class, 'inspect'])->middleware('throttle:5,1')->name('operations.inspect');
            Route::post('operacje/rozliczenia', [OperationsController::class, 'billing'])->middleware('throttle:5,1')->name('operations.billing');

            Route::get('dziennik', ActivityController::class)->name('activities.index');

            Route::get('administratorzy', [AdminController::class, 'index'])->name('admins.index');
            Route::post('administratorzy', [AdminController::class, 'store'])->name('admins.store');
            Route::post('administratorzy/{admin}/dostep', [AdminController::class, 'toggle'])->whereNumber('admin')->name('admins.toggle');
        });

        // Nieznany adres w panelu: 404 panelu, zanim złapie go trasa zapasowa CMS.
        Route::any('{any}', fn () => abort(404))->where('any', '.*')->name('missing');
    });

// Logowanie z panelu SektorCMS do panelu instalacji (jednorazowy link, patrz App\SaaS\TenantSso).
Route::middleware(['web', 'throttle:20,1'])->get('sektorcms/sso', TenantSsoController::class)->name('sektorcms.sso');
