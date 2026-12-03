<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Metryczka informacji BIP: kto wytworzył informację (osoba lub komórka, inna niż wprowadzający) i kiedy,
 * oraz powód zmiany zapisywany przy każdej wersji treści (content_revisions.reason).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bip_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('bip_documents', 'author_name')) {
                $table->string('author_name')->nullable()->after('summary');
            }
            if (! Schema::hasColumn('bip_documents', 'produced_at')) {
                $table->timestamp('produced_at')->nullable()->after('author_name');
            }
        });

        Schema::table('content_revisions', function (Blueprint $table) {
            if (! Schema::hasColumn('content_revisions', 'reason')) {
                $table->string('reason', 500)->nullable()->after('user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bip_documents', fn (Blueprint $table) => $table->dropColumn(['author_name', 'produced_at']));
        Schema::table('content_revisions', fn (Blueprint $table) => $table->dropColumn('reason'));
    }
};
