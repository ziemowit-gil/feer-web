<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Strony techniczne: Strony CMS, które moduł zakłada na własne potrzeby (np. treść strony zbiórki i strony po płatności
 * w module „Zbiórki online”). W drzewie Stron nie mieszają się ze stronami serwisu, tylko trafiają do grupy
 * „Strony techniczne”, podzielonej według modułu.
 * Moduł rejestruje dostawcę: TechnicalPages::extend(fn () => ['label' => 'Zbiórki online', 'ids' => [12, 13]]).
 */
final class TechnicalPages
{
    /** @var list<callable> */
    private static array $providers = [];

    public static function extend(callable $provider): void
    {
        self::$providers[] = $provider;
    }

    public static function flush(): void
    {
        self::$providers = [];
    }

    /** @return list<array{label: string, ids: list<int>}> */
    public static function groups(): array
    {
        $out = [];
        foreach (self::$providers as $provider) {
            $g = rescue(fn () => $provider(), null, false);
            if (! is_array($g) || empty($g['ids'])) {
                continue;
            }
            // Ten sam moduł zarejestrowany drugi raz (np. ponowne uruchomienie dostawcy) — jedna grupa.
            $label = (string) ($g['label'] ?? 'Moduł');
            $out[$label] = ['label' => $label, 'ids' => array_values(array_unique(array_merge($out[$label]['ids'] ?? [], array_map('intval', (array) $g['ids']))))];
        }

        return array_values($out);
    }

    /** @return list<int> */
    public static function ids(): array
    {
        return array_values(array_unique(array_merge([], ...array_column(self::groups(), 'ids'))));
    }
}
