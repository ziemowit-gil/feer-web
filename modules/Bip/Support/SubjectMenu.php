<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use App\Models\BipDocument;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Bip\Models\BipCategory;

/**
 * Menu przedmiotowe BIP. Domyślne drzewo odpowiada rozporządzeniu MSWiA z 18 stycznia 2007 r. w sprawie
 * Biuletynu Informacji Publicznej (§ 9: menu przedmiotowe) i art. 6 ustawy o dostępie do informacji publicznej.
 * Zakładane przy pierwszym użyciu na witrynie; potem redakcja zmienia je w panelu (Działy BIP).
 */
final class SubjectMenu
{
    /**
     * Domyślne działy: nazwa => [klucz dawnej kategorii, wymagany, poddziały].
     *
     * @var array<string, array{0: ?string, 1: bool, 2: array<string, array{0: ?string, 1: bool}>}>
     */
    public const DEFAULTS = [
        'Status prawny' => ['subject_status', true, []],
        'Organizacja' => [null, true, [
            'Struktura organizacyjna' => ['subject_structure', true],
            'Organy i osoby sprawujące funkcje' => ['subject_persons', true],
        ]],
        'Przedmiot działalności i kompetencje' => ['subject_scope', true, []],
        'Majątek' => [null, true, [
            'Majątek i nieruchomości' => ['property', true],
            'Działania ze środków publicznych' => ['public_projects', false],
        ]],
        'Sposób załatwiania spraw' => [null, true, [
            'Tryb działania i obsługa spraw' => ['operations', true],
            'Dokumenty urzędowe' => ['official_docs', true],
        ]],
        'Rejestry i ewidencje' => ['registers', false, []],
        'Zamówienia publiczne' => ['procurement', false, []],
        'Finanse' => [null, true, [
            'Sprawozdania finansowe i budżet' => ['finance', true],
        ]],
        'Inne informacje' => ['other', false, []],
    ];

    public static function available(): bool
    {
        return BipSchema::hasTable('bip_categories') && BipSchema::document('bip_category_id');
    }

    /** Zakłada domyślne drzewo na bieżącej witrynie, jeśli nie ma żadnego działu. */
    public static function ensureDefaults(): void
    {
        if (! self::available() || BipCategory::forCurrentSite()->exists()) {
            return;
        }

        $order = 0;
        foreach (self::DEFAULTS as $name => [$key, $required, $children]) {
            $parent = BipCategory::create(['name' => $name, 'slug' => Str::slug($name), 'key' => $key, 'is_required' => $required, 'order' => $order += 10]);
            $childOrder = 0;
            foreach ($children as $childName => [$childKey, $childRequired]) {
                BipCategory::create(['parent_id' => $parent->id, 'name' => $childName, 'slug' => Str::slug($childName), 'key' => $childKey, 'is_required' => $childRequired, 'order' => $childOrder += 10]);
            }
        }

        self::assignLegacyDocuments();
    }

    /** Dokumenty bez działu dostają dział o kluczu ich dawnej kategorii. */
    public static function assignLegacyDocuments(): void
    {
        $byKey = BipCategory::forCurrentSite()->whereNotNull('key')->pluck('id', 'key');
        foreach ($byKey as $key => $id) {
            BipDocument::withTrashed()->forCurrentSite()->whereNull('bip_category_id')->where('category', $key)
                ->update(['bip_category_id' => $id]);
        }
    }

    /** Wszystkie działy witryny jako drzewo (korzenie z załadowanymi `children`). */
    public static function tree(): Collection
    {
        if (! self::available()) {
            return collect();
        }
        self::ensureDefaults();
        $all = BipCategory::forCurrentSite()->orderBy('order')->orderBy('name')->get();
        $byParent = $all->groupBy(fn ($c) => (int) $c->parent_id);
        $attach = function (BipCategory $node) use (&$attach, $byParent) {
            $node->setRelation('children', ($byParent[$node->id] ?? collect())->each($attach)->values());
        };
        $roots = ($byParent[0] ?? collect())->values();
        $roots->each($attach);

        return $roots;
    }

    /** Lista do pola wyboru: [id => „— Poddział”]. @return array<int, string> */
    public static function options(): array
    {
        $out = [];
        $walk = function (Collection $nodes, int $depth) use (&$walk, &$out) {
            foreach ($nodes as $node) {
                $out[$node->id] = str_repeat('— ', $depth).$node->name;
                $walk($node->children, $depth + 1);
            }
        };
        $walk(self::tree(), 0);

        return $out;
    }

    /** Liczba opublikowanych dokumentów w dziale wraz z poddziałami. */
    public static function counts(): array
    {
        if (! self::available()) {
            return [];
        }

        return BipDocument::published()->forCurrentSite()->whereNotNull('bip_category_id')
            ->selectRaw('bip_category_id, count(*) as n')->groupBy('bip_category_id')->pluck('n', 'bip_category_id')
            ->map(fn ($n) => (int) $n)->all();
    }

    public static function siteHasMenu(?SiteSetting $site = null): bool
    {
        return self::available();
    }
}
