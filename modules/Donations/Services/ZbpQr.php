<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Kod QR przelewu w standardzie ZBP („Rekomendacja ZBP dla kodu dwuwymiarowego”):
 * NIP|PL|NRB(26)|kwota w groszach (6 cyfr)|odbiorca (≤20)|tytuł (≤32)|||
 * Działa tylko dla rachunków w PLN (aplikacje bankowe odczytują krajowy NRB).
 */
final class ZbpQr
{
    public static function payload(string $iban, string $recipient, string $title, int $amountMinor = 0, ?string $nip = null): string
    {
        $nrb = preg_replace('/^PL/i', '', strtoupper((string) preg_replace('/\s+/', '', $iban)));
        $clean = fn (string $s, int $max) => mb_substr(str_replace('|', ' ', trim($s)), 0, $max);

        return implode('|', [
            preg_replace('/\D/', '', (string) $nip),
            'PL',
            $nrb,
            str_pad((string) max(0, min($amountMinor, 999999)), 6, '0', STR_PAD_LEFT),
            $clean($recipient, 20),
            $clean($title, 32),
            '', '', '',
        ]);
    }

    public static function svg(string $payload, int $size = 180): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd()));
        $svg = $writer->writeString($payload, 'UTF-8');

        return (string) preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
    }
}
