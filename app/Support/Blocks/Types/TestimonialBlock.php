<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\BlockType;
use App\Support\Blocks\Field;

/** „Cytat z autorem”: wypowiedź (zwykły tekst, akapity), autor, funkcja, organizacja, zdjęcie i link do źródła. */
class TestimonialBlock extends BlockType
{
    public function key(): string
    {
        return 'testimonial';
    }

    public function title(): string
    {
        return 'Cytat z autorem';
    }

    public function icon(): string
    {
        return 'comment-dots';
    }

    public function category(): string
    {
        return 'text';
    }

    public function description(): string
    {
        return 'Wypowiedź uczestnika, partnera albo eksperta: treść, imię i nazwisko, funkcja i opcjonalne zdjęcie.';
    }

    public function keywords(): array
    {
        return ['cytat', 'opinia', 'referencje', 'wypowiedź', 'świadectwo', 'testimonial', 'autor'];
    }

    public function fields(): array
    {
        return [
            Field::textarea('quote', 'Treść cytatu', 1200)->required()
                ->help('Sam tekst, bez cudzysłowów — dodaje je wygląd bloku. Pusty wiersz zaczyna nowy akapit.'),
            Field::text('author', 'Imię i nazwisko autora', 120)->required(),
            Field::text('role', 'Funkcja (opcjonalnie)', 160)->placeholder('Np. uczestniczka szkolenia'),
            Field::text('organization', 'Organizacja (opcjonalnie)', 160),
            Field::image('photo', 'Zdjęcie autora (opcjonalnie)')
                ->help('Kwadratowe, najlepiej twarz. Tekst alternatywny nie jest potrzebny — imię i nazwisko jest obok.'),
            Field::url('source', 'Link do źródła (opcjonalnie)')->help('Np. pełna rozmowa albo nagranie.'),
        ];
    }

    public function summary(array $attrs): string
    {
        return trim(mb_strimwidth((string) ($attrs['quote'] ?? ''), 0, 80, '…').' — '.($attrs['author'] ?? ''), ' —');
    }
}
