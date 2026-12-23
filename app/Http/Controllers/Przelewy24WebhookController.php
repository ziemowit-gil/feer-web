<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\SklepOrder;
use App\Services\DonationService;
use App\Services\Przelewy24Client;
use App\Services\SklepOrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class Przelewy24WebhookController extends Controller
{
    public function __construct(
        private readonly Przelewy24Client $przelewy24,
        private readonly SklepOrderService $orders,
        private readonly DonationService $donations,
    ) {}

    public function handle(Request $request): Response
    {
        // Surowa treść: middleware Laravela przycina teksty i zamienia puste na null, a podpis obejmuje oryginał.
        $payload = json_decode($request->getContent(), true);
        $payload = is_array($payload) ? $payload : [];

        if (! $this->przelewy24->verifyWebhookSignature($payload)) {
            Log::warning('[Przelewy24] Webhook: nieprawidłowy podpis.');

            return response('', 200);
        }

        $sessionId = $payload['sessionId'] ?? null;
        $orderId = $payload['orderId'] ?? null;

        if (! $sessionId || ! $orderId) {
            return response('', 200);
        }

        // Jeden adres powiadomień dla wszystkich płatności — sessionId jest
        // unikalnym UUID-em, więc wystarczy sprawdzić, do którego rejestru należy.
        $donation = Donation::where('session_id', $sessionId)->first();
        if ($donation) {
            $this->donations->confirm($donation, (int) $orderId, $payload);

            return response('', 200);
        }

        $order = SklepOrder::where('session_id', $sessionId)->first();

        if (! $order) {
            Log::info("[Przelewy24] Webhook: nieznane zamówienie [{$sessionId}]");

            return response('', 200);
        }

        if ($this->przelewy24->confirmTransaction($order, (int) $orderId)) {
            $this->orders->fulfill($order, $payload);
        } else {
            $order->update(['status' => 'failed', 'payload' => $payload]);
        }

        return response('', 200);
    }
}
