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
        // Strony modułu (treść zbiórek, strona po płatności, samoobsługa) w grupie „Strony techniczne” w Stronach.
        if (class_exists(\App\Support\TechnicalPages::class)) {
            \App\Support\TechnicalPages::extend(fn () => [
                'label' => 'Zbiórki online',
                'ids' => Schema::hasTable('dn_content_pages') ? \Modules\Donations\Models\ContentPage::query()->pluck('page_id')->all() : [],
            ]);
        }
        // Osobne bloki „Zbiórki online” w panelu „Wstaw” edytora blokowego.
        if (class_exists(\App\Support\EditorBlocks::class)) {
            \App\Support\EditorBlocks::extend(fn ($record) => self::editorBlocks($record));
        }
    }

    /** Właściciel strony modułu (campaign:ID, thanks, manage) dla Strony z edytora; null = zwykła strona. */
    public static function ownerOf(mixed $pageOrId): ?string
    {
        $id = is_object($pageOrId) ? ($pageOrId->id ?? null) : $pageOrId;
        if (! $id || ! Schema::hasTable('dn_content_pages')) {
            return null;
        }

        return \Modules\Donations\Models\ContentPage::query()->where('page_id', (int) $id)->value('owner_key');
    }

    /** Grupa bloków dla EditorBlocks: na stronach modułu na górze i z blokami pasującymi do strony. */
    public static function editorBlocks(mixed $record): ?array
    {
        $owner = $record instanceof \App\Models\Page ? self::ownerOf($record) : null;
        $all = [
            'formularz' => ['Formularz wpłaty', 'hand-holding-heart', 'Kwoty, metoda płatności i zgody. Na stronie zbiórki: ta zbiórka; gdzie indziej: zbiórka z /wsparcie albo najnowsza aktywna.', '[zbiorka]', ['wpłata', 'darowizna', 'formularz', 'zbiórka']],
            'pasek' => ['Pasek postępu', 'chart-simple', 'Zebrana kwota, cel, liczba darczyńców i data końca.', '[zbiorka-pasek]', ['postęp', 'cel', 'kwota', 'zebrano']],
            'wplaty' => ['Ostatnie wpłaty', 'list-ul', 'Ostatnie wpłaty osób, które się na to zgodziły.', '[zbiorka-wplaty]', ['wpłaty', 'darczyńcy', 'lista']],
            'przelew' => ['Przelew i kod QR', 'qrcode', 'Numer konta z przyciskiem kopiowania i kod QR do przelewu z telefonu.', '[zbiorka-przelew]', ['przelew', 'konto', 'qr', 'blik']],
            'przycisk' => ['Przycisk „Wesprzyj”', 'hand-pointer', 'Przycisk prowadzący do strony zbiórki.', '[zbiorka-przycisk]', ['przycisk', 'wesprzyj', 'cta']],
            'status' => ['Status wpłaty', 'circle-check', 'Komunikat „Dziękujemy”, „Czekamy na potwierdzenie” albo „Płatność nieudana”. Działa na stronie po płatności; wstawiony zastępuje domyślny komunikat.', '[zbiorka-status]', ['status', 'podziękowanie', 'płatność']],
            'metody' => ['Metody płatności', 'credit-card', 'Lista włączonych operatorów płatności.', '[zbiorka-metody]', ['metody', 'blik', 'karta', 'operator']],
            'moje' => ['Wpłaty cykliczne: link do zarządzania', 'envelope', 'Formularz „podaj e-mail, wyślemy link” do zmiany lub anulowania wpłaty co miesiąc.', '[zbiorka-moje-wplaty]', ['cykliczne', 'co miesiąc', 'anuluj', 'samoobsługa']],
        ];
        // Kolejność według strony: po płatności najpierw status, w samoobsłudze formularz linku.
        $order = match (true) {
            $owner === 'thanks' => ['status', 'przycisk', 'pasek', 'metody', 'moje', 'przelew', 'wplaty', 'formularz'],
            $owner === 'manage' => ['moje', 'metody', 'przycisk', 'pasek', 'przelew', 'wplaty', 'formularz', 'status'],
            default => ['formularz', 'pasek', 'przycisk', 'przelew', 'wplaty', 'metody', 'moje', 'status'],
        };
        $items = [];
        foreach ($order as $k) {
            [$title, $icon, $desc, $code, $kw] = $all[$k];
            $items[] = ['key' => $k, 'title' => $title, 'icon' => $icon, 'desc' => $desc, 'code' => $code, 'keywords' => $kw];
        }

        return [
            'key' => 'zbiorki', 'label' => 'Zbiórki online', 'first' => $owner !== null, 'items' => $items,
            'kind' => ['re' => '^\\[zbiorka', 'label' => 'Zbiórka online', 'icon' => 'hand-holding-heart', 'where' => 'module Zbiórki online (kampania, teksty, bramki)',
                'empty' => 'Blok nic nie pokazuje: nie ma aktywnej zbiórki przyjmującej wpłaty (albo wskazany adres zbiórki nie istnieje).'],
        ];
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

        if (! self::$current && ($owner = self::ownerOf(request()->input('page_id'))) && str_starts_with($owner, 'campaign:')) {
            $own = Campaign::query()->find((int) substr($owner, 9));
            if ($own) {
                return $own;
            }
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
            if (! $payment && request()->routeIs('admin.edytor-blokowy.shortcode')) {
                // Podgląd w edytorze: przykładowa udana wpłata (nie zapisujemy jej).
                $payment = new \Modules\Donations\Models\Payment(['amount' => 5000, 'currency' => 'PLN', 'status' => 'completed', 'donor_snapshot' => ['email' => 'darczynca@example.org']]);
                $payment->setRelation('campaign', self::campaign());
            }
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
            // Bloki zachęcające do wsparcia: gotowe sekcje z tekstem do podmiany, paskiem, przyciskiem i przelewem.
            ['key' => 'zbiorka-wesprzyj-nas', 'title' => 'Wesprzyj nas', 'desc' => 'Krótka zachęta: nagłówek, dwa zdania, pasek postępu zbiórki i przycisk „Wesprzyj”. Na stronę główną, do aktualności albo na koniec strony.', 'blocks' => [
                ['type' => 'heading', 'attrs' => ['text' => 'Wesprzyj nas', 'level' => 2]],
                ['type' => 'paragraph', 'attrs' => ['text' => 'Dzięki wpłatom możemy prowadzić zajęcia i pomagać osobom, z którymi pracujemy. Możesz wpłacić raz albo co miesiąc.']],
                $code('[zbiorka-pasek]'), $code('[zbiorka-przycisk]'),
            ]],
            ['key' => 'zbiorka-pomoz-nam-dzialac', 'title' => 'Pomóż nam działać', 'desc' => 'Dłuższa zachęta: na co idą wpłaty (lista do uzupełnienia), przycisk „Wesprzyj” i numer konta z kodem QR dla osób, które wolą przelew.', 'blocks' => [
                ['type' => 'heading', 'attrs' => ['text' => 'Pomóż nam działać', 'level' => 2]],
                ['type' => 'paragraph', 'attrs' => ['text' => 'Na co przeznaczamy wpłaty:']],
                ['type' => 'checklist', 'attrs' => ['title' => '', 'level' => 3, 'items' => ['Materiały i pomoce do zajęć', 'Dojazd do osób, które nie mogą przyjechać do nas', 'Szkolenia dla zespołu i wolontariuszy']]],
                $code('[zbiorka-przycisk]'),
                ['type' => 'paragraph', 'attrs' => ['text' => 'Wolisz zwykły przelew? Numer konta i kod QR do zeskanowania w aplikacji banku są poniżej.']],
                $code('[zbiorka-przelew]'),
            ]],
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
