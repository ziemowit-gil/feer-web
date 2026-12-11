<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Umami: adres skryptu i ID witryny (statystyki bez cookies, ładowane bez zgody). */
    public function up(): void
    {
        if (! Schema::hasColumn('site_settings', 'umami_script_url')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->string('umami_script_url', 255)->nullable()->after('clarity_project_id');
                $table->string('umami_website_id', 36)->nullable()->after('umami_script_url');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_settings', 'umami_script_url')) {
            Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn(['umami_script_url', 'umami_website_id']));
        }
    }
};
