<?php

declare(strict_types=1);

namespace Modules\Donations\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Modules\Donations\Models\Payment;
use Modules\Donations\Services\Settings;

/**
 * Webhook wychodzący po opłaceniu wpłaty (Mautic, CRM, Zapier…). Treść JSON podpisana HMAC-SHA256
 * sekretem z panelu w nagłówku X-Donations-Signature: sha256=<hex>.
 */
class SendOutgoingWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public array $backoff = [60, 300, 900, 3600];

    public function __construct(public int $paymentId) {}

    public static function payload(Payment $p): array
    {
        return [
            'event' => 'donation.completed',
            'id' => $p->uuid,
            'reference' => $p->session_id,
            'amount' => $p->amount / 100,
            'amount_minor' => $p->amount,
            'currency' => $p->currency,
            'frequency' => $p->frequency,
            'kind' => $p->kind,
            'gateway' => $p->gateway,
            'method' => $p->method,
            'paid_at' => $p->paid_at?->toIso8601String(),
            'campaign' => $p->campaign ? ['id' => $p->campaign->id, 'slug' => $p->campaign->slug, 'title' => $p->campaign->tr('title', 'pl')] : null,
            'donor' => [
                'email' => $p->snapshot('email'),
                'first_name' => $p->snapshot('first_name'),
                'last_name' => $p->snapshot('last_name'),
                'marketing_consent' => (bool) data_get($p->consents, 'marketing', false),
                'locale' => $p->locale,
            ],
            'subscription_id' => $p->subscription?->uuid,
        ];
    }

    public function handle(): void
    {
        $payment = Payment::query()->with(['campaign', 'subscription'])->find($this->paymentId);
        $url = (string) Settings::get('webhook_url');
        if (! $payment || $payment->status !== 'completed' || $payment->webhook_sent_at || $url === '') {
            return;
        }
        $body = json_encode(self::payload($payment), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $signature = hash_hmac('sha256', $body, (string) Settings::get('webhook_secret'));

        Http::timeout(10)->withHeaders([
            'X-Donations-Signature' => 'sha256=' . $signature,
            'X-Donations-Event' => 'donation.completed',
        ])->withBody($body, 'application/json')->post($url)->throw();

        $payment->forceFill(['webhook_sent_at' => now()])->saveQuietly();
    }
}
