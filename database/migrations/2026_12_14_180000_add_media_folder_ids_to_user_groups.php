<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Punkty montowania plików (jak „File mounts” w TYPO3): foldery Multimediów przypisane grupie.
 * Osoba z taką grupą widzi w bibliotece plików tylko te foldery z podfolderami. Puste = bez ograniczenia.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_groups') && ! Schema::hasColumn('user_groups', 'media_folder_ids')) {
            Schema::table('user_groups', function (Blueprint $table) {
                $table->json('media_folder_ids')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('user_groups') && Schema::hasColumn('user_groups', 'media_folder_ids')) {
            Schema::table('user_groups', function (Blueprint $table) {
                $table->dropColumn('media_folder_ids');
            });
        }
    }
};
