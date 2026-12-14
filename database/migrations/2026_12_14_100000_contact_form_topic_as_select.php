<?php

use App\Support\ContactForm;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Formularz kontaktowy (slug „kontakt”): pole „Temat” z tekstu jednoliniowego na listę wyboru z domyślnymi tematami.
 * Zmienia tylko nietknięte pole (etykieta „Temat”, typ „text”); formularze przerobione przez redakcję zostają.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->convert('text', 'select', ContactForm::TOPICS, 'Dzięki tematowi wiadomość szybciej trafi do właściwej osoby.');
    }

    public function down(): void
    {
        $this->convert('select', 'text', null, null);
    }

    private function convert(string $from, string $to, ?string $options, ?string $help): void
    {
        if (! Schema::hasTable('form_definitions')) {
            return;
        }

        foreach (DB::table('form_definitions')->where('slug', ContactForm::SLUG)->get(['id', 'fields']) as $form) {
            $fields = json_decode((string) $form->fields, true);
            if (! is_array($fields)) {
                continue;
            }
            $changed = false;
            foreach ($fields as &$field) {
                if (($field['label'] ?? null) === 'Temat' && ($field['type'] ?? null) === $from
                    && ($from === 'text' || ($field['options'] ?? null) === ContactForm::TOPICS)) {
                    $field['type'] = $to;
                    $field['options'] = $options;
                    $field['help_text'] = $help;
                    $changed = true;
                }
            }
            unset($field);
            if ($changed) {
                DB::table('form_definitions')->where('id', $form->id)->update(['fields' => json_encode($fields, JSON_UNESCAPED_UNICODE)]);
            }
        }
    }
};
