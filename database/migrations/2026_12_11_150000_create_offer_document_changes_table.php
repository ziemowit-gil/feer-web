<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moduł „Nowości i zmiany na 2027 rok” (App\Models\OfferDocumentChange): zmiany w ofercie szkoleniowej i w dokumentach,
 * pokazywane na stronie blokiem „changes2027” edytora blokowego.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('offer_document_changes')) {
            return;
        }

        Schema::create('offer_document_changes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('scope', 16)->default('offer');
            $t->string('change_type', 16)->default('new');
            $t->string('title');
            $t->text('what_changed');
            $t->text('state_2026')->nullable();
            $t->text('state_2027')->nullable();
            $t->text('why_changed')->nullable();
            $t->date('effective_from')->nullable();
            $t->unsignedTinyInteger('quarter')->nullable();
            $t->string('document_url', 2000)->nullable();
            $t->unsignedBigInteger('media_id')->nullable();
            $t->unsignedBigInteger('related_page_id')->nullable();
            $t->boolean('is_highlighted')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_published')->default(true);
            $t->timestamps();
            $t->index(['site_id', 'is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_document_changes');
    }
};
