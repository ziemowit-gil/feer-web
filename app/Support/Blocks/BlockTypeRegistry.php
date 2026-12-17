<?php

namespace App\Support\Blocks;

use App\Support\Blocks\Types\AccordionBlock;
use App\Support\Blocks\Types\BookingBlock;
use App\Support\Blocks\Types\ChangesBlock;
use App\Support\Blocks\Types\ComparisonBlock;
use App\Support\Blocks\Types\CtaButtonsBlock;
use App\Support\Blocks\Types\EuFundingBlock;
use App\Support\Blocks\Types\FaqBlock;
use App\Support\Blocks\Types\FormEmbedBlock;
use App\Support\Blocks\Types\GdprClausesBlock;
use App\Support\Blocks\Types\InfoBoxBlock;
use App\Support\Blocks\Types\PricingBlock;
use App\Support\Blocks\Types\RecruitmentsBlock;
use App\Support\Blocks\Types\ScheduleBlock;
use App\Support\Blocks\Types\TendersBlock;
use App\Support\Blocks\Types\TestimonialBlock;
use App\Support\Blocks\Types\TileSetBlock;
use App\Support\Blocks\Types\TilesBlock;

/**
 * Rejestr typów bloków strukturalnych. BlockRenderer przyjmuje, czyści i renderuje każdy zarejestrowany typ,
 * edytor blokowy dostaje ich schematy (forEditor) i buduje z nich formularz, a zapis odrzuca blok z błędami (validate).
 * Moduł może dołożyć własny typ przez BlockTypeRegistry::register(Klasa::class) w swoim providerze.
 */
final class BlockTypeRegistry
{
    /** @var array<int, class-string<BlockType>> */
    private static array $classes = [
        TestimonialBlock::class,
        ComparisonBlock::class,
        ScheduleBlock::class,
        EuFundingBlock::class,
        FaqBlock::class,
        // Moduły z klasycznego edytora jako bloki (zamiast kreatora i shortcode'ów).
        CtaButtonsBlock::class,
        InfoBoxBlock::class,
        AccordionBlock::class,
        PricingBlock::class,
        TilesBlock::class,
        TileSetBlock::class,
        FormEmbedBlock::class,
        BookingBlock::class,
        GdprClausesBlock::class,
        RecruitmentsBlock::class,
        TendersBlock::class,
        // Landing modułu „Nowości i zmiany 2027” (lista z OfferDocumentChange, shortcode rozwijany przy wyświetlaniu).
        ChangesBlock::class,
    ];

    /** @var array<string, BlockType>|null */
    private static ?array $instances = null;

    /** @param  class-string<BlockType>  $class */
    public static function register(string $class): void
    {
        if (! in_array($class, self::$classes, true)) {
            self::$classes[] = $class;
            self::$instances = null;
        }
    }

    /** @return array<string, BlockType> */
    public static function all(): array
    {
        if (self::$instances === null) {
            self::$instances = [];
            foreach (self::$classes as $class) {
                $type = new $class;
                self::$instances[$type->key()] = $type;
            }
        }

        return self::$instances;
    }

    /** @return array<int, string> */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function get(string $key): ?BlockType
    {
        return self::all()[$key] ?? null;
    }

    /** @return array<string, array<string, mixed>> */
    public static function forEditor(): array
    {
        return array_map(fn (BlockType $t) => $t->toEditor(), self::all());
    }

    /**
     * Błędy bloków strukturalnych w drzewie przesłanym z edytora (także w kolumnach, zakładkach i ramkach).
     * Bloki ukryte też są sprawdzane — po odkryciu muszą być poprawne.
     *
     * @param  array<int, mixed>  $blocks
     * @return array<int, array{path: string, id: ?string, message: string}>
     */
    public static function validate(array $blocks, string $path = 'blocks'): array
    {
        $out = [];
        foreach (array_values($blocks) as $i => $block) {
            if (! is_array($block)) {
                continue;
            }
            $here = $path.'.'.$i;
            if ($type = self::get((string) ($block['type'] ?? ''))) {
                $attrs = $type->normalize(is_array($block['attrs'] ?? null) ? $block['attrs'] : []);
                foreach ($type->errors($attrs) as $message) {
                    $out[] = ['path' => $here, 'id' => isset($block['id']) && is_scalar($block['id']) ? (string) $block['id'] : null, 'message' => $message];
                }
            }
            if (is_array($block['inner'] ?? null)) {
                array_push($out, ...self::validate($block['inner'], $here.'.inner'));
            }
        }

        return $out;
    }
}
