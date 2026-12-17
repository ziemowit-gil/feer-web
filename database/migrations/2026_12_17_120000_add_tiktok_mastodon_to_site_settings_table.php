<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'tiktok_url')) {
                $table->string('tiktok_url')->nullable();
            }
            if (! Schema::hasColumn('site_settings', 'mastodon_url')) {
                $table->string('mastodon_url')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['tiktok_url', 'mastodon_url']);
        });
    }
};
