<?php

namespace App\Support\Blocks\Types;

use App\Models\OfferDocumentChange;
use App\Support\Blocks\Field;
use Illuminate\Support\Facades\Schema;

/**
 * „Nowości i zmiany 2027”: wstęp, filtry (czego i kogo dotyczy), lista w kolumnach (Zmiana | Co się zmienia z Było → Jest |
 * Dlaczego | Od kiedy + plik) i zdanie na końcu. Tytuł daje strona, więc blok go nie powtarza. Pozycje pochodzą z modułu (App\Models\OfferDocumentChange), więc blok zapisuje
 * shortcode [zmiany-2027:…] z ustawieniami, a lista składa się przy wyświetlaniu strony (zmiana w panelu od razu widać).
 */
class ChangesBlock extends ModuleBlock
{
    public const SHORTCODE = 'zmiany-2027';

    public const PATTERN = '~(?:<p\b[^>]*>\s*)?\[zmiany-2027(?::([A-Za-z0-9_-]{0,30000}))?\](?:\s*</p>)?~';

    public const DETECT = '~\[zmiany-2027(?::[A-Za-z0-9_-]{0,30000})?\]~';

    public function key(): string
    {
        return 'changes2027';
    }

    public function title(): string
    {
        return 'Nowości i zmiany 2027';
    }

    public function icon(): string
    {
        return 'wand-magic-sparkles';
    }

    public function description(): string
    {
        return 'Lista zmian w ofercie szkoleniowej i dokumentach na 2027 rok: filtry (czego i kogo dotyczy), kolumny z porównaniem i plikami do pobrania.';
    }

    public function keywords(): array
    {
        return ['2027', 'nowości', 'zmiany', 'oferta', 'dokumenty', 'regulamin', 'landing', 'co nowego'];
    }

    public function fields(): array
    {
        return [
            Field::textarea('lead', 'Wstęp (opcjonalnie)', 800)
                ->default('Zebraliśmy w jednym miejscu wszystko, co zmienia się w naszej ofercie szkoleniowej i w dokumentach od 2027 roku.'),
            Field::level('level', 'Poziom nagłówków zmian', 2),
            Field::select('filter', 'Na start pokazuj', ['all' => 'Wszystkie', 'offer' => 'Oferta szkoleniowa', 'document' => 'Dokumenty'], 'all'),
            Field::select('audience', 'Na start pokazuj odbiorców', ['all' => 'Wszystkich', 'institutions' => 'Instytucje i firmy', 'individuals' => 'Osoby prywatne'], 'all'),
            Field::textarea('closing_text', 'Na końcu: tekst (opcjonalnie)', 600)->default('Masz pytania o zmiany? Napisz albo zadzwoń.'),
            Field::text('closing_label', 'Na końcu: napis linku (opcjonalnie)', 80)->default('Skontaktuj się z nami'),
            Field::url('closing_url', 'Na końcu: adres linku (opcjonalnie)')->default('/kontakt'),
        ];
    }

    public function render(array $attrs): string
    {
        if ($this->errors($attrs) !== []) {
            return '';
        }

        return '<p>['.self::SHORTCODE.':'.self::encode($attrs).']</p>';
    }

    public function summary(array $attrs): string
    {
        return $this->title();
    }

    /** Ustawienia bloku w shortcode: JSON w base64url (bez znaków, które psują tekst strony). */
    public static function encode(array $attrs): string
    {
        return rtrim(strtr(base64_encode((string) json_encode($attrs, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
    }

    /** @return array<string, mixed> */
    public static function decode(?string $payload): array
    {
        $json = $payload ? base64_decode(strtr($payload, '-_', '+/'), true) : false;
        $raw = $json !== false ? json_decode($json, true) : null;

        return (new self)->normalize(is_array($raw) ? $raw : []);
    }

    /** Rozwija shortcode'y [zmiany-2027:…] w treści strony (ShortcodeParser::extend). */
    public static function expand(string $content): string
    {
        if (! str_contains($content, '['.self::SHORTCODE)) {
            return $content;
        }

        return preg_replace_callback(self::PATTERN, fn ($m) => self::renderLanding(self::decode($m[1] ?? null)), $content) ?? $content;
    }

    public static function renderLanding(array $a): string
    {
        $items = Schema::hasTable('offer_document_changes') ? OfferDocumentChange::forDisplay()->values()->all() : [];
        $id = 'zmiany-2027-'.substr(md5(json_encode($a).count($items)), 0, 6);

        return trim(view('blocks.changes2027', ['a' => $a, 'items' => $items, 'uid' => $id])->render());
    }

    /** Odmiana: 1 zmiana, 2 zmiany, 5 zmian. */
    public static function plural(int $n, string $one, string $few, string $many): string
    {
        if ($n === 1) {
            return $one;
        }

        return $n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 10 || $n % 100 >= 20) ? $few : $many;
    }
}
