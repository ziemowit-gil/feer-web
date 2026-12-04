<?php

namespace App\PageTypes\Types;

use App\PageTypes\PageType;

/**
 * „Dla uczestników szkoleń": strona startowa kursanta — najważniejsze linki
 * (panel kursanta, plany zajęć…), aktualności z wybranej kategorii, dokumenty
 * do pobrania i kontakt w sprawie szkoleń.
 */
class TrainingParticipants extends PageType
{
    public function key(): string
    {
        return 'training_participants';
    }

    public function label(): string
    {
        return 'Dla uczestników szkoleń (aktualności, najważniejsze linki i dokumenty)';
    }

    public function group(): string
    {
        return 'Oferta i edukacja';
    }

    public function order(): int
    {
        return 214;
    }

    public function icon(): ?string
    {
        return 'fa-user-graduate';
    }

    public function usesTypeData(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::sharedRules('lead', 'docs', 'contact') + [
            'type_data.links' => ['nullable', 'array', 'max:30'],
            'type_data.links.*.title' => ['nullable', 'string', 'max:120'],
            'type_data.links.*.url' => ['nullable', 'string', 'max:2048', 'regex:~^(https?://|/|mailto:|tel:)~i'],
            'type_data.links.*.note' => ['nullable', 'string', 'max:200'],
            'type_data.links.*.icon' => ['nullable', 'string', 'max:60', 'regex:~^[a-z0-9-]*$~'],
            'type_data.news_heading' => ['nullable', 'string', 'max:120'],
            'type_data.news_category_id' => ['nullable', 'integer', 'exists:news_categories,id'],
            'type_data.news_limit' => ['nullable', 'integer', 'min:0', 'max:12'],
        ];
    }

    public function listKeys(): array
    {
        return ['links', 'docs'];
    }

    public function frontView(): ?string
    {
        return 'page.partials.typed.training-participants';
    }

    public function adminView(): ?string
    {
        return 'admin.pages.partials.type-data.training-participants';
    }
}
