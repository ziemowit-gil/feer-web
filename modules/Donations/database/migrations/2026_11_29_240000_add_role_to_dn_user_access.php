<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rola osoby w module (koordynator, redakcja, księgowość, podgląd). Dotychczasowy dostęp = koordynator. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('dn_user_access', 'role')) {
            Schema::table('dn_user_access', fn (Blueprint $t) => $t->string('role', 20)->default('manager')->after('user_id'));
        }
    }

    public function down(): void
    {
        Schema::table('dn_user_access', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
