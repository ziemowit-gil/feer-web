<?php

namespace App\Support\Blocks\Types;

use App\Models\ContentBlock;
use App\Support\Blocks\BlockType;
use App\Support\ThemePalette;

/**
 * Wspólna baza bloków przepisanych z modułów klasycznego edytora. Dwa rodzaje:
 *  - treść statyczna (CTA, akordeon, cennik, kafelki): pola w edytorze, HTML z tych samych widoków co kreator bloków,
 *    więc wygląd zostaje bez zmian, a redakcja nie wychodzi z edytora,
 *  - listy z modułów (formularz, zestaw kafelków, RODO, nabory, zapytania): blok zapisuje shortcode, a treść składa się
 *    przy wyświetlaniu strony (nowe nabory, zmiany formularza i token CSRF są zawsze aktualne).
 */
abstract class ModuleBlock extends BlockType
{
    public function category(): string
    {
        return 'modules';
    }

    /** Kreatorowy widok partials/blocks/{type} z danymi bloku zamiast rekordu ContentBlock. */
    protected function renderLikeBuilder(string $type, string $name, array $data): string
    {
        $block = new ContentBlock(['type' => $type, 'name' => $name, 'data' => $data]);
        $block->id = random_int(100000, 999999);

        return trim(view('partials.blocks.'.$type, ['block' => $block])->render());
    }

    /** Opcjonalny nagłówek i wstęp nad listą z modułu oraz sam shortcode (rozwijany przy wyświetlaniu strony). */
    protected function shortcodeWithIntro(array $a, string $code): string
    {
        $html = '';
        if (($a['title'] ?? '') !== '') {
            $tag = 'h'.($a['level'] ?? 2);
            $html .= "<{$tag}>".e($a['title'])."</{$tag}>";
        }
        if (($a['intro'] ?? '') !== '') {
            $html .= '<p>'.nl2br(e($a['intro']), false).'</p>';
        }

        return $html.'<p>'.$code.'</p>';
    }

    /** @return array<string, string> kolory marki witryny jako opcje pola */
    protected static function paletteOptions(): array
    {
        $options = [];
        foreach (ThemePalette::colors() as $i => $hex) {
            $options[$hex] = 'Kolor marki '.($i + 1).' ('.$hex.')';
        }

        return $options;
    }
}
