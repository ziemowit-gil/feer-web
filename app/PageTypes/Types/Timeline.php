<?php

namespace App\PageTypes\Types;

use App\PageTypes\PageType;

/**
 * „Oś czasu”: historia w kolejnych wpisach — rok (albo data), tytuł, opis, zdjęcie i link. Strona w zwykłym
 * układzie witryny; treść strony stoi nad osią jako wstęp.
 */
class Timeline extends PageType
{
    public function key(): string
    {
        return 'timeline';
    }

    public function label(): string
    {
        return 'Oś czasu (historia: lata z wydarzeniami, zdjęciami i linkami)';
    }

    public function group(): string
    {
        return 'Organizacja';
    }

    public function order(): int
    {
        return 475;
    }

    public function groupOrder(): int
    {
        return 900;
    }

    public function icon(): ?string
    {
        return 'fa-timeline';
    }

    public function usesTypeData(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $url = ['nullable', 'string', 'max:2048', 'regex:~^(https?://|/(?!/))~i'];

        return self::sharedRules('lead') + [
            'type_data.tl_order' => ['nullable', 'in:asc,desc'],
            'type_data.tl_items' => ['nullable', 'array', 'max:200'],
            'type_data.tl_items.*.year' => ['nullable', 'string', 'max:40'],
            'type_data.tl_items.*.title' => ['nullable', 'string', 'max:160'],
            'type_data.tl_items.*.text' => ['nullable', 'string', 'max:3000'],
            'type_data.tl_items.*.image' => $url,
            'type_data.tl_items.*.image_alt' => ['nullable', 'string', 'max:200'],
            'type_data.tl_items.*.url' => $url,
            'type_data.tl_items.*.link_label' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function listKeys(): array
    {
        return ['tl_items'];
    }

    public function frontView(): ?string
    {
        return 'page.partials.typed.timeline';
    }

    public function adminView(): ?string
    {
        return 'admin.pages.partials.type-data.timeline';
    }
}
