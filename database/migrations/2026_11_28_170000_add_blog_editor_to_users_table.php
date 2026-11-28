<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** „Także edytor bloga”: dostęp do modułu Blog jako dodatek do dowolnej roli (User::canAccessModule). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'blog_editor')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('blog_editor')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'blog_editor')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('blog_editor');
            });
        }
    }
};
