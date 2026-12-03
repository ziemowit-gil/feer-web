<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Archiwum BIP: w BIP nic się nie kasuje — informacja nieaktualna trafia do archiwum (archived_at, także
 * zaplanowane na przyszłą datę) i dalej jest dostępna publicznie z oznaczeniem „informacja archiwalna”.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bip_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('bip_documents', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('published_at')->index();
            }
            if (! Schema::hasColumn('bip_documents', 'archive_reason')) {
                $table->string('archive_reason', 500)->nullable()->after('archived_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bip_documents', fn (Blueprint $table) => $table->dropColumn(['archived_at', 'archive_reason']));
    }
};
