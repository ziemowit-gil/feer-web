<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wygasanie treści: co się dzieje po dacie ważności (`expiry_action`: archive | notice) w aktualnościach,
 * stronach, ofertach pracy i wolontariatu; strony dostają własną datę ważności (`expires_at`).
 * Szablony treści (układy bloków) dostają opis widoczny przy wyborze.
 */
return new class extends Migration
{
    private const TABLES = ['news', 'pages', 'job_offers', 'volunteer_ads'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'expiry_action')) {
                Schema::table($table, fn (Blueprint $t) => $t->string('expiry_action', 10)->nullable());
            }
        }
        if (! Schema::hasColumn('pages', 'expires_at')) {
            Schema::table('pages', fn (Blueprint $t) => $t->dateTime('expires_at')->nullable()->index());
        }
        if (! Schema::hasColumn('content_templates', 'description')) {
            Schema::table('content_templates', fn (Blueprint $t) => $t->string('description', 300)->nullable());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'expiry_action')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('expiry_action'));
            }
        }
        if (Schema::hasColumn('pages', 'expires_at')) {
            Schema::table('pages', function (Blueprint $t) {
                $t->dropIndex(['expires_at']);
                $t->dropColumn('expires_at');
            });
        }
        if (Schema::hasColumn('content_templates', 'description')) {
            Schema::table('content_templates', fn (Blueprint $t) => $t->dropColumn('description'));
        }
    }
};
