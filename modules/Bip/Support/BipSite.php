<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use App\Models\SiteSetting;

/**
 * Witryna, której BIP pokazujemy: gdy witryna ma w sieci osobną witrynę BIP, adresy /bip… pokazują jej BIP
 * (jak App\Http\Controllers\Bip\BipController::useBipSite()).
 */
final class BipSite
{
    public static function use(): SiteSetting
    {
        $settings = SiteSetting::current();
        $bipSite = $settings->bipSite();

        if (! $bipSite || $bipSite->is($settings)) {
            return $settings;
        }

        app()->instance(SiteSetting::CURRENT_SITE_BINDING, $bipSite);
        request()->attributes->set('bip_mounted', true);

        return $bipSite;
    }

    public static function isExternal(SiteSetting $settings): bool
    {
        return ($settings->bip_mode ?? 'internal') === 'external';
    }
}
