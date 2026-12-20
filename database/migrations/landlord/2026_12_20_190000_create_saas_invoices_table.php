<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id')->nullable()->unique();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->string('number', 40)->unique();
            $table->date('issued_on');
            $table->json('seller');
            $table->json('buyer');
            $table->string('description');
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->unsignedInteger('amount_net');
            $table->unsignedInteger('amount_vat');
            $table->unsignedInteger('amount_gross');
            $table->string('vat_rate', 8);
            $table->date('paid_on')->nullable();
            $table->string('payment_method', 20)->nullable();
            $table->date('due_on')->nullable();
            $table->longText('xml')->nullable();
            $table->string('ksef_status', 12)->default('pending')->index();
            $table->string('ksef_session', 80)->nullable();
            $table->string('ksef_reference', 80)->nullable();
            $table->string('ksef_number', 80)->nullable();
            $table->text('ksef_error')->nullable();
            $table->longText('upo')->nullable();
            $table->timestamp('ksef_sent_at')->nullable();
            $table->timestamp('ksef_accepted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_invoices');
    }
};
