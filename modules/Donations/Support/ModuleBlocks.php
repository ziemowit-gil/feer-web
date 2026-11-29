<?php

declare(strict_types=1);

namespace Modules\Donations\Support;

use Illuminate\Support\Facades\Schema;
use Modules\Donations\Http\Controllers\Public\DonationController;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Services\Layouts;
use Modules\Donations\Services\Locale;
use Modules\Donations\Services\Texts;
use Modules\Donations\Services\Themes;

/**
 * Bloki modułu w edytorze blokowym (gdy moduł jest aktywny). Każdy blok to wstawka:
 *   [zbiorka]            formularz wpłaty           [zbiorka-pasek]    pasek postępu
 *   [zbiorka-wplaty]     ostatnie wpłaty            [zbiorka-przelew]  przelew z kodem QR, BLIK na telefon
 *   [zbiorka-przycisk]   przycisk „Wesprzyj zbiórkę”
 * Z adresem kampanii po dwukropku (np. [zbiorka:kalendarz-2027]) albo bez — wtedy bieżąca strona zbiórki,
 * a poza nią zbiórka dla /wsparcie albo najnowsza aktywna. W edytorze są gotowe jako wzorce „Zbiórki online”.
 */
final class ModuleBlocks
{
    public const PATTERN = '~(?:<p\b[^>]*>\s*)?\[zbiorka(?:-(pasek|wplaty|przelew|przycisk|status|metody|moje-wplaty))?(?::([a-z0-9_-]{1,120}))?\](?:\s*</p>)?~i';
    public const DETECT = '~\[zbiorka(?:-(?:pasek|wplaty|przelew|przycisk|status|metody|moje-wplaty))?(?::[a-z0-9_-]{1,120})?\]~i';

    /** Wpłata, której stronę podziękowania renderujemy (blok [zbiorka-status]). */
    public static ?\Modules\Donations\Models\Payment $payment = null;

    /** Kampania strony, która jest właśnie renderowana (ustawiana przez stronę zbiórki). */
    public static ?Campaign $current = null;

    private const KIND_SECTION = ['' => 'form', 'pasek' => 'progress', 'wplaty' => 'ticker', 'przelew' => 'offline'];

    public static function register(): void
    {
        if (class_exists(\App\Support\ShortcodeParser::class) && method_exists(\App\Support\ShortcodeParser::class, 'extend')) {
            \App\Support\ShortcodeParser::extend(self::DETECT, fn (string $content) => self::render($content));
        }
        if (class_exists(\App\Support\BlockPatterns::class) && method_exists(\App\Support\BlockPatterns::class, 'extend')) {
            \App\Support\BlockPatterns::extend('zbiorki', 'Zbiórki online', fn () => self::patterns());
        }
    }

    public static function render(string $content): string
    {
        if (stripos($content, '[zbiorka') === false) {
            return $content;
        }

        return (string) preg_replace_callback(self::PATTERN, function (array $m): string {
            $kind = strtolower($m[1] ?? '');
            // Bloki niezależne od kampanii (strony płatności i samoobsługi).
            if (in_array($kind, ['status', 'metody', 'moje-wplaty'], true)) {
                return rescue(fn () => self::systemBlock($kind), '', false);
            }
            $campaign = self::campaign($m[2] ?? '');
            if (! $campaign) {
                return '';
            }

            return rescue(fn () => self::block(strtolower($m[1] ?? ''), $campaign), '', false);
        }, $content);
    }

    public static function campaign(string $slug = ''): ?Campaign
    {
        if (! Schema::hasTable('dn_campaigns')) {
            return null;
        }
        if ($slug !== '') {
            return Campaign::query()->where('slug', $slug)->where('status', '!=', 'draft')->first();
        }

        return self::$current ?? SupportPage::campaign()
            ?? Campaign::query()->active()->latest('id')->get()->first(fn (Campaign $c) => $c->isOpen());
    }

    public static function block(string $kind, Campaign $campaign): string
    {
        $data = app(DonationController::class)->pageData(request(), $campaign, null, false);
        $data += CampaignViewData::make($data);
        $locale = Locale::current();
        $onOwnPage = self::$current?->is($campaign) ?? false;
        $url = route('donations.show', $campaign);

        if ($kind === 'przycisk') {
            $inner = '<p><a class="dn-btn" href="' . e($url) . '">' . e(Texts::get('block.button', [], $locale)) . '</a></p>';
        } else {
            $section = self::KIND_SECTION[$kind] ?? 'form';
            if ($section === 'offline' && $data['bankAccounts']->isEmpty() && ! $campaign->blik_phone) {
                return '';
            }
            if ($section === 'ticker' && $data['ticker']->isEmpty()) {
                return '';
            }
            $inner = view(Layouts::section($section), $data)->render();
            if (! $onOwnPage && $section !== 'form') {
                $inner = '<p class="dn-block-title"><a href="' . e($url) . '">' . e($data['title']) . '</a></p>' . $inner;
            }
        }

        // Bez osobnego przycisku edycji przy bloku: stronę edytuje się jednym przyciskiem strony.

        $html = view('donations::public._style')->render()
            . Themes::style(Themes::resolve($campaign))
            . '<div class="dn dn-block dn-block--' . e($kind ?: 'formularz') . '" lang="' . e($locale) . '">' . $inner . '</div>';
        if ($kind === '') {
            $html .= view('donations::public._form-script')->render();
        }

        return $html;
    }

