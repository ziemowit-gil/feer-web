<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\BlockType;
use App\Support\Blocks\Field;

/**
 * „FAQ”: pytania z rozwijanymi odpowiedziami (<details>, działa klawiaturą i bez JavaScriptu), opcjonalny wstęp,
 * link „Nie ma tu Twojego pytania?” i dane FAQPage (schema.org) dla wyszukiwarek. Odpowiedź to zwykły tekst
 * z akapitami, bez HTML-a. Zastępuje w wyborze bloków starsze „Pytania i odpowiedzi” (te dalej się wyświetlają).
 */
class FaqBlock extends BlockType
{
    public function key(): string
    {
        return 'faqlist';
    }

    public function title(): string
    {
        return 'FAQ';
    }

    public function icon(): string
    {
        return 'circle-question';
    }

    public function category(): string
    {
        return 'text';
    }

    public function description(): string
    {
        return 'Najczęstsze pytania z rozwijanymi odpowiedziami, linkiem do kontaktu i danymi dla Google.';
    }

    public function keywords(): array
    {
        return ['faq', 'pytania', 'odpowiedzi', 'akordeon', 'najczęstsze pytania', 'pomoc'];
    }

    public function fields(): array
    {
        return [
            Field::text('title', 'Tytuł sekcji (opcjonalnie)', 200)->default('Najczęstsze pytania'),
            Field::level('level', 'Poziom tytułu', 2),
            Field::textarea('intro', 'Wstęp (opcjonalnie)', 600),
            Field::toggle('open_first', 'Pierwsza odpowiedź rozwinięta'),
            Field::toggle('schema', 'Dane FAQ dla wyszukiwarek (schema.org)', true)
                ->help('Wyłącz, gdy te same pytania są już w innym bloku FAQ na tej stronie.'),
            Field::text('contact_label', 'Tekst linku pod pytaniami (opcjonalnie)', 120)->placeholder('Nie ma tu Twojego pytania? Napisz do nas'),
            Field::url('contact_url', 'Adres linku (opcjonalnie)'),
            Field::repeater('items', 'Pytania', [
                Field::text('q', 'Pytanie', 300)->required(),
                Field::textarea('a', 'Odpowiedź', 3000)->required()->help('Zwykły tekst; pusty wiersz zaczyna nowy akapit.'),
            ], 'Pytanie', 1, 50),
        ];
    }

    protected function rules(array $attrs): array
    {
        return ($attrs['contact_label'] !== '') !== ($attrs['contact_url'] !== '')
            ? ['link pod pytaniami potrzebuje i tekstu, i adresu.']
            : [];
    }

    /** JSON-LD FAQPage; znaki <, >, & zakodowane, więc treść nie zamknie znacznika <script>. */
    public static function schema(array $items): string
    {
        return json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($it) => [
                '@type' => 'Question',
                'name' => $it['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $it['a']],
            ], $items),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    public function summary(array $attrs): string
    {
        $count = count($attrs['items'] ?? []);

        return ($attrs['title'] !== '' ? $attrs['title'].' — ' : '').$count.' '.($count === 1 ? 'pytanie' : ($count % 10 >= 2 && $count % 10 <= 4 && ($count % 100 < 10 || $count % 100 >= 20) ? 'pytania' : 'pytań'));
    }
}
