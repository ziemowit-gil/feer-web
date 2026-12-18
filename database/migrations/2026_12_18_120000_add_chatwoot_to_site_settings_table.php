<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Czat Chatwoot na stronie: adres instalacji i token skrzynki „Strona internetowa”. */
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'chatwoot_url')) {
                $table->string('chatwoot_url', 255)->nullable();
            }
            if (! Schema::hasColumn('site_settings', 'chatwoot_website_token')) {
                $table->string('chatwoot_website_token', 64)->nullable();
            }
        });
    }

    public function down(): void
    {
        foreach (['chatwoot_url', 'chatwoot_website_token'] as $column) {
            if (Schema::hasColumn('site_settings', $column)) {
                Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
