<?php

namespace App\SaaS\Ksef;

use App\SaaS\Models\Activity;
use App\SaaS\Models\Invoice;
use Illuminate\Support\Sleep;

/**
 * Wysyłka faktur do KSeF i odbiór wyniku: pending/error/rejected → sent (numer referencyjny sesji i faktury)
 * → accepted (numer KSeF i UPO) albo rejected (opis błędu z KSeF). Uruchamia komenda sektorcms:ksef i panel.
 */
class KsefSender
{
    public function __construct(private readonly KsefGateway $gateway, private readonly Invoicing $invoicing)
    {
    }

    public static function enabled(): bool
    {
        return (bool) config('sektorcms.ksef.enabled');
    }

    public function send(Invoice $invoice): void
    {
        if (! $invoice->canSend()) {
            return;
        }

        try {
            if ($invoice->ksef_status !== 'pending' || blank($invoice->xml)) {
                $this->invoicing->prepareRetry($invoice);
            }

            $result = $this->gateway->send($invoice->xml);
        } catch (\Throwable $e) {
            $invoice->update(['ksef_status' => 'error', 'ksef_error' => mb_substr($e->getMessage(), 0, 2000)]);
            Activity::record('invoice.ksef_error', "Nie wysłano faktury {$invoice->number} do KSeF: ".mb_substr($e->getMessage(), 0, 150), $invoice->tenant);

            return;
        }

        $invoice->update([
            'ksef_status' => 'sent',
            'ksef_session' => $result['session'],
            'ksef_reference' => $result['reference'],
            'ksef_number' => null,
            'ksef_error' => null,
            'upo' => null,
            'ksef_sent_at' => now(),
        ]);
    }

    /** Wysyłka z panelu albo komendy dla jednej faktury: KSeF zwykle nadaje numer w kilka sekund, więc chwilę czekamy. */
    public function sendAndWait(Invoice $invoice, int $attempts = 5, int $seconds = 2): void
    {
        $this->send($invoice);

        for ($i = 0; $i < $attempts && $invoice->refresh()->ksef_status === 'sent'; $i++) {
            Sleep::for($seconds)->seconds();
            $this->refresh($invoice);
        }
    }

    /** Wynik przetworzenia wysłanej faktury; kody 1xx to „w trakcie”, wtedy zostaje „sent”. */
    public function refresh(Invoice $invoice): void
    {
        if ($invoice->ksef_status === 'accepted' && $invoice->upo === null) {
            $this->fetchUpo($invoice);

            return;
        }

        if ($invoice->ksef_status !== 'sent' || blank($invoice->ksef_session) || blank($invoice->ksef_reference)) {
            return;
        }

        try {
            $status = $this->gateway->status($invoice->ksef_session, $invoice->ksef_reference);
        } catch (\Throwable $e) {
            $invoice->update(['ksef_error' => 'Nie udało się sprawdzić stanu: '.mb_substr($e->getMessage(), 0, 1500)]);

            return;
        }

        if ($status['code'] === 200 && filled($status['ksef_number'])) {
            $invoice->update([
                'ksef_status' => 'accepted',
                'ksef_number' => $status['ksef_number'],
                'ksef_error' => null,
                'ksef_accepted_at' => now(),
            ]);
            Activity::record('invoice.accepted', "Faktura {$invoice->number} w KSeF: {$status['ksef_number']}", $invoice->tenant);
            $this->fetchUpo($invoice);
        } elseif ($status['code'] >= 400) {
            $invoice->update(['ksef_status' => 'rejected', 'ksef_error' => mb_substr(self::rejectionMessage($status), 0, 2000)]);
            Activity::record('invoice.rejected', "KSeF odrzucił fakturę {$invoice->number}: ".mb_substr($status['description'], 0, 150), $invoice->tenant);
        }
    }

    /**
     * Wysyła oczekujące faktury i odbiera wyniki wysłanych.
     *
     * @return array{sent: int, accepted: int, rejected: int, errors: int}
     */
    public function run(bool $retry = false): array
    {
        $toSend = Invoice::query()->whereIn('ksef_status', $retry ? ['pending', 'error', 'rejected'] : ['pending'])->orderBy('id')->get();
        foreach ($toSend as $invoice) {
            $this->send($invoice);
        }

        if ($toSend->isNotEmpty()) {
            Sleep::for(5)->seconds();
        }

        $toCheck = Invoice::query()
            ->where(fn ($query) => $query->where('ksef_status', 'sent')
                ->orWhere(fn ($query) => $query->where('ksef_status', 'accepted')->whereNull('upo')->where('ksef_accepted_at', '>=', now()->subDays(30))))
            ->orderBy('id')->get();
        foreach ($toCheck as $invoice) {
            $this->refresh($invoice);
        }

        $ids = $toSend->modelKeys();
        $touched = Invoice::query()->whereIn('id', array_merge($toSend->modelKeys(), $toCheck->modelKeys()))->get();

        return [
            'sent' => $touched->whereIn('ksef_status', ['sent', 'accepted'])->whereIn('id', $ids)->count(),
            'accepted' => $touched->where('ksef_status', 'accepted')->count(),
            'rejected' => $touched->where('ksef_status', 'rejected')->count(),
            'errors' => $touched->where('ksef_status', 'error')->count(),
        ];
    }

    /** „440 Duplikat faktury. Faktura o numerze KSeF: … ” bez powtórzonego opisu, gdy szczegóły zaczynają się od niego. */
    private static function rejectionMessage(array $status): string
    {
        $description = trim((string) $status['description']);
        $details = array_values(array_filter(array_map('trim', $status['details'])));

        if ($details !== [] && $description !== '' && str_starts_with($details[0], $description)) {
            $description = '';
        }

        $sentences = array_map(
            fn (string $part) => preg_match('/[.!?:]$/u', $part) ? $part : $part.'.',
            array_values(array_filter([$description, ...$details], fn ($part) => $part !== '')),
        );

        return trim($status['code'].' '.implode(' ', $sentences));
    }

    private function fetchUpo(Invoice $invoice): void
    {
        $upo = rescue(fn () => $this->gateway->upo($invoice->ksef_session, $invoice->ksef_reference), null, false);

        if ($upo !== null) {
            $invoice->update(['upo' => $upo]);
        }
    }
}
