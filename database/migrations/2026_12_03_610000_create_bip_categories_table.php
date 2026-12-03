<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menu przedmiotowe BIP (rozporządzenie MSWiA w sprawie Biuletynu Informacji Publicznej): drzewo działów
 * na witrynę (status prawny, organizacja, przedmiot działalności, majątek, sposób załatwiania spraw, rejestry,
 * zamówienia publiczne…). Dokument należy do działu (bip_documents.bip_category_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bip_categories')) {
            Schema::create('bip_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('site_id')->nullable()->index();
                $table->foreignId('parent_id')->nullable()->index();
                $table->string('key', 40)->nullable(); // dawna kategoria dokumentu (BipDocument::CATEGORIES)
                $table->string('name');
                $table->string('slug');
                $table->text('description')->nullable();
                $table->boolean('is_required')->default(false);
                $table->unsignedInteger('order')->default(0);
                $table->timestamps();
                $table->unique(['site_id', 'slug']);
            });
        }

        Schema::table('bip_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('bip_documents', 'bip_category_id')) {
                $table->foreignId('bip_category_id')->nullable()->after('category')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bip_documents', fn (Blueprint $table) => $table->dropColumn('bip_category_id'));
        Schema::dropIfExists('bip_categories');
    }
};
