<?php

declare(strict_types=1);

namespace Modules\Donations\Support;

use Illuminate\Http\Request;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Services\Locale;
use Modules\Donations\Services\Money;
use Modules\Donations\Services\Settings;
use Modules\Donations\Services\Texts;
use Modules\Donations\Services\Themes;

/** Pasek zbiórki: tytuł, postęp, przycisk „Wesprzyj”. Ustawienia: bar_enabled, bar_position, bar_scope, bar_campaign_id. */
final class CampaignBar
{
    public const POSITIONS = [
        'top' => 'Na górze strony, pod nagłówkiem',
        'bottom' => 'Na dole strony, nad stopką',
        'sticky' => 'Przyklejony u dołu ekranu (z przyciskiem zamknięcia)',
    ];

    public const SCOPES = ['home' => 'Tylko na stronie głównej', 'all' => 'Na wszystkich stronach serwisu'];

    public static function position(): string
    {
        $p = (string) Settings::get('bar_position', 'top');

        return isset(self::POSITIONS[$p]) ? $p : 'top';
    }

    public static function campaign(): ?Campaign
    {
        $id = (int) Settings::get('bar_campaign_id');
        $campaign = $id ? Campaign::query()->find($id) : ModuleBlocks::campaign();

        return $campaign && $campaign->isOpen() ? $campaign : null;
    }

    public static function html(Request $request): ?string
    {
        if (! Settings::get('bar_enabled')) {
            return null;
        }
        $isHome = $request->routeIs('home') || $request->path() === '/';
        if (Settings::get('bar_scope', 'home') !== 'all' && ! $isHome) {
            return null;
        }
        $campaign = self::campaign();
        if (! $campaign) {
            return null;
        }
        $locale = Locale::current();
        $position = self::position();

        return view('donations::public.campaign-bar', [
            'campaign' => $campaign,
            'locale' => $locale,
            'position' => $position,
            'title' => $campaign->tr('title', $locale),
            'raised' => Money::format($campaign->raised_amount, $campaign->currency),
            'goal' => $campaign->isGoal() ? Money::format((int) $campaign->goal_amount, $campaign->currency) : null,
            'percent' => $campaign->progressPercent(),
            'url' => route('donations.show', $campaign),
            't' => fn (string $k, array $r = []) => Texts::get($k, $r, $locale),
            'theme' => Themes::style(Themes::resolve($campaign)),
        ])->render();
    }
}
