<?php

namespace App\Support\Blocks\Types;

use App\Models\FormDefinition;
use App\Models\SiteSetting;
use App\Support\Blocks\Field;

/** „Formularz” z modułu Formularze: wybór z listy zamiast wpisywania [formularz:slug]; formularz składa się przy wyświetlaniu. */
class FormEmbedBlock extends ModuleBlock
{
    private static ?array $options = null;

    public function key(): string
    {
        return 'formembed';
    }

    public function title(): string
    {
        return 'Formularz';
    }

    public function icon(): string
    {
        return 'rectangle-list';
    }

    public function description(): string
    {
        return 'Formularz z modułu Formularze (zapisy, zgłoszenia, ankieta) — wybierz go z listy.';
    }

    public function keywords(): array
    {
        return ['formularz', 'zapisy', 'zgłoszenie', 'ankieta', 'rejestracja'];
    }

    /** @return array<string, string> */
    public static function forms(): array
    {
        if (self::$options === null) {
            try {
                self::$options = SiteSetting::current()->isModuleEnabled('forms')
                    ? FormDefinition::where('is_active', true)->orderBy('title')->pluck('title', 'slug')->all()
                    : [];
            } catch (\Throwable) {
                self::$options = [];
            }
        }

        return self::$options;
    }

    public static function flushOptions(): void
    {
        self::$options = null;
    }

    public function fields(): array
    {
        return [
            Field::select('form', 'Formularz', ['' => '— wybierz —'] + self::forms(), '')->required()
                ->help('Formularze tworzysz i zmieniasz w panelu → Formularze; zmiany są widoczne od razu na stronie.'),
            Field::text('title', 'Nagłówek nad formularzem (opcjonalnie)', 200),
            Field::level('level', 'Poziom nagłówka', 2),
            Field::textarea('intro', 'Wstęp (opcjonalnie)', 600),
        ];
    }

    public function render(array $attrs): string
    {
        return $this->errors($attrs) !== [] ? '' : $this->shortcodeWithIntro($attrs, '[formularz:'.$attrs['form'].']');
    }

    public function summary(array $attrs): string
    {
        return self::forms()[$attrs['form'] ?? ''] ?? 'Nie wybrano formularza';
    }
}
