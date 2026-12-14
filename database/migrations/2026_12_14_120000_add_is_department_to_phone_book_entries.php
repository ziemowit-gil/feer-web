<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('phone_book_entries') && ! Schema::hasColumn('phone_book_entries', 'is_department')) {
            Schema::table('phone_book_entries', function (Blueprint $table) {
                $table->boolean('is_department')->default(false)->after('name');   // wpis to kontakt do działu, nie do osoby
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('phone_book_entries', 'is_department')) {
            Schema::table('phone_book_entries', fn (Blueprint $table) => $table->dropColumn('is_department'));
        }
    }
};
