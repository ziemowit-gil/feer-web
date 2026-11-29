<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Motyw wyglądu kampanii (null = motyw z ustawień modułu). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('dn_campaigns', 'theme')) {
            Schema::table('dn_campaigns', fn (Blueprint $t) => $t->string('theme', 20)->nullable()->after('layout'));
        }
    }

    public function down(): void
    {
        Schema::table('dn_campaigns', fn (Blueprint $t) => $t->dropColumn('theme'));
    }
};
