<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Illuminate\Support\Facades\Schema;
use Modules\Donations\Models\Campaign;

/**
 * Układy stron zbiórki i obsługa szablonów witryny.
 *
 * Układ = typ (kolumny, kolumna boczna z lewej, baner, jedna kolumna, minimalny) + kolejność sekcji w kolumnie
 * głównej i bocznej + sekcje ukryte. Kreator układów w panelu jest funkcją planu PRO (`layout_builder`);
 * bez niej każda strona ma układ standardowy. Zapisany układ działa dalej dla darczyńców także po wygaśnięciu
 * planu (allowsForDonors), żeby trwająca zbiórka nie zmieniła wyglądu.
 *
 * Szablony witryny: każdy widok modułu można nadpisać w `resources/views/templates/<szablon>/donations/…`
 * (np. `sections/form.blade.php`, `layout-render.blade.php`, `campaign.blade.php`, `thanks.blade.php`).
 */
final class Layouts
{
    public const SECTIONS = [
        'intro' => 'Tytuł, wstęp i zdjęcie',
        'progress' => 'Pasek postępu i licznik',
        'content' => 'Treść (bloki albo opis)',
        'ticker' => 'Ostatnie wpłaty',
        'form' => 'Formularz wpłaty',
        'offline' => 'Przelew i BLIK na telefon',
    ];

    public const TYPES = [
        'columns' => 'Dwie kolumny, formularz po prawej',
        'columns_left' => 'Dwie kolumny, formularz po lewej',
        'hero' => 'Baner z tytułem i paskiem postępu, pod nim dwie kolumny',
        'single' => 'Jedna kolumna',
        'minimal' => 'Minimalny (bez nagłówka i stopki serwisu, jedna kolumna)',
        'blocks' => 'Cała strona z bloków (jak strona CMS): formularz i pasek wstawiasz blokami',
    ];

    /** Gotowe układy do wyboru w kreatorze. */
    public const PRESETS = [
        'standard' => ['label' => 'Standardowy', 'type' => 'columns', 'main' => ['intro', 'progress', 'content', 'ticker'], 'side' => ['form', 'offline'], 'hidden' => []],
        'form_first' => ['label' => 'Najpierw formularz', 'type' => 'columns_left', 'main' => ['intro', 'progress', 'content', 'ticker'], 'side' => ['form', 'offline'], 'hidden' => []],
        'hero' => ['label' => 'Z banerem', 'type' => 'hero', 'main' => ['intro', 'progress', 'content', 'ticker'], 'side' => ['form', 'offline'], 'hidden' => []],
        'story' => ['label' => 'Historia, potem wpłata', 'type' => 'single', 'main' => ['intro', 'content', 'progress', 'form', 'offline', 'ticker'], 'side' => [], 'hidden' => []],
        'quick' => ['label' => 'Szybka wpłata', 'type' => 'single', 'main' => ['intro', 'form', 'offline'], 'side' => [], 'hidden' => ['progress', 'content', 'ticker']],
        'kiosk' => ['label' => 'Minimalny (kiosk, link z kampanii)', 'type' => 'minimal', 'main' => ['intro', 'progress', 'form'], 'side' => [], 'hidden' => ['content', 'ticker', 'offline']],
        'blocks' => ['label' => 'Cała strona z bloków', 'type' => 'blocks', 'main' => ['intro', 'content'], 'side' => [], 'hidden' => ['progress', 'ticker', 'form', 'offline']],
    ];

    public static function standard(): array
    {
        $p = self::PRESETS['standard'];

        return ['type' => $p['type'], 'main' => $p['main'], 'side' => $p['side'], 'hidden' => $p['hidden']];
    }

    /** Porządkuje układ z formularza: znane sekcje, każda raz; brakujące trafiają na koniec kolumny głównej. */
    public static function normalize(mixed $config): array
    {
        if (is_string($config)) {
            $config = json_decode($config, true);
        }
        if (! is_array($config)) {
            return self::standard();
        }
        $type = array_key_exists($config['type'] ?? '', self::TYPES) ? $config['type'] : 'columns';
        $seen = [];
        $pick = function ($list) use (&$seen): array {
            $out = [];
            foreach ((array) $list as $s) {
                if (is_string($s) && isset(self::SECTIONS[$s]) && ! isset($seen[$s])) {
                    $seen[$s] = true;
                    $out[] = $s;
                }
            }

            return $out;
        };
        $main = $pick($config['main'] ?? []);
        $side = $pick($config['side'] ?? []);
        // Ukryte sekcje zostają na swoim miejscu w kolumnie (po ponownym pokazaniu wracają tam, gdzie były).
        $hidden = array_values(array_unique(array_filter((array) ($config['hidden'] ?? []), fn ($s) => is_string($s) && isset(self::SECTIONS[$s]))));
        foreach (array_keys(self::SECTIONS) as $s) {
            if (! isset($seen[$s])) {
                $main[] = $s;
            }
        }
        if (in_array($type, ['single', 'minimal', 'blocks'], true)) {
            $main = array_merge($main, $side);
            $side = [];
        }
        // Formularz można ukryć tylko w układzie z bloków (wtedy wstawia się go blokiem „Formularz wpłaty”).
        if ($type !== 'blocks' && in_array('form', $hidden, true)) {
            $hidden = array_values(array_diff($hidden, ['form']));
        }

        return ['type' => $type, 'main' => array_values($main), 'side' => array_values($side), 'hidden' => array_values($hidden)];
    }

    public static function builderEnabled(): bool
    {
        return app(DonationLicenseService::class)->allows('layout_builder');
    }

    /** Układ dla strony darczyńcy: kampanii → domyślny z ustawień → standardowy. */
    public static function resolve(?Campaign $campaign = null): array
    {
        if (! app(DonationLicenseService::class)->allowsForDonors('layout_builder')) {
            return self::standard();
        }
        $own = $campaign && Schema::hasColumn('dn_campaigns', 'layout_config') ? $campaign->layout_config : null;

        return self::normalize($own ?: (Settings::get('layout_default') ?: self::standard()));
    }

    /** Sekcje do pokazania w danej kolumnie (bez ukrytych). */
    public static function visible(array $layout, string $column): array
    {
        return array_values(array_diff($layout[$column] ?? [], $layout['hidden'] ?? []));
    }

    public static function master(array $layout): string
    {
        $tpl = Themes::siteTemplate();
        if (view()->exists("templates.$tpl.donations.layout")) {
            return "templates.$tpl.donations.layout";
        }

        return $layout['type'] === 'minimal' && view()->exists('layouts.minimal') ? 'layouts.minimal' : 'layouts.site';
    }

    /** Widok modułu z możliwością nadpisania w szablonie witryny. */
    public static function view(string $name): string
    {
        $tpl = Themes::siteTemplate();
        $override = 'templates.' . $tpl . '.donations.' . str_replace('/', '.', $name);

        return view()->exists($override) ? $override : 'donations::public.' . str_replace('/', '.', $name);
    }

    public static function section(string $name): string
    {
        return self::view('sections/' . $name);
    }
}
