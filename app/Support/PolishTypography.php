<?php

namespace App\Support;

/** Polskie zasady składu tekstu w gotowym HTML-u. */
class PolishTypography
{
    /**
     * Twarde spacje w tekście (poza znacznikami i wstawkami): jednoliterowe wyrazy nie zostają na końcu wiersza,
     * a liczba nie rozstaje się z tym, czego dotyczy.
     */
    public static function html(string $html): string
    {
        return preg_replace_callback('~<[^>]*>|\[[^\]]*\]|[^<\[]+~u', function (array $m) {
            if (in_array($m[0][0], ['<', '['], true)) {
                return $m[0];
            }
            $text = preg_replace('~(?<![\p{L}\p{N}])([aiouwzAIOUWZ])[ ]+(?=\S)~u', "$1\u{00A0}", $m[0]);

            return preg_replace('~(?<=\d)[ ]+(?=(?:dni|roku|typów|układów|sposobów|miesięcy|podstron)\b)|(?<=WCAG|wersja|wersję|PHP)[ ]+(?=\d)~u', "\u{00A0}", $text);
        }, $html);
    }
}
