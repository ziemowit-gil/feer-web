<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moduł Darowizny i zbiórki. Prefiks `dn_`, bo rdzeń ma już tabele `donations` i `campaigns`
 * (stare darowizny P24 → SZO). Kwoty zawsze w groszach (centach), waluta ISO 4217.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dn_settings', function (Blueprint $t) {
            $t->string('key', 100)->primary();
            $t->longText('value')->nullable();
            $t->timestamps();
        });

        // Teksty publiczne w wielu językach: {"pl": "...", "en": "...", "uk": "..."}; brak wpisu = domyślny z plików językowych.
        Schema::create('dn_texts', function (Blueprint $t) {
            $t->id();
            $t->string('key', 120)->unique();
            $t->json('values');
            $t->timestamps();
        });

        Schema::create('dn_gateways', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->boolean('is_enabled')->default(false);
            $t->string('mode', 10)->default('sandbox');
            $t->text('credentials_sandbox')->nullable(); // zaszyfrowany JSON
            $t->text('credentials_live')->nullable();    // zaszyfrowany JSON
            $t->json('methods')->nullable();             // włączone metody (blik, card, transfer, apple_pay, google_pay)
            $t->timestamp('last_test_at')->nullable();
            $t->boolean('last_test_ok')->nullable();
            $t->string('last_test_message', 500)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('dn_bank_accounts', function (Blueprint $t) {
            $t->id();
            $t->json('label');
            $t->string('currency', 3)->default('PLN');
            $t->string('iban', 40);
            $t->string('swift', 11)->nullable();
            $t->string('bank_name', 120)->nullable();
            $t->string('recipient', 160);
            $t->string('recipient_nip', 10)->nullable();
            $t->json('transfer_title')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('dn_campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 120)->unique();
            $t->string('status', 12)->default('draft');        // draft|active|ended
            $t->string('type', 12)->default('general');        // general|goal
            $t->string('layout', 12)->default('single');       // single|wizard
            $t->string('payment_mode', 12)->default('online'); // online|embed|external|offline
            $t->json('title');
            $t->json('lead')->nullable();
            $t->json('body')->nullable();
            $t->json('thank_you')->nullable();
            $t->string('image_url', 500)->nullable();
            $t->json('image_alt')->nullable();
            $t->string('currency', 3)->default('PLN');
            $t->unsignedBigInteger('goal_amount')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->boolean('allow_one_time')->default(true);
            $t->boolean('allow_recurring')->default(false);
            $t->string('default_frequency', 10)->default('one_time');
            $t->unsignedInteger('min_amount')->default(500);
            $t->unsignedInteger('max_amount')->default(10000000);
            $t->unsignedInteger('default_amount')->nullable();
            $t->boolean('allow_custom_amount')->default(true);
            $t->json('gateways')->nullable();
            $t->string('external_url', 500)->nullable();
            $t->text('embed_code')->nullable();
            $t->boolean('offline_enabled')->default(false);
            $t->json('bank_account_ids')->nullable();
            $t->string('blik_phone', 20)->nullable();
            $t->string('blik_phone_name', 120)->nullable();
            $t->boolean('ticker_enabled')->default(false);
            $t->unsignedTinyInteger('ticker_limit')->default(5);
            $t->boolean('show_donors_count')->default(true);
            $t->boolean('rewards_enabled')->default(false);
            $t->json('reward_description')->nullable();
            $t->unsignedInteger('reward_min_amount')->nullable();
            $t->unsignedBigInteger('raised_amount')->default(0);   // online + zewnętrzne, przeliczane
            $t->unsignedInteger('donors_count')->default(0);
            $t->timestamps();
        });

        Schema::create('dn_impact_tiers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_id')->constrained('dn_campaigns')->cascadeOnDelete();
            $t->unsignedInteger('amount');
            $t->string('frequency', 10)->default('any'); // any|one_time|monthly
            $t->json('description')->nullable();
            $t->string('icon', 60)->nullable();
            $t->string('image_url', 500)->nullable();
            $t->boolean('is_default')->default(false);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('dn_donors', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->string('first_name', 100)->nullable();
            $t->string('last_name', 100)->nullable();
            $t->string('company', 160)->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('locale', 5)->default('pl');
            $t->timestamp('anonymized_at')->nullable();
            $t->timestamps();
        });

        Schema::create('dn_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('donor_id')->constrained('dn_donors')->cascadeOnDelete();
            $t->foreignId('campaign_id')->nullable()->constrained('dn_campaigns')->nullOnDelete();
            $t->string('gateway', 20);
            $t->unsignedInteger('amount');
            $t->string('currency', 3)->default('PLN');
            $t->string('interval', 10)->default('monthly');
            $t->string('status', 12)->default('pending'); // pending|active|past_due|cancelled
            $t->text('card_token')->nullable();           // zaszyfrowany
            $t->string('card_brand', 30)->nullable();
            $t->string('card_last4', 4)->nullable();
            $t->date('card_expires_at')->nullable();
            $t->timestamp('next_charge_at')->nullable();
            $t->unsignedTinyInteger('failed_attempts')->default(0);
            $t->string('last_failure', 500)->nullable();
            $t->timestamp('expiry_notified_at')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason', 255)->nullable();
            $t->timestamps();
            $t->index(['status', 'next_charge_at']);
        });

        Schema::create('dn_payments', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('campaign_id')->nullable()->constrained('dn_campaigns')->nullOnDelete();
            $t->foreignId('donor_id')->nullable()->constrained('dn_donors')->nullOnDelete();
            $t->foreignId('subscription_id')->nullable()->constrained('dn_subscriptions')->nullOnDelete();
            $t->string('gateway', 20);
            $t->string('session_id', 64)->unique();     // nasz identyfikator wysyłany do operatora
            $t->string('external_id', 120)->nullable(); // identyfikator transakcji u operatora
            $t->unsignedInteger('amount');
            $t->string('currency', 3)->default('PLN');
            $t->string('frequency', 10)->default('one_time'); // one_time|monthly
            $t->string('kind', 12)->default('initial');       // initial|renewal|card_update
            $t->string('status', 12)->default('pending');     // pending|completed|failed|refunded|cancelled
            $t->string('method', 30)->nullable();
            $t->boolean('is_anonymous')->default(false);
            $t->boolean('show_in_ticker')->default(false);
            $t->string('ticker_name', 60)->nullable();
            $t->json('consents')->nullable();
            $t->json('shipping')->nullable();
            $t->json('donor_snapshot')->nullable();
            $t->string('locale', 5)->default('pl');
            $t->string('ip', 45)->nullable();
            $t->string('failure_reason', 500)->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('refunded_at')->nullable();
            $t->timestamp('receipt_sent_at')->nullable();
            $t->timestamp('webhook_sent_at')->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
            // Idempotencja: ta sama transakcja operatora nigdy nie trafi do bazy dwa razy.
            $t->unique(['gateway', 'external_id']);
            $t->index(['status', 'paid_at']);
            $t->index(['campaign_id', 'status']);
        });

        // Pełny audyt: każda zmiana statusu z surowym payloadem.
        Schema::create('dn_payment_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained('dn_payments')->cascadeOnDelete();
            $t->string('from_status', 12)->nullable();
            $t->string('status', 12);
            $t->string('source', 20); // webhook|return|admin|system|gateway
            $t->longText('payload')->nullable();
            $t->string('note', 500)->nullable();
            $t->timestamp('created_at')->nullable();
        });

        // Surowe powiadomienia operatorów. Unikalny (gateway, event_key) — powtórzone powiadomienie nie jest przetwarzane drugi raz.
        Schema::create('dn_webhook_events', function (Blueprint $t) {
            $t->id();
            $t->string('gateway', 20);
            $t->string('event_key', 190);
            $t->string('external_id', 120)->nullable();
            $t->foreignId('payment_id')->nullable()->constrained('dn_payments')->nullOnDelete();
            $t->boolean('signature_valid')->default(false);
            $t->longText('payload');
            $t->json('headers')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->string('error', 500)->nullable();
            $t->timestamps();
            $t->unique(['gateway', 'event_key']);
        });

        // Środki zebrane poza CMS (wplacam.ngo.pl, Pomagam.pl, przelewy tradycyjne) doliczane do licznika.
        Schema::create('dn_external_contributions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_id')->constrained('dn_campaigns')->cascadeOnDelete();
            $t->string('source', 20)->default('other'); // wplacam|pomagam|offline|other
            $t->unsignedBigInteger('amount');
            $t->unsignedInteger('donors_count')->default(1);
            $t->date('contributed_on');
            $t->string('reference', 120)->nullable();
            $t->string('note', 255)->nullable();
            $t->timestamps();
            $t->unique(['campaign_id', 'source', 'reference']);
        });
    }

    public function down(): void
    {
        foreach (['dn_external_contributions', 'dn_webhook_events', 'dn_payment_events', 'dn_payments', 'dn_subscriptions',
            'dn_donors', 'dn_impact_tiers', 'dn_campaigns', 'dn_bank_accounts', 'dn_gateways', 'dn_texts', 'dn_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
