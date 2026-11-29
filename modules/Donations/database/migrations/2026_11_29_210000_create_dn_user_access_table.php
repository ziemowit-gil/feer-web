<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dostęp do modułu nadawany pojedynczym użytkownikom, niezależnie od roli (administrator ma zawsze). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dn_user_access', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $t->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dn_user_access');
    }
};
