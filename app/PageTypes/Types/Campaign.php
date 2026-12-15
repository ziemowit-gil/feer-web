<?php

namespace App\PageTypes\Types;

use App\PageTypes\PageType;

/**
 * „Kampania”: strona docelowa z jednym celem — nagłówek, korzyści, opinie i jeden formularz. Bez menu i stopki
 * witryny (samodzielny widok `page.campaign`, PageController::show); dane w `type_data`, treść strony jako opis akcji.
 */
class Campaign extends PageType
{
    public function key(): string
    {
        return 'campaign';
    }

    public function label(): string
    {
        return 'Kampania (strona docelowa: jeden cel, korzyści, opinie, formularz, bez menu)';
    }

    public function group(): string
    {
        return 'Oferta i edukacja';
    }

    public function order(): int
    {
        return 470;
    }

    public function groupOrder(): int
    {
        return 900;
    }

    public function icon(): ?string
    {
        return 'fa-bullhorn';
    }

    public function usesTypeData(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $url = ['nullable', 'string', 'max:2048', 'regex:~^(https?://|/(?!/))~i'];

        return self::sharedRules('lead', 'cta', 'benefits') + [
            'type_data.camp_kicker' => ['nullable', 'string', 'max:80'],
            'type_data.camp_image' => $url,
            'type_data.camp_image_alt' => ['nullable', 'string', 'max:200'],
            'type_data.camp_color' => ['nullable', 'in:'.implode(',', array_keys(Intro::COLORS))],
            'type_data.camp_benefits_heading' => ['nullable', 'string', 'max:120'],
            'type_data.camp_opinions_heading' => ['nullable', 'string', 'max:120'],
            // Opinie: ten sam kształt co w typie „Szkolenie” (wspólny klucz `testimonials`).
            'type_data.testimonials' => ['nullable', 'array'],
            'type_data.testimonials.*.text' => ['nullable', 'string', 'max:600'],
            'type_data.testimonials.*.author' => ['nullable', 'string', 'max:120'],
            'type_data.camp_form' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9_-]+$/i'],
            'type_data.camp_form_heading' => ['nullable', 'string', 'max:160'],
            'type_data.camp_note' => ['nullable', 'string', 'max:600'],
        ];
    }

    public function listKeys(): array
    {
        return ['benefits', 'testimonials'];
    }

    public function frontView(): ?string
    {
        return 'page.partials.typed.campaign';
    }

    public function adminView(): ?string
    {
        return 'admin.pages.partials.type-data.campaign';
    }
}
