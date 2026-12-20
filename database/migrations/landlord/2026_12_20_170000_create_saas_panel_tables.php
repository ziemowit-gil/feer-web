<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landlord_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('saas_customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tax_id', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->string('contact_person')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('saas_plans', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('edition', 10)->default('free');
            $table->json('features')->nullable();
            $table->unsignedInteger('price_monthly')->default(0);
            $table->unsignedInteger('price_yearly')->default(0);
            $table->unsignedTinyInteger('vat_rate')->default(23);
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->unsignedInteger('limit_storage_mb')->nullable();
            $table->unsignedInteger('limit_users')->nullable();
            $table->unsignedInteger('limit_sites')->nullable();
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->unsignedBigInteger('plan_id')->nullable()->index();
            $table->string('status', 20)->default('active')->index();
            $table->string('billing_cycle', 10)->default('monthly');
            $table->date('trial_ends_at')->nullable();
            $table->date('paid_until')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspended_reason')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->string('db_host')->nullable();
            $table->unsignedSmallInteger('db_port')->nullable();
            $table->string('db_username')->nullable();
            $table->text('db_password')->nullable();
            $table->string('domain_verification_token', 40)->nullable();
            $table->timestamp('domain_verified_at')->nullable();
            $table->timestamp('domain_checked_at')->nullable();
            $table->json('domain_check')->nullable();
            $table->json('usage')->nullable();
            $table->json('health')->nullable();
            $table->timestamp('inspected_at')->nullable();
            $table->text('notes')->nullable();
        });

        DB::table('tenants')->where('is_active', false)->update(['status' => 'suspended']);

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::create('saas_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->string('number', 40)->nullable()->unique();
            $table->string('description');
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->unsignedInteger('amount_net');
            $table->unsignedTinyInteger('vat_rate')->default(23);
            $table->unsignedInteger('amount_gross');
            $table->string('status', 12)->default('pending')->index();
            $table->date('due_on')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('method', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('saas_announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->string('level', 10)->default('info');
            $table->string('audience', 10)->default('all');
            $table->json('audience_ids')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('saas_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('landlord_user_id')->nullable();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('action', 50);
            $table->string('description');
            $table->json('properties')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('saas_login_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('landlord_user_id')->nullable();
            $table->unsignedBigInteger('target_user_id')->nullable();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        $now = now();
        $plan = fn (array $row) => $row + [
            'features' => null, 'price_monthly' => 0, 'price_yearly' => 0, 'vat_rate' => 23,
            'is_public' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ];

        DB::table('saas_plans')->insert([
            $plan(['key' => 'bezplatny', 'name' => 'Bezpłatny', 'description' => 'Strona organizacji z podstawowymi funkcjami SektorCMS.', 'edition' => 'free', 'trial_days' => 0, 'limit_storage_mb' => 1024, 'limit_users' => 5, 'limit_sites' => 1, 'sort' => 10]),
            $plan(['key' => 'pelny', 'name' => 'Pełny', 'description' => 'Wszystkie moduły SektorCMS. Cenę ustal w panelu.', 'edition' => 'pro', 'trial_days' => 30, 'limit_storage_mb' => 10240, 'limit_users' => null, 'limit_sites' => null, 'sort' => 20]),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_login_tokens');
        Schema::dropIfExists('saas_activities');
        Schema::dropIfExists('saas_announcements');
        Schema::dropIfExists('saas_payments');

        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });

        DB::table('tenants')->whereIn('status', ['suspended', 'cancelled'])->update(['is_active' => false]);

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['plan_id']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'customer_id', 'plan_id', 'status', 'billing_cycle', 'trial_ends_at', 'paid_until', 'suspended_at',
                'suspended_reason', 'archived_at', 'db_host', 'db_port', 'db_username', 'db_password',
                'domain_verification_token', 'domain_verified_at', 'domain_checked_at', 'domain_check', 'usage', 'health',
                'inspected_at', 'notes',
            ]);
        });

        Schema::dropIfExists('saas_plans');
        Schema::dropIfExists('saas_customers');
        Schema::dropIfExists('landlord_users');
    }
};
