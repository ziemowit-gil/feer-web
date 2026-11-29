<?php

declare(strict_types=1);

namespace Modules\Donations\Support;

use Illuminate\Support\ViewErrorBag;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Services\Money;
use Modules\Donations\Services\Texts;

/**
 * Zmienne widoków strony zbiórki i jej sekcji. Wspólne dla strony /wesprzyj/{slug}, /wsparcie
 * i bloków modułu wstawianych na inne strony (ModuleBlocks), żeby sekcja wyglądała wszędzie tak samo.
 */
final class CampaignViewData
{
    /** @param array $data dane z DonationController::pageData() */
    public static function make(array $data): array
    {
        /** @var Campaign $campaign */
        $campaign = $data['campaign'];
        $locale = $data['locale'];
        $features = $data['features'];
        $gateways = $data['gateways'];
        $errors = session()->get('errors') ?: new ViewErrorBag();
        if ($errors instanceof ViewErrorBag) {
            $errors = $errors->getBag('default');
        }

        $t = fn (string $k, array $r = []) => Texts::get($k, $r, $locale);
        $M = fn (int $v) => Money::format($v, $campaign->currency);
        $tiers = $campaign->impactTiers->map(fn ($tier) => [
            'id' => $tier->id, 'amount' => $tier->amount, 'label' => $M($tier->amount), 'frequency' => $tier->frequency,
            'description' => $features['impact'] ? $tier->tr('description', $locale) : '',
            'icon' => $features['impact'] ? $tier->icon : null, 'image' => $features['impact'] ? $tier->image_url : null,
        ])->values();
        $defaultTier = $campaign->impactTiers->firstWhere('is_default', true) ?? $campaign->impactTiers->first();

        $embedSrc = null;
        if ($campaign->payment_mode === 'embed' && $features['embed'] && $campaign->embed_code) {
            $candidate = preg_match('/src=["\']([^"\']+)["\']/i', $campaign->embed_code, $m) ? $m[1] : trim($campaign->embed_code);
            $host = parse_url($candidate, PHP_URL_HOST) ?: '';
            if (str_starts_with($candidate, 'https://') && ($host === 'wplacam.ngo.pl' || str_ends_with($host, '.wplacam.ngo.pl'))) {
                $embedSrc = $candidate;
            }
        }

        return [
            't' => $t,
            'M' => $M,
            'title' => $campaign->tr('title', $locale),
            'open' => $campaign->isOpen() || ($data['preview'] ?? false),
            'isWizard' => $features['wizard'],
            'tiers' => $tiers,
            'defaultFrequency' => old('frequency', $features['recurring'] && ($campaign->default_frequency === 'monthly' || ! $campaign->allow_one_time) ? 'monthly' : 'one_time'),
            'defaultTier' => $defaultTier,
            'defaultAmount' => (int) old('amount', $defaultTier?->amount ?? 0),
            'gatewayDefault' => old('gateway', array_key_first($gateways)),
            'errorFields' => $errors->keys(),
            'fieldOrder' => ['frequency', 'amount', 'custom_amount', 'first_name', 'last_name', 'email', 'company', 'address', 'ship_name', 'ship_street', 'ship_postcode', 'ship_city', 'gateway', 'blik_code', 'consent_terms'],
            // Atrybuty aria dla pola $f z podpowiedzią $hint i komunikatem błędu.
            'aria' => function (string $f, ?string $hint = null) use ($errors) {
                $ids = array_filter([$hint, $errors->has($f) ? 'err-' . $f : null]);

                return ($ids ? 'aria-describedby="' . implode(' ', $ids) . '"' : '') . ($errors->has($f) ? ' aria-invalid="true"' : '');
            },
            'err' => fn (string $f) => $errors->has($f) ? '<span class="dn-error" id="err-' . $f . '">' . e($errors->first($f)) . '</span>' : '',
            'embedSrc' => $embedSrc,
        ];
    }
}
