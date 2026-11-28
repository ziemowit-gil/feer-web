<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Prostszy wstęp i notka na /materialy. Podmienia tylko teksty, których nikt nie zmienił w panelu
 * (rozpoznaje je po charakterystycznych zdaniach); własne treści zostają bez zmian.
 */
return new class extends Migration
{
    public const INTRO = '<p>Karty pracy, prezentacje i scenariusze zajęć o niepełnosprawności. Pomagają rozmawiać o niej bez stereotypów w szkole, w pracy i na warsztatach. Wszystkie pobierzesz za darmo.</p>';

    public const NOTICE = '<p>Na nowej stronie jest dopiero część materiałów. Pozostałe przenosimy po kolei, a do tego czasu znajdziesz je na <a href="https://feer-demo.2clicks.pl/aktualnosci/karty-pracy/">starej stronie z kartami pracy</a>.</p>';

    public function up(): void
    {
        if (! Schema::hasColumn('site_settings', 'materials_intro') || ! Schema::hasColumn('site_settings', 'materials_notice')) {
            return;
        }

        foreach (DB::table('site_settings')->get(['id', 'materials_intro', 'materials_notice']) as $row) {
            $update = [];
            if (str_contains((string) $row->materials_intro, 'fundament zmiany')) {
                $update['materials_intro'] = self::INTRO;
            }
            if (str_contains((string) $row->materials_notice, 'feer-demo.2clicks.pl') && str_contains((string) $row->materials_notice, 'Brak materiałów')) {
                $update['materials_notice'] = self::NOTICE;
            }
            if ($update) {
                DB::table('site_settings')->where('id', $row->id)->update($update);
            }
        }
    }

    public function down(): void
    {
        // Nie przywracamy starych tekstów — można je wpisać w Ustawienia → Treści.
    }
};
