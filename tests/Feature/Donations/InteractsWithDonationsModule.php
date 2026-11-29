<?php

namespace Tests\Feature\Donations;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Models\GatewayConfig;
use Modules\Donations\Providers\DonationsServiceProvider;
use Modules\Donations\Services\DonationLicenseService;
use Modules\Donations\Services\Settings;
use Modules\Donations\Services\Texts;

/** Moduł nie jest wbudowany (built_in: false) — w testach rejestrujemy go i migrujemy ręcznie. */
trait InteractsWithDonationsModule
{
    protected function bootDonationsModule(?string $plan = 'pro'): void
    {
        $this->app->register(DonationsServiceProvider::class);
        config(['donations.license.forced_plan' => $plan]);
        Route::getRoutes()->refreshNameLookups();
        Route::getRoutes()->refreshActionLookups();
        Artisan::call('migrate', ['--path' => base_path('modules/Donations/database/migrations'), '--realpath' => true, '--force' => true]);
        Settings::flush();
        Texts::flush();
        app(DonationLicenseService::class)->forget();
    }

    protected function campaign(array $attrs = []): Campaign
    {
        return Campaign::query()->create(array_merge([
            'slug' => 'pomoc', 'status' => 'active', 'type' => 'goal', 'goal_amount' => 1000000, 'payment_mode' => 'online',
            'title' => ['pl' => 'Pomoc dla Ani', 'en' => 'Help for Ania'], 'lead' => ['pl' => 'Zbieramy na wózek.'],
            'allow_one_time' => true, 'allow_recurring' => true, 'min_amount' => 500, 'max_amount' => 1000000, 'allow_custom_amount' => true,
        ], $attrs));
    }

    protected function gateway(string $code, array $creds, bool $enabled = true): GatewayConfig
    {
        $cfg = GatewayConfig::for($code);
        $cfg->forceFill(['is_enabled' => $enabled, 'mode' => 'sandbox', 'credentials_sandbox' => $creds])->save();

        return $cfg;
    }

    protected function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }
}
