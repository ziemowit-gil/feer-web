<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Napis odręczny nad tytułem slajdu (szablon „kreatywni”); puste = wspólny napis z Ustawienia → Szablon. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hero_slides') && ! Schema::hasColumn('hero_slides', 'kicker')) {
            Schema::table('hero_slides', function (Blueprint $table) {
                $table->string('kicker', 120)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hero_slides') && Schema::hasColumn('hero_slides', 'kicker')) {
            Schema::table('hero_slides', function (Blueprint $table) {
                $table->dropColumn('kicker');
            });
        }
    }
};
