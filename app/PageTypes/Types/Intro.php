<?php

namespace App\PageTypes\Types;

use App\Models\Page;
use App\PageTypes\PageType;

/**
 * „Intro”: pełnoekranowy ekran wyboru z dwiema połówkami (np. „Dla turystów” | „Dla mieszkańców”), bez nagłówka,
 * menu i stopki witryny. Strona ma własny, samodzielny widok (`page.intro`, PageController::show); dane w `type_data`.
 */
class Intro extends PageType
{
    /** Kolory połówek: tło bez zdjęcia / podkład napisów, kolor tekstu, przyciemnienie zdjęcia. Kontrast tekstu ≥ 6:1. */
    public const COLORS = [
        'blue' => ['label' => 'Niebieski', 'bg' => '#1752BF', 'ink' => '#FFFFFF', 'tint' => '30, 109, 255'],
        'dark' => ['label' => 'Ciemny', 'bg' => '#1D1D1A', 'ink' => '#FFFFFF', 'tint' => '29, 29, 26'],
        'orange' => ['label' => 'Pomarańczowy', 'bg' => '#EA8F00', 'ink' => '#1D1D1A', 'tint' => '234, 143, 0'],
    ];

    /** Układy ekranu: dwie połowy ze zdjęciami albo jedno zdjęcie na cały ekran z logo na środku nagłówka. */
    public const LAYOUTS = [
        'split' => 'Dwie połowy (każda z własnym zdjęciem, logo na styku)',
        'full' => 'Jedno zdjęcie na cały ekran (logo na środku u góry, bezpośrednio na zdjęciu, dwa kafle wyboru)',
    ];

    /** Domyślne kolory połówek. */
    public const DEFAULT_COLORS = ['left' => 'blue', 'right' => 'dark'];

    public function key(): string
    {
        return 'intro';
    }

    public function label(): string
    {
        return 'Intro (pełnoekranowy wybór z dwóch części serwisu, bez menu i stopki)';
    }

    public function group(): string
    {
        return 'Kafelki i nawigacja';
    }

    public function order(): int
    {
        return 465;
    }

    public function groupOrder(): int
    {
        return 30;
    }

    public function icon(): ?string
    {
        return 'fa-table-columns';
    }

    public function usesTypeData(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $url = ['nullable', 'string', 'max:2048', 'regex:~^(https?://|/(?!/))~i'];
        $rules = [
            'type_data.intro_logo' => $url,
            'type_data.intro_logo_alt' => ['nullable', 'string', 'max:200'],
            'type_data.intro_heading' => ['nullable', 'string', 'max:120'],
            'type_data.intro_tagline' => ['nullable', 'string', 'max:300'],
            'type_data.badge_image' => $url,
            'type_data.badge_alt' => ['nullable', 'string', 'max:200', 'required_with:type_data.badge_image'],
            'type_data.badge_url' => $url,
            'type_data.intro_logos' => ['nullable', 'array', 'max:12'],
            'type_data.intro_logos.*.image' => $url,
            'type_data.intro_logos.*.alt' => ['nullable', 'string', 'max:200', 'required_with:type_data.intro_logos.*.image'],
            'type_data.intro_logos.*.url' => $url,
            'type_data.intro_layout' => ['nullable', 'in:'.implode(',', array_keys(self::LAYOUTS))],
            'type_data.bg_image' => $url,
            'type_data.as_home' => ['nullable', 'boolean'],
            'type_data.banner_zone' => ['nullable', 'string', 'max:100', 'regex:~^[a-z0-9_-]+$~i'],
        ];
        foreach (['left', 'right'] as $side) {
            $rules += [
                "type_data.{$side}_label" => ['nullable', 'string', 'max:80'],
                "type_data.{$side}_button" => ['nullable', 'string', 'max:40'],
                "type_data.{$side}_page_id" => ['nullable', 'integer', 'exists:pages,id'],
                "type_data.{$side}_url" => $url,
                "type_data.{$side}_image" => $url,
                "type_data.{$side}_color" => ['nullable', 'in:'.implode(',', array_keys(self::COLORS))],
            ];
        }

        return $rules;
    }

    public function listKeys(): array
    {
        return ['intro_logos'];
    }

    public function frontView(): ?string
    {
        return 'page.partials.typed.intro';
    }

    public function adminView(): ?string
    {
        return 'admin.pages.partials.type-data.intro';
    }

