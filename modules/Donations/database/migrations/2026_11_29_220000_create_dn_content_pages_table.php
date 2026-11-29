<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Treść stron modułu edytowana w edytorze blokowym CMS: każda strona modułu (kampania, podziękowanie,
 * samoobsługa) w każdym języku ma powiązaną, nieopublikowaną Stronę (pages) z blokami.
 * Do tego tryb testowy: wpłaty z bramki testowej oznaczone is_test, poza licznikami.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dn_content_pages', function (Blueprint $t) {
            $t->id();
            $t->string('owner_key', 60);  // campaign:{id} | thanks | manage
            $t->string('locale', 5);
            $t->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['owner_key', 'locale']);
        });

        Schema::table('dn_payments', function (Blueprint $t) {
            $t->boolean('is_test')->default(false)->after('kind');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dn_content_pages');
        Schema::table('dn_payments', fn (Blueprint $t) => $t->dropColumn('is_test'));
    }
};
