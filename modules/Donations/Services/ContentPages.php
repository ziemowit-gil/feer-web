<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use App\Models\Page;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Models\ContentPage;

/**
 * Treść stron modułu z edytora blokowego. Właściciel: `campaign:{id}`, `thanks` (strona po płatności),
 * `manage` (samoobsługa wpłat cyklicznych). Dla każdego języka osobna, nieopublikowana Strona CMS
 * (systemowa, poza menu i mapą strony) — edytor blokowy działa na niej bez zmian, a moduł pokazuje jej treść.
 */
final class ContentPages
{
    public const STATIC_OWNERS = ['thanks' => 'Strona po płatności', 'manage' => 'Zarządzanie wpłatami cyklicznymi'];

    public static function validOwner(string $owner): bool
    {
        return isset(self::STATIC_OWNERS[$owner]) || (preg_match('/^campaign:(\d+)$/', $owner, $m) && Campaign::query()->whereKey((int) $m[1])->exists());
    }

    public static function label(string $owner): string
    {
        if (preg_match('/^campaign:(\d+)$/', $owner, $m)) {
            return 'Zbiórka: ' . (Campaign::query()->find((int) $m[1])?->tr('title', 'pl') ?? '#' . $m[1]);
        }

        return self::STATIC_OWNERS[$owner] ?? $owner;
    }

    public static function page(string $owner, string $locale): ?Page
    {
        if (! Schema::hasTable('dn_content_pages')) {
            return null;
        }
        $row = ContentPage::query()->with('page')->where('owner_key', $owner)->where('locale', $locale)->first();

        return $row?->page;
    }

    /** Strona do edycji — zakładana przy pierwszym wejściu. */
    public static function ensure(string $owner, string $locale): Page
    {
        if ($page = self::page($owner, $locale)) {
            return $page;
        }
        $langLabel = config('donations.locales.' . $locale, $locale);
        $attributes = [
            'title' => '[Zbiórki online] ' . self::label($owner) . ' — ' . $langLabel,
            'slug' => 'zbiorki-online-' . Str::slug(str_replace(':', '-', $owner)) . '-' . $locale . '-' . Str::lower(Str::random(5)),
            'is_published' => false,
            'show_in_menu' => false,
            'hide_in_menu' => true,
            'hide_in_sitemap' => true,
            'is_system' => true,
            'meta_description' => 'Treść strony modułu Darowizny i zbiórki (wyświetlana przez moduł, nie pod własnym adresem).',
            'blocks' => [],
            'content' => '',
            'created_by' => auth()->id(),
        ];
        // Instalacje mają różne wersje tabeli `pages` — zapisujemy tylko istniejące kolumny (tytuł i adres są zawsze).
        $columns = Schema::getColumnListing((new Page())->getTable());
        $page = Page::query()->create(array_intersect_key($attributes, array_flip($columns)));
        ContentPage::query()->updateOrCreate(['owner_key' => $owner, 'locale' => $locale], ['page_id' => $page->id]);

        return $page;
    }

    /** HTML bloków w języku formularza (brak wersji → polska), z wstawkami; null = brak treści. */
    public static function html(string $owner, ?string $locale = null): ?string
    {
        $locale ??= Locale::current();
        foreach (array_unique([$locale, 'pl']) as $l) {
            $page = self::page($owner, $l);
            $content = (string) ($page?->content ?? '');
            if (trim(strip_tags($content, '<img><iframe><video><audio><svg><hr>')) !== '') {
                return class_exists(\App\Support\ShortcodeParser::class) ? \App\Support\ShortcodeParser::render($content) : $content;
            }
        }

        return null;
    }

    /** @return array<string, bool> język => czy ma treść */
    public static function status(string $owner): array
    {
        $out = [];
        foreach (array_keys(Locale::enabled()) as $l) {
            $page = self::page($owner, $l);
            $out[$l] = $page !== null && trim(strip_tags((string) $page->content, '<img><iframe><video><audio><svg><hr>')) !== '';
        }

        return $out;
    }

    public static function forgetCampaign(Campaign $campaign): void
    {
        $remove = fn () => ContentPage::query()->where('owner_key', 'campaign:' . $campaign->id)->get()->each(function (ContentPage $row): void {
            if ($row->page && array_key_exists('is_system', $row->page->getAttributes())) {
                $row->page->forceFill(['is_system' => false])->save();
            }
            $row->page?->delete();
            $row->delete();
        });
        // Strony techniczne są chronione przed usunięciem w panelu — moduł usuwa je sam, razem z kampanią.
        method_exists(\App\Support\TechnicalPages::class, 'withoutProtection')
            ? \App\Support\TechnicalPages::withoutProtection($remove) : $remove();
    }
}
