<?php

namespace Tests\Feature\Donations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Modules\Donations\Gateways\Przelewy24Gateway;
use Modules\Donations\Mail\DonationMail;
use Modules\Donations\Models\Donor;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\PaymentEvent;
use Modules\Donations\Models\Subscription;
use Modules\Donations\Models\WebhookEvent;
use Tests\TestCase;

/** Podpisy powiadomień PayU / Tpay / Przelewy24 i idempotencja księgowania. */
class DonationWebhookTest extends TestCase
{
    use RefreshDatabase, InteractsWithDonationsModule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootDonationsModule('pro');
        Mail::fake();
    }

    private function payment(string $gateway, array $attrs = []): Payment
    {
        $campaign = $this->campaign();
        $donor = Donor::query()->create(['email' => 'ania@example.com', 'first_name' => 'Ania']);

        return Payment::query()->create(array_merge([
            'campaign_id' => $campaign->id, 'donor_id' => $donor->id, 'gateway' => $gateway, 'amount' => 5000, 'currency' => 'PLN',
            'status' => 'pending', 'session_id' => 'DN-SESSION-1', 'donor_snapshot' => ['email' => 'ania@example.com', 'first_name' => 'Ania'],
        ], $attrs));
    }

    // ── Przelewy24 ────────────────────────────────────────────────────────

    private function p24Notification(array $override = []): array
    {
        $data = array_merge(['merchantId' => 1111, 'posId' => 1111, 'sessionId' => 'DN-SESSION-1', 'amount' => 5000, 'originAmount' => 5000,
            'currency' => 'PLN', 'orderId' => 987654, 'methodId' => 154, 'statement' => 'p24-A1'], $override);
        $data['sign'] = Przelewy24Gateway::sign([
            'merchantId' => $data['merchantId'], 'posId' => $data['posId'], 'sessionId' => $data['sessionId'], 'amount' => $data['amount'],
            'originAmount' => $data['originAmount'], 'currency' => $data['currency'], 'orderId' => $data['orderId'], 'methodId' => $data['methodId'],
            'statement' => $data['statement'], 'crc' => $override['_crc'] ?? 'crc-secret',
        ]);
        unset($data['_crc']);

        return $data;
    }

    public function test_p24_valid_notification_is_verified_and_completes_payment(): void
    {
        $this->gateway('p24', ['merchant_id' => '1111', 'pos_id' => '1111', 'crc' => 'crc-secret', 'api_key' => 'k']);
        $payment = $this->payment('p24');
        Http::fake(['sandbox.przelewy24.pl/api/v1/transaction/verify' => Http::response(['data' => ['status' => 'success']])]);

        $this->postJson(route('donations.webhook', 'p24'), $this->p24Notification())->assertOk();

        $payment->refresh();
        $this->assertSame('completed', $payment->status);
        $this->assertSame('987654', $payment->external_id);
        $this->assertNotNull($payment->paid_at);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'transaction/verify') && $r['sign'] === Przelewy24Gateway::sign([
            'sessionId' => 'DN-SESSION-1', 'orderId' => 987654, 'amount' => 5000, 'currency' => 'PLN', 'crc' => 'crc-secret']));
        Mail::assertSent(DonationMail::class, fn ($m) => $m->hasTo('ania@example.com'));
        $this->assertSame(5000, $payment->campaign->fresh()->raised_amount);
    }

    public function test_p24_wrong_checksum_is_rejected_and_logged(): void
    {
        $this->gateway('p24', ['merchant_id' => '1111', 'pos_id' => '1111', 'crc' => 'crc-secret', 'api_key' => 'k']);
        $payment = $this->payment('p24');
        Http::fake();

        $this->postJson(route('donations.webhook', 'p24'), $this->p24Notification(['_crc' => 'forged']))->assertStatus(400);

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertDatabaseHas('dn_webhook_events', ['gateway' => 'p24', 'signature_valid' => false]);
        Http::assertNothingSent();
    }

    public function test_p24_failed_verify_does_not_complete(): void
    {
        $this->gateway('p24', ['merchant_id' => '1111', 'pos_id' => '1111', 'crc' => 'crc-secret', 'api_key' => 'k']);
        $payment = $this->payment('p24');
        Http::fake(['*' => Http::response(['error' => 'Invalid'], 400)]);

        $this->postJson(route('donations.webhook', 'p24'), $this->p24Notification())->assertStatus(400);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_duplicate_notifications_book_the_payment_only_once(): void
    {
        $this->gateway('p24', ['merchant_id' => '1111', 'pos_id' => '1111', 'crc' => 'crc-secret', 'api_key' => 'k']);
        $payment = $this->payment('p24');
        Http::fake(['*' => Http::response(['data' => ['status' => 'success']])]);
        $body = $this->p24Notification();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson(route('donations.webhook', 'p24'), $body)->assertOk();
        }

        $this->assertSame(1, WebhookEvent::query()->where('gateway', 'p24')->count());
        $this->assertSame(1, PaymentEvent::query()->where('payment_id', $payment->id)->where('status', 'completed')->count());
        Mail::assertSent(DonationMail::class, 1);
        $this->assertSame(5000, $payment->campaign->fresh()->raised_amount);
        Http::assertSentCount(1); // verify wywołany raz
    }

    public function test_amount_mismatch_is_rejected(): void
    {
        $this->gateway('p24', ['merchant_id' => '1111', 'pos_id' => '1111', 'crc' => 'crc-secret', 'api_key' => 'k']);
        $payment = $this->payment('p24');
        Http::fake();

        $this->postJson(route('donations.webhook', 'p24'), $this->p24Notification(['amount' => 100, 'originAmount' => 100]))->assertStatus(400);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_same_external_transaction_cannot_be_assigned_to_two_payments(): void
    {
        $this->gateway('p24', ['merchant_id' => '1111', 'pos_id' => '1111', 'crc' => 'crc-secret', 'api_key' => 'k']);
        $first = $this->payment('p24', ['external_id' => '987654', 'status' => 'completed', 'session_id' => 'DN-OTHER']);
        $second = Payment::query()->create(['campaign_id' => $first->campaign_id, 'gateway' => 'p24', 'amount' => 5000, 'session_id' => 'DN-SESSION-1', 'status' => 'pending']);
        Http::fake(['*' => Http::response(['data' => ['status' => 'success']])]);

        $this->postJson(route('donations.webhook', 'p24'), $this->p24Notification())->assertStatus(409);
        $this->assertSame('pending', $second->fresh()->status);
    }

    // ── PayU ─────────────────────────────────────────────────────────────

    private function payuBody(string $status = 'COMPLETED', array $payMethod = []): string
    {
        return json_encode(['order' => array_filter(['orderId' => 'PAYU-ORDER-1', 'extOrderId' => 'DN-SESSION-1', 'status' => $status,
            'totalAmount' => '5000', 'currencyCode' => 'PLN', 'payMethod' => $payMethod ?: null])]);
    }

    public function test_payu_md5_signature_is_accepted(): void
    {
        $this->gateway('payu', ['pos_id' => '300746', 'second_key' => 'b6ca15b0d1020e8094d9b5f8d163db54', 'client_id' => 'x', 'client_secret' => 'y']);
        $payment = $this->payment('payu');
        $body = $this->payuBody();
        $sig = md5($body . 'b6ca15b0d1020e8094d9b5f8d163db54');

        $this->call('POST', route('donations.webhook', 'payu'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_OPENPAYU_SIGNATURE' => "sender=checkout;signature={$sig};algorithm=MD5;content=DOCUMENT"], $body)->assertOk();

        $this->assertSame('completed', $payment->fresh()->status);
        $this->assertSame('PAYU-ORDER-1', $payment->fresh()->external_id);
    }

    public function test_payu_invalid_signature_is_rejected(): void
    {
        $this->gateway('payu', ['pos_id' => '300746', 'second_key' => 'secret', 'client_id' => 'x', 'client_secret' => 'y']);
        $payment = $this->payment('payu');
        $body = $this->payuBody();

        $this->call('POST', route('donations.webhook', 'payu'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_OPENPAYU_SIGNATURE' => 'sender=checkout;signature=' . md5('x') . ';algorithm=MD5'], $body)->assertStatus(400);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_payu_first_recurring_payment_stores_card_and_activates_subscription(): void
    {
        $this->gateway('payu', ['pos_id' => '300746', 'second_key' => 'k2', 'client_id' => 'x', 'client_secret' => 'y']);
        $payment = $this->payment('payu', ['frequency' => 'monthly']);
        $sub = Subscription::query()->create(['donor_id' => $payment->donor_id, 'campaign_id' => $payment->campaign_id, 'gateway' => 'payu', 'amount' => 5000, 'status' => 'pending']);
        $payment->update(['subscription_id' => $sub->id]);
        $body = $this->payuBody('COMPLETED', ['type' => 'CARD_TOKEN', 'value' => 'TOKC_ABC123', 'card' => ['number' => '424242******4242', 'expirationMonth' => 12, 'expirationYear' => 2029, 'brand' => 'VISA']]);
        $sig = hash('sha256', $body . 'k2');

        $this->call('POST', route('donations.webhook', 'payu'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_OPENPAYU_SIGNATURE' => "signature={$sig};algorithm=SHA-256"], $body)->assertOk();

        $sub->refresh();
        $this->assertSame('active', $sub->status);
        $this->assertSame('TOKC_ABC123', $sub->card_token);
        $this->assertSame('4242', $sub->card_last4);
        $this->assertSame('2029-12', $sub->card_expires_at->format('Y-m'));
        $this->assertTrue($sub->next_charge_at->isAfter(now()->addDays(27)));
    }

    // ── Tpay (JWS) ───────────────────────────────────────────────────────

    /** Własne CA i certyfikat podpisujący — tak jak Tpay, tylko lokalnie. */
    private function tpayPki(): array
    {
        $rootKey = openssl_pkey_new(['private_key_bits' => 2048]);
        $rootCsr = openssl_csr_new(['commonName' => 'Test Tpay Root'], $rootKey);
        $rootCert = openssl_csr_sign($rootCsr, null, $rootKey, 30);
        $leafKey = openssl_pkey_new(['private_key_bits' => 2048]);
        $leafCsr = openssl_csr_new(['commonName' => 'Test Tpay JWS'], $leafKey);
        $leafCert = openssl_csr_sign($leafCsr, $rootCert, $rootKey, 30);
        openssl_x509_export($rootCert, $rootPem);
        openssl_x509_export($leafCert, $leafPem);

        return [$rootPem, $leafPem, $leafKey];
    }

    private function jws(string $body, $key, string $x5u = 'https://secure.sandbox.tpay.com/x509/notifications-jws.pem'): string
    {
        $b64 = fn ($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $header = $b64(json_encode(['alg' => 'RS256', 'x5u' => $x5u]));
        openssl_sign($header . '.' . $b64($body), $sig, $key, OPENSSL_ALGO_SHA256);

        return $header . '..' . $b64($sig);
    }

    private function tpayBody(string $status = 'TRUE'): string
    {
        $data = ['id' => '01', 'tr_id' => 'TR-ABC-1', 'tr_date' => '2026-11-29 12:00:00', 'tr_crc' => 'DN-SESSION-1', 'tr_amount' => '50.00', 'tr_paid' => '50.00',
            'tr_desc' => 'Darowizna', 'tr_status' => $status, 'tr_error' => 'none', 'tr_email' => 'ania@example.com'];
        $data['md5sum'] = md5($data['id'] . $data['tr_id'] . $data['tr_amount'] . $data['tr_crc'] . 'sec-code');

        return http_build_query($data);
    }

    public function test_tpay_jws_signed_notification_completes_payment(): void
    {
        [$rootPem, $leafPem, $leafKey] = $this->tpayPki();
        Http::fake([
            'secure.tpay.com/x509/tpay-jws-root.pem' => Http::response($rootPem),
            'secure.sandbox.tpay.com/x509/notifications-jws.pem' => Http::response($leafPem),
        ]);
        $this->gateway('tpay', ['merchant_id' => '01', 'client_id' => 'c', 'client_secret' => 's', 'security_code' => 'sec-code']);
        $payment = $this->payment('tpay');
        $body = $this->tpayBody();

        $res = $this->call('POST', route('donations.webhook', 'tpay'), [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded', 'HTTP_X_JWS_SIGNATURE' => $this->jws($body, $leafKey)], $body);

        $res->assertOk();
        $this->assertSame('TRUE', $res->getContent());
        $this->assertSame('completed', $payment->fresh()->status);
    }

    public function test_tpay_signature_from_foreign_key_is_rejected(): void
    {
        [$rootPem, $leafPem] = $this->tpayPki();
        $foreignKey = openssl_pkey_new(['private_key_bits' => 2048]);
        Http::fake([
            'secure.tpay.com/x509/tpay-jws-root.pem' => Http::response($rootPem),
            'secure.sandbox.tpay.com/x509/notifications-jws.pem' => Http::response($leafPem),
        ]);
        $this->gateway('tpay', ['merchant_id' => '01', 'client_id' => 'c', 'client_secret' => 's', 'security_code' => 'sec-code']);
        $payment = $this->payment('tpay');
        $body = $this->tpayBody();

        $this->call('POST', route('donations.webhook', 'tpay'), [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded', 'HTTP_X_JWS_SIGNATURE' => $this->jws($body, $foreignKey)], $body)->assertStatus(400);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_tpay_certificate_outside_tpay_domain_is_rejected(): void
    {
        [, , $leafKey] = $this->tpayPki();
        Http::fake();
        $this->gateway('tpay', ['merchant_id' => '01', 'client_id' => 'c', 'client_secret' => 's']);
        $this->payment('tpay');
        $body = $this->tpayBody();

        $this->call('POST', route('donations.webhook', 'tpay'), [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded', 'HTTP_X_JWS_SIGNATURE' => $this->jws($body, $leafKey, 'https://evil.example.com/cert.pem')], $body)->assertStatus(400);
        Http::assertNothingSent();
    }

    public function test_refund_after_completion_recalculates_totals(): void
    {
        $this->gateway('payu', ['pos_id' => '1', 'second_key' => 'k2', 'client_id' => 'x', 'client_secret' => 'y']);
        $payment = $this->payment('payu');
        $send = function (string $status) {
            $body = $this->payuBody($status);
            $this->call('POST', route('donations.webhook', 'payu'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_OPENPAYU_SIGNATURE' => 'signature=' . md5($body . 'k2') . ';algorithm=MD5'], $body)->assertOk();
        };
        $send('COMPLETED');
        $this->assertSame(5000, $payment->campaign->fresh()->raised_amount);
        // Spóźnione „PENDING” po opłaceniu nie cofa statusu.
        $send('PENDING');
        $this->assertSame('completed', $payment->fresh()->status);

        $refundBody = json_encode(['orderId' => 'PAYU-ORDER-1', 'extOrderId' => 'DN-SESSION-1', 'refund' => ['refundId' => 'R1', 'status' => 'FINALIZED']]);
        $this->call('POST', route('donations.webhook', 'payu'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_OPENPAYU_SIGNATURE' => 'signature=' . md5($refundBody . 'k2') . ';algorithm=MD5'], $refundBody)->assertOk();

        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame(0, $payment->campaign->fresh()->raised_amount);
    }
}
