<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Punkt zaczepienia rdzenia dla modułu „Strony techniczne” (modules/TechnicalPages, identyfikator technical_pages).
 * Inne moduły (np. „Darowizny i zbiórki”) zgłaszają tu swoje strony, a Strony w panelu pytają o nie przy drzewie,
 * liście i zakładce. Cała logika i ochrona są w module; gdy modułu nie ma albo jest wyłączony, ta klasa nic nie robi
 * (brak grupy, zakładki i ochrony — strony są zwykłymi szkicami).
 */
final class TechnicalPages
{
    private const IMPL = \Modules\TechnicalPages\Support\Registry::class;

    public const LOCKED_ATTRIBUTES = ['title', 'nav_title', 'slug', 'parent_id', 'project_id', 'type', 'site_id', 'is_global',
        'show_in_menu', 'hide_in_menu', 'hide_in_sitemap', 'access_mode', 'publish_at', 'is_featured', 'is_archived', 'is_system', 'is_locked'];

    private static function impl(): ?string
    {
        return class_exists(self::IMPL) ? self::IMPL : null;
    }

    public static function extend(callable $provider): void
    {
        if ($c = self::impl()) {
            $c::extend($provider);
        }
    }

    /** @return list<array{label: string, ids: list<int>}> */
    public static function groups(): array
    {
        return ($c = self::impl()) ? $c::groups() : [];
    }

    /** @return list<int> */
    public static function ids(): array
    {
        return ($c = self::impl()) ? $c::ids() : [];
    }

    public static function isTechnical(mixed $pageOrId): bool
    {
        return ($c = self::impl()) ? $c::isTechnical($pageOrId) : false;
    }

    public static function withoutProtection(callable $callback): mixed
    {
        return ($c = self::impl()) ? $c::withoutProtection($callback) : $callback();
    }

    public static function active(): bool
    {
        return ($c = self::impl()) ? $c::active() : false;
    }

    public static function flush(): void
    {
        if ($c = self::impl()) {
            $c::flush();
        }
    }
}
