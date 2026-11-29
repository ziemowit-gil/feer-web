<?php

declare(strict_types=1);

namespace Modules\Donations\Support;

use App\Modules\ModuleManager;
use Illuminate\Http\Request;
use Modules\Donations\Http\Controllers\Public\DonationController;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Services\Settings;

/**
 * Strona „Wesprzyj nas” (/wsparcie, SupportController w rdzeniu): gdy moduł jest aktywny i w jego
 * ustawieniach wybrano kampanię, /wsparcie pokazuje tę kampanię — z treścią z edytora blokowego,
 * formularzem wpłat i przelewami. Bez wybranej kampanii rdzeń pokazuje dotychczasową stronę.
 */
final class SupportPage
{
    public static function response(Request $request): mixed
    {
        try {
            if (! app(ModuleManager::class)->isActive('donations_module') || ! app()->getProviders(\Modules\Donations\Providers\DonationsServiceProvider::class)) {
                return null;
            }
            $id = (int) Settings::get('support_campaign_id');
            $campaign = $id ? Campaign::query()->find($id) : null;
            if (! $campaign || $campaign->status === 'draft') {
                return null;
            }
        } catch (\Throwable) {
            return null; // brak tabel modułu itp. — zostaje strona rdzenia
        }

        return app(DonationController::class)->page($request, $campaign, url('/wsparcie'));
    }

    /**
     * Adres „Wpłać online” dla stron szablonów (np. kafelek „Darowizna” na /wsparcie u Kreatywnych):
     * kampania wybrana dla /wsparcie, a gdy jej nie ma — najnowsza aktywna kampania. Null, gdy moduł
     * nieaktywny albo nie ma aktywnej kampanii (szablon zostaje wtedy bez linku).
     */
    public static function donateUrl(): ?string
    {
        try {
            if (! app(ModuleManager::class)->isActive('donations_module') || ! app()->getProviders(\Modules\Donations\Providers\DonationsServiceProvider::class)) {
                return null;
            }
            $id = (int) Settings::get('support_campaign_id');
            $campaign = ($id ? Campaign::query()->where('status', 'active')->find($id) : null)
                ?? Campaign::query()->active()->latest('id')->get()->first(fn (Campaign $c) => $c->isOpen());
        } catch (\Throwable) {
            return null;
        }

        return $campaign ? route('donations.show', $campaign) : null;
    }
}
