<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Umami wycofane (2026-12-11): usuwa kolumny dodane przez 2026_12_11_120000_add_umami_to_site_settings. */
    public function up(): void
    {
        if (Schema::hasColumn('site_settings', 'umami_script_url')) {
            Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn(['umami_script_url', 'umami_website_id']));
        }
    }

    public function down(): void
    {
        //
    }
};
