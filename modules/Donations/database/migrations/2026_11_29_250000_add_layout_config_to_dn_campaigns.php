<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Układ strony zbiórki z kreatora układów (PRO). Null = układ domyślny z ustawień modułu. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('dn_campaigns', 'layout_config')) {
            Schema::table('dn_campaigns', fn (Blueprint $t) => $t->json('layout_config')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('dn_campaigns', fn (Blueprint $t) => $t->dropColumn('layout_config'));
    }
};
