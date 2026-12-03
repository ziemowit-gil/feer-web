<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Obieg akceptacji BIP: redaktor wprowadzający zgłasza dokument (albo zmianę opublikowanego — pending_changes),
 * redaktor zatwierdzający publikuje (approved_by, approved_at) albo odrzuca z powodem.
 * Redaktorzy przypisani do działów menu przedmiotowego: bip_editor_categories (brak wpisów = wszystkie działy).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bip_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('bip_documents', 'pending_approval')) {
                $table->boolean('pending_approval')->default(false)->after('is_published')->index();
                $table->foreignId('submitted_by_id')->nullable()->after('pending_approval');
                $table->longText('pending_changes')->nullable()->after('submitted_by_id');
                $table->foreignId('approved_by')->nullable()->after('pending_changes');
                $table->timestamp('approved_at')->nullable()->after('approved_by');
                $table->string('rejection_reason', 500)->nullable()->after('approved_at');
            }
        });

        if (! Schema::hasTable('bip_editor_categories')) {
            Schema::create('bip_editor_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->index();
                $table->foreignId('bip_category_id')->index();
                $table->timestamps();
                $table->unique(['user_id', 'bip_category_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bip_editor_categories');
        Schema::table('bip_documents', fn (Blueprint $table) => $table->dropColumn(['pending_approval', 'submitted_by_id', 'pending_changes', 'approved_by', 'approved_at', 'rejection_reason']));
    }
};