    /** Bloki stron płatności: status wpłaty, metody płatności, zarządzanie wpłatami cyklicznymi. */
    public static function systemBlock(string $kind): string
    {
        $locale = Locale::current();
        $t = fn (string $k, array $r = []) => Texts::get($k, $r, $locale);
        if ($kind === 'status') {
            $payment = self::$payment;
            if (! $payment) {
                return ''; // poza stroną po płatności nie ma czego pokazać
            }
            $inner = view(Layouts::section('status'), [
                'payment' => $payment, 'campaign' => $payment->campaign, 'locale' => $locale, 't' => $t,
                'amount' => \Modules\Donations\Services\Money::format($payment->amount, $payment->currency),
            ])->render();
        } elseif ($kind === 'metody') {
            $gateways = app(\Modules\Donations\Gateways\GatewayFactory::class)->enabled();
            if ($gateways === []) {
                return '';
            }
            $inner = '<ul class="dn-methods">' . collect($gateways)->map(fn ($cfg, $code) => '<li>' . e($t('form.gateway_' . $code)) . '</li>')->implode('') . '</ul>';
        } else {
            $inner = view('donations::public.sections.manage-form', ['t' => $t, 'locale' => $locale])->render();
        }

        return view('donations::public._style')->render() . Themes::style(Themes::resolve(self::$payment?->campaign))
            . '<div class="dn dn-block dn-block--' . e($kind) . '" lang="' . e($locale) . '">' . $inner . '</div>';
    }

    /** Wzorce do zakładki „Wzorce” edytora blokowego (grupa „Zbiórki online”). */
    public static function patterns(): array
    {
        $code = fn (string $c) => ['type' => 'shortcode', 'attrs' => ['code' => $c]];
        $items = [
            ['key' => 'zbiorka-formularz', 'title' => 'Formularz wpłaty', 'desc' => 'Formularz zbiórki z kwotami, metodą płatności i zgodami. Bez adresu: bieżąca zbiórka albo najnowsza aktywna.', 'blocks' => [$code('[zbiorka]')]],
            ['key' => 'zbiorka-pasek', 'title' => 'Pasek postępu zbiórki', 'desc' => 'Zebrana kwota, cel, liczba darczyńców i data końca.', 'blocks' => [$code('[zbiorka-pasek]')]],
            ['key' => 'zbiorka-wplaty', 'title' => 'Ostatnie wpłaty', 'desc' => 'Lista ostatnich wpłat (tylko osoby, które się zgodziły).', 'blocks' => [$code('[zbiorka-wplaty]')]],
            ['key' => 'zbiorka-przelew', 'title' => 'Przelew z kodem QR i BLIK na telefon', 'desc' => 'Numer konta z przyciskiem kopiowania i kodem QR.', 'blocks' => [$code('[zbiorka-przelew]')]],
            ['key' => 'zbiorka-przycisk', 'title' => 'Przycisk „Wesprzyj zbiórkę”', 'desc' => 'Przycisk prowadzący do strony zbiórki.', 'blocks' => [$code('[zbiorka-przycisk]')]],
            ['key' => 'zbiorka-status', 'title' => 'Status wpłaty (strona po płatności)', 'desc' => 'Komunikat „Dziękujemy” / „Czekamy na potwierdzenie” / „Płatność nieudana”. Wstaw w treść strony po płatności, żeby ustawić go w innym miejscu niż domyślnie.', 'blocks' => [$code('[zbiorka-status]')]],
            ['key' => 'zbiorka-metody', 'title' => 'Metody płatności', 'desc' => 'Lista włączonych operatorów płatności (BLIK, przelew, karta).', 'blocks' => [$code('[zbiorka-metody]')]],
            ['key' => 'zbiorka-moje-wplaty', 'title' => 'Zarządzanie wpłatami cyklicznymi', 'desc' => 'Formularz „Podaj e-mail, wyślemy link” do anulowania lub zmiany wpłaty co miesiąc.', 'blocks' => [$code('[zbiorka-moje-wplaty]')]],
            ['key' => 'zbiorka-sekcja', 'title' => 'Sekcja zbiórki: pasek i przycisk', 'desc' => 'Nagłówek, pasek postępu i przycisk, np. na stronę główną albo do aktualności.', 'blocks' => [
                ['type' => 'heading', 'attrs' => ['text' => 'Wesprzyj naszą zbiórkę', 'level' => 2]],
                $code('[zbiorka-pasek]'), $code('[zbiorka-przycisk]'),
            ]],
        ];
        // Te same bloki dla każdej aktywnej kampanii z jej adresem.
        if (Schema::hasTable('dn_campaigns')) {
            foreach (Campaign::query()->whereIn('status', ['active'])->latest('id')->limit(10)->get() as $c) {
                $items[] = ['key' => 'zbiorka-formularz-' . $c->slug, 'title' => 'Formularz: ' . $c->tr('title', 'pl'), 'desc' => 'Formularz tej konkretnej zbiórki.', 'blocks' => [$code('[zbiorka:' . $c->slug . ']')]];
            }
        }

        return $items;
    }
}
