<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tekst wyciągnięty z załączników PDF/DOCX/ODT dokumentu BIP — dla wyszukiwarki pełnotekstowej. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bip_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('bip_documents', 'attachments_text')) {
                $table->longText('attachments_text')->nullable()->after('content');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bip_documents', fn (Blueprint $table) => $table->dropColumn('attachments_text'));
    }
};
