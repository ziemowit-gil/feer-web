<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** „Nowości i zmiany 2027”: kogo dotyczy zmiana — wszystkich, instytucji i firm albo osób prywatnych. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('offer_document_changes') || Schema::hasColumn('offer_document_changes', 'audience')) {
            return;
        }

        Schema::table('offer_document_changes', function (Blueprint $t) {
            $t->string('audience', 16)->default('all')->after('change_type');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('offer_document_changes', 'audience')) {
            Schema::table('offer_document_changes', function (Blueprint $t) {
                $t->dropColumn('audience');
            });
        }
    }
};
