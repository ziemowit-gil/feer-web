<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Okienka materiałów (np. kalendarz adwentowy): materiał z datą odsłonięcia jest niewidoczny
 * i jego plik zwraca 404 aż do tego dnia (Europe/Warsaw); seria łączy okienka jednego kalendarza.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('educational_materials', function (Blueprint $table) {
            $table->date('visible_from')->nullable()->after('is_premium');
            $table->string('window_series', 60)->nullable()->after('visible_from')->index();
        });
    }

    public function down(): void
    {
        Schema::table('educational_materials', function (Blueprint $table) {
            $table->dropIndex(['window_series']);
            $table->dropColumn(['visible_from', 'window_series']);
        });
    }
};
