<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table) {
            if (! Schema::hasColumn('news', 'is_pinned')) {
                $table->boolean('is_pinned')->default(false)->after('is_archived');
                $table->dateTime('pinned_until')->nullable()->after('is_pinned');
                $table->boolean('is_featured')->default(false)->after('pinned_until');
            }
        });
    }

    public function down(): void
    {
        Schema::table('news', fn (Blueprint $table) => $table->dropColumn(['is_pinned', 'pinned_until', 'is_featured']));
    }
};