    /** Starszy adres zwykłej strony głównej witryny, gdy pod „/” stoi Intro (teraz: „/glowna”, trasa home.main). */
    public const SITE_HOME_QUERY = 'widok=witryna';

    /**
     * Opublikowana strona Intro ustawiona jako strona główna bieżącej witryny (pole „Pokazuj jako stronę główną”)
     * albo null. Gdy zaznaczono kilka, wygrywa ostatnio zmieniona.
     */
    public static function homePage(): ?Page
    {
        return Page::forCurrentSite()->where('type', 'intro')->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()))
            ->orderByDesc('updated_at')->orderByDesc('id')->get()
            ->first(fn (Page $p) => ! empty(($p->type_data ?? [])['as_home']));
    }

    /**
     * Dane widoku: nagłówek, znak w rogu i dwie połówki z wartościami domyślnymi (strona wygląda dobrze także
     * bez żadnych ustawień i bez zdjęć).
     *
     * @return array{logo: ?string, logo_alt: string, heading: string, tagline: ?string, badge: ?array, logos: array<int, array>, banner_zone: ?string, halves: array<int, array>}
     */
    public static function viewData(Page $page, ?string $siteName = null): array
    {
        $td = $page->typeData();
        $str = fn (string $key) => trim((string) ($td[$key] ?? '')) ?: null;
        $asHome = ! empty($td['as_home']);
        // Intro jako strona główna: połowa bez celu prowadzi do zwykłej strony głównej, nie z powrotem na Intro.
        $siteHome = ! $asHome ? url('/') : (\Illuminate\Support\Facades\Route::has('home.main') ? route('home.main') : url('/').'?'.self::SITE_HOME_QUERY);
        $layout = isset(self::LAYOUTS[$td['intro_layout'] ?? '']) ? $td['intro_layout'] : 'split';
        $logo = $str('intro_logo');
        $logoAlt = $str('intro_logo_alt');
        // Układ z jednym zdjęciem: bez własnego logo w nagłówku stoi logo witryny (fundacji).
        if ($layout === 'full' && ! $logo && ($siteLogo = \App\Models\SiteSetting::current()->logoUrl())) {
            $logo = $siteLogo;
            $logoAlt = $logoAlt ?: ($str('intro_heading') ?: ($siteName ?: null));
        }
        $heading = $str('intro_heading') ?: ($page->title ?: (string) $siteName);

        $halves = [];
        foreach (['left' => 'Część pierwsza', 'right' => 'Część druga'] as $side => $fallback) {
            $target = ($id = (int) ($td[$side.'_page_id'] ?? 0)) && $id !== (int) $page->id ? Page::find($id) : null;
            $color = $str($side.'_color');
            $color = isset(self::COLORS[$color]) ? $color : self::DEFAULT_COLORS[$side];
            $halves[] = [
                'side' => $side,
                'label' => $str($side.'_label') ?: ($target?->title ?: $fallback),
                'button' => $str($side.'_button') ?: 'Wejdź',
                'url' => $target ? $target->navUrl() : ($str($side.'_url') ?: $siteHome),
                'image' => $layout === 'full' ? null : $str($side.'_image'),
                'color' => $color,
            ] + self::COLORS[$color];
        }

        $badge = $str('badge_image');

        return [
            'as_home' => $asHome,
            'layout' => $layout,
            'bg_image' => $layout === 'full' ? ($str('bg_image') ?: ($str('left_image') ?: $str('right_image'))) : null,
            'logo' => $logo,
            'logo_alt' => $logoAlt ?: $heading,
            'heading' => $heading,
            'tagline' => $str('intro_tagline'),
            'logos' => array_values(array_filter(array_map(fn ($row) => [
                'image' => trim((string) ($row['image'] ?? '')),
                'alt' => trim((string) ($row['alt'] ?? '')),
                'url' => trim((string) ($row['url'] ?? '')) ?: null,
            ], is_array($td['intro_logos'] ?? null) ? array_filter($td['intro_logos'], 'is_array') : []), fn ($row) => $row['image'] !== '')),
            'banner_zone' => $str('banner_zone'),
            'badge' => $badge ? ['image' => $badge, 'alt' => $str('badge_alt') ?: '', 'url' => $str('badge_url')] : null,
            'halves' => $halves,
        ];
    }
}
