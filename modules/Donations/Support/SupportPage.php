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
    /**
     * Czy moduł zastępuje stronę „Wesprzyj nas” i stary formularz darowizn rdzenia. Domyślnie tak, gdy moduł
     * jest aktywny; w Ustawieniach modułu → Strony modułu można wybrać „Nie zastępuj strony /wsparcie”.
     */
    public static function replacesCore(): bool
    {
        try {
            return app(ModuleManager::class)->isActive('donations_module')
                && app()->getProviders(\Modules\Donations\Providers\DonationsServiceProvider::class)
                && (string) Settings::get('support_campaign_id') !== 'off';
        } catch (\Throwable) {
            return false;
        }
    }

    /** Kampania dla /wsparcie: wybrana w ustawieniach albo najnowsza aktywna i otwarta. */
    public static function campaign(): ?Campaign
    {
        if (! self::replacesCore()) {
            return null;
        }
        try {
            $id = (int) Settings::get('support_campaign_id');
            $chosen = $id ? Campaign::query()->whereIn('status', ['active', 'ended'])->find($id) : null;

            return $chosen ?? Campaign::query()->active()->latest('id')->get()->first(fn (Campaign $c) => $c->isOpen());
        } catch (\Throwable) {
            return null;
        }
    }

    public static function response(Request $request): mixed
    {
        $campaign = self::campaign();

        return $campaign ? app(DonationController::class)->page($request, $campaign, url('/wsparcie')) : null;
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
