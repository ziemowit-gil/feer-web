<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Field;
use App\Support\BookingWidget;

/** „Umów spotkanie”: kreator z rezerwacje.feer.org.pl w treści strony albo przycisk z oknem (shortcode [rezerwacje], App\Support\BookingWidget). */
class BookingBlock extends ModuleBlock
{
    public function key(): string
    {
        return 'booking';
    }

    public function title(): string
    {
        return 'Umów spotkanie';
    }

    public function icon(): string
    {
        return 'calendar-check';
    }

    public function description(): string
    {
        return 'Rezerwacja spotkania z rezerwacje.feer.org.pl: kalendarz z wolnymi terminami w treści strony albo przycisk, który go otwiera.';
    }

    public function keywords(): array
    {
        return ['rezerwacja', 'spotkanie', 'umów', 'termin', 'kalendarz', 'konsultacja', 'wizyta'];
    }

    public function fields(): array
    {
        return [
            Field::text('title', 'Nagłówek (opcjonalnie)', 200),
            Field::level('level', 'Poziom nagłówka', 2),
            Field::textarea('intro', 'Wstęp (opcjonalnie)', 600),
            Field::select('tryb', 'Jak pokazać', ['ramka' => 'Kalendarz w treści strony', 'przycisk' => 'Przycisk, który otwiera okno z kalendarzem'], 'ramka'),
            Field::text('napis', 'Napis na przycisku', 60)->help('Tylko dla przycisku. Puste = „Umów spotkanie”.'),
            Field::text('typ', 'Tylko jeden rodzaj spotkania (opcjonalnie)', 80)
                ->help('Adres rodzaju z panelu rezerwacji, np. spotkanie-w-biurze. Puste = osoba wybiera sama. Gotowe adresy: panel rezerwacji → Udostępnianie → Osadzanie.'),
        ];
    }

    protected function rules(array $attrs): array
    {
        return ($attrs['typ'] ?? '') !== '' && ! preg_match('/^[a-z0-9-]{1,80}$/', (string) $attrs['typ'])
            ? ['adres rodzaju spotkania to małe litery, cyfry i myślniki, np. spotkanie-w-biurze.']
            : [];
    }

    public function render(array $attrs): string
    {
        if ($this->errors($attrs) !== []) {
            return '';
        }

        return $this->shortcodeWithIntro($attrs, BookingWidget::shortcode($attrs));
    }

    public function summary(array $attrs): string
    {
        return (($attrs['tryb'] ?? 'ramka') === 'przycisk' ? 'Przycisk' : 'Kalendarz').(($attrs['typ'] ?? '') !== '' ? ': '.$attrs['typ'] : ': wszystkie rodzaje spotkań');
    }
}
