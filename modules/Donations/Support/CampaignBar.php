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
        'hero' => 'Pod banerem na stronie głównej, duża sekcja (na innych stronach na dole)',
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

    /** Czy zalogowana osoba może ustawiać pasek ze strony (rola z uprawnieniem do ustawień modułu). */
    public static function canEdit(Request $request): bool
    {
        return \Modules\Donations\Services\ModuleAccess::can($request->user(), 'settings.manage');
    }

    /** @return array{bar: ?string, admin: ?string} pasek (w wybranym miejscu) i panel ustawień (zawsze na górze) */
    public static function parts(Request $request): array
    {
        $isHome = $request->routeIs('home') || $request->path() === '/';
        $bar = null;
        if (Settings::get('bar_enabled') && (Settings::get('bar_scope', 'home') === 'all' || $isHome) && ($campaign = self::campaign())) {
            $bar = self::render($campaign);
        }

        return ['bar' => $bar, 'admin' => $isHome && self::canEdit($request) ? self::adminPanel() : null];
    }

    /** Pasek i panel razem (do testów i szablonów). */
    public static function html(Request $request): ?string
    {
        $p = self::parts($request);

        return ($p['bar'] ?? '') . ($p['admin'] ?? '') ?: null;
    }

    public static function render(Campaign $campaign): string
    {
        $locale = Locale::current();

        return view(\Modules\Donations\Services\Layouts::view('campaign-bar'), [
            'campaign' => $campaign,
            'locale' => $locale,
            'position' => self::position(),
            'big' => in_array(self::position(), ['hero', 'bottom'], true),
            'title' => $campaign->tr('title', $locale),
            'raised' => Money::format($campaign->raised_amount, $campaign->currency),
            'goal' => $campaign->isGoal() ? Money::format((int) $campaign->goal_amount, $campaign->currency) : null,
            'lead' => \Illuminate\Support\Str::limit((string) $campaign->tr('lead', $locale), 160),
            'raisedText' => ! $campaign->isGoal() && $campaign->show_donors_count && $campaign->raised_amount > 0
                ? Texts::get('campaign.raised_nogoal', ['raised' => Money::format($campaign->raised_amount, $campaign->currency)], $locale) : null,
            'percent' => $campaign->progressPercent(),
            'url' => route('donations.show', $campaign),
            't' => fn (string $k, array $r = []) => Texts::get($k, $r, $locale),
            'theme' => Themes::style(Themes::resolve($campaign)),
        ])->render();
    }

    /** Panel ustawień paska na stronie głównej (tylko dla uprawnionych, nigdy dla gości). */
    public static function adminPanel(): string
    {
        $panel = view('donations::public.campaign-bar-admin', [
            'settings' => Settings::all(),
            'campaigns' => Campaign::query()->where('status', 'active')->latest('id')->get(),
            'current' => self::campaign(),
        ])->render();

        // Jeden przycisk na stronie głównej: „Edytuj pasek darowizn”, ustawienia paska w jego menu.
        return view('donations::public._edit', ['links' => [], 'label' => 'pasek darowizn', 'panel' => $panel, 'buttonLabel' => 'Edytuj pasek darowizn'])->render();
    }
}
