<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Project;
use App\Support\BlockRenderer;
use App\Support\PolishTypography;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Redakcja tekstów „O nas”, działań i ich podstron na feer.org.pl: prostsza polszczyzna, bez kalek, urzędowych
 * rzeczowników i zdań pod efekt. Fakty, daty, liczby, ceny i hasło Fundacji bez zmian. Opisy zdjęć po polsku.
 *
 * Idempotentny: tekst jest podmieniany tylko wtedy, gdy zgadza się skrót poprzedniego brzmienia, więc poprawki
 * z panelu zostają. Teksty: database/seeders/content/feer-dzialania-o-nas.php.
 *
 *   php artisan db:seed --class=FeerTextsRevisionSeeder --force
 */
class FeerTextsRevisionSeeder extends Seeder
{
    private const FIELDS = [
        'project' => ['title', 'excerpt', 'content', 'blocks', 'why', 'since', 'image_alt', 'pricing', 'custom_sections'],
        'page' => ['content', 'about_intro', 'about_documents_intro', 'about_values', 'about_timeline', 'about_press'],
    ];

    public function run(): void
    {
        $done = 0;
        $expected = 0;
        foreach (require __DIR__.'/content/feer-dzialania-o-nas.php' as $record => $texts) {
            [$type, $id] = explode(':', $record);
            $expected += count($texts);
            $model = ($type === 'project' ? Project::class : Page::class)::withoutGlobalScopes()->find((int) $id);
            if (! $model) {
                $this->command?->warn("Pominięto: brak rekordu {$record}.");

                continue;
            }
            $done += $this->revise($model, self::FIELDS[$type], $texts);
        }

        $this->command?->info("Zmieniono tekstów: {$done} z {$expected}. Pozostałe zmieniono już wcześniej albo poprawiono w panelu.");
    }

    /**
     * @param  list<string>  $fields
     * @param  array<string, string>  $texts
     */
    private function revise(Model $model, array $fields, array $texts): int
    {
        $count = 0;
        foreach ($fields as $field) {
            $before = $count;
            $value = $this->replace($model->{$field}, $texts, $count);
            if ($count === $before) {
                continue;
            }
            $model->{$field} = $value;
            if ($field === 'blocks') {
                $model->content = BlockRenderer::render($value);
            }
        }
        if ($count) {
            $model->save();
        }

        return $count;
    }

    /** @param array<string, string> $texts */
    private function replace(mixed $value, array $texts, int &$count): mixed
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->replace($item, $texts, $count);
            }

            return $value;
        }
        $new = is_string($value) ? ($texts[sha1($value)] ?? null) : null;
        if ($new === null) {
            return $value;
        }
        $count++;

        return str_contains($new, '<') ? PolishTypography::html($new) : $new;
    }
}
