<?php

declare(strict_types=1);

namespace Modules\TechnicalPages\Support;

/**
 * Moduł „Strony techniczne” (technical_pages) — rejestr i ochrona.
 * Rdzeń woła go przez App\Support\TechnicalPages (cienka fasada, bezczynna bez modułu).
 *
 * Strony techniczne: Strony CMS, które moduł zakłada na własne potrzeby (np. treść strony zbiórki i strony po płatności
 * w module „Zbiórki online”). W drzewie Stron nie mieszają się ze stronami serwisu, tylko trafiają do grupy
 * „Strony techniczne”, podzielonej według modułu.
 * Moduł rejestruje dostawcę: App\Support\TechnicalPages::extend(fn () => ['label' => 'Zbiórki online', 'ids' => [12, 13]]).
 */
final class Registry
{
    /** @var list<callable> */
    private static array $providers = [];

    /** Dyspozytor zdarzeń, w którym zarejestrowano ochronę (nowa instancja aplikacji = nowa rejestracja). */
    private static ?int $guardedFor = null;

    private static bool $bypass = false;

    /** Ustawienia strony technicznej, których nie zmienia się w panelu (treść i bloki — tak, w edytorze blokowym). */
    public const LOCKED_ATTRIBUTES = ['title', 'nav_title', 'slug', 'parent_id', 'project_id', 'type', 'site_id', 'is_global',
        'show_in_menu', 'hide_in_menu', 'hide_in_sitemap', 'access_mode', 'publish_at', 'is_featured', 'is_archived', 'is_system', 'is_locked'];

    public static function extend(callable $provider): void
    {
        self::$providers[] = $provider;
    }

    public static function isTechnical(mixed $pageOrId): bool
    {
        $id = is_object($pageOrId) ? ($pageOrId->id ?? null) : $pageOrId;

        return $id !== null && in_array((int) $id, self::ids(), true);
    }

    /** Zmiany wykonywane przez sam moduł (np. usunięcie stron kampanii razem z kampanią) — bez blokady. */
    public static function withoutProtection(callable $callback): mixed
    {
        $previous = self::$bypass;
        self::$bypass = true;
        try {
            return $callback();
        } finally {
            self::$bypass = $previous;
        }
    }

    /**
     * Ochrona stron technicznych: nie da się ich opublikować, zmienić ustawień (tytuł, adres, miejsce w drzewie, menu)
     * ani usunąć — ani z formularza strony, ani z karty w drzewie, ani z edytora blokowego. Treść (bloki) zostaje
     * edytowalna, bo tak moduł z nich korzysta.
     */
    /** Czy moduł „Strony techniczne” jest aktywny (System → Moduły). */
    public static function active(): bool
    {
        return (bool) rescue(fn () => app(\App\Modules\ModuleManager::class)->isActive('technical_pages'), false, false);
    }

    public static function guard(): void
    {
        $dispatcher = class_exists(\App\Models\Page::class) ? \App\Models\Page::getEventDispatcher() : null;
        if (! $dispatcher || self::$guardedFor === spl_object_id($dispatcher)) {
            return;
        }
        self::$guardedFor = spl_object_id($dispatcher);
        \App\Models\Page::saving(function ($page): void {
            if (self::$bypass || ! $page->exists || ! self::isTechnical($page)) {
                return;
            }
            if ($page->isDirty('is_published') && $page->is_published) {
                self::deny('Strony technicznej nie można opublikować. Moduł pokazuje jej treść sam, na swoich stronach.');
            }
            $changed = array_values(array_filter(self::LOCKED_ATTRIBUTES, fn ($a) => array_key_exists($a, $page->getAttributes()) && $page->isDirty($a)));
            if ($changed !== []) {
                self::deny('To strona techniczna modułu: jej ustawień (tytuł, adres, miejsce w drzewie, menu) nie zmienia się. Treść edytujesz w edytorze blokowym.');
            }
        });
        \App\Models\Page::deleting(function ($page): void {
            if (! self::$bypass && self::isTechnical($page)) {
                self::deny('Strony technicznej nie można usunąć. Moduł usuwa ją sam, razem z kampanią.');
            }
        });
    }

    private static function deny(string $message): never
    {
        $request = app()->bound('request') ? request() : null;
        // Żądanie z panelu: wracamy z komunikatem (albo 422 dla zapisu z edytora); w konsoli — wyjątek.
        if ($request && ($request->hasSession() || $request->expectsJson())) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException($request->expectsJson()
                ? response()->json(['message' => $message, 'errors' => ['page' => [$message]]], 422)
                : back()->with('error', $message)->withInput());
        }
        throw new \RuntimeException($message);
    }

    public static function flush(): void
    {
        self::$providers = [];
    }

    /** @return list<array{label: string, ids: list<int>}> */
    public static function groups(): array
    {
        if (! self::active()) {
            return []; // moduł wyłączony: brak grupy, zakładki i ochrony — strony wracają do zwykłego drzewa
        }
        self::guard();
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
