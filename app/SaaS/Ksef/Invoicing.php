<?php

namespace App\SaaS\Ksef;

use App\SaaS\Models\Activity;
use App\SaaS\Models\Invoice;
use App\SaaS\Models\Payment;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Wystawia faktury FA(3) do należności: zapisuje dane sprzedawcy (config sektorcms.invoices) i nabywcy (klient
 * instalacji) z chwili wystawienia, buduje XML i sprawdza go schematem. Wysyłka do KSeF: App\SaaS\Ksef\KsefSender.
 */
class Invoicing
{
    public function __construct(private readonly FakturaBuilder $builder)
    {
    }

    public static function enabled(): bool
    {
        return (bool) config('sektorcms.invoices.enabled');
    }

    /** @return array<int, string> czego brakuje w danych sprzedawcy */
    public static function missingSellerData(): array
    {
        $seller = (array) config('sektorcms.invoices.seller', []);

        return array_values(array_filter([
            self::validNip($seller['nip'] ?? null) ? null : 'NIP sprzedawcy (SEKTORCMS_SELLER_NIP)',
            filled($seller['name'] ?? null) ? null : 'nazwa sprzedawcy (SEKTORCMS_SELLER_NAME)',
            filled($seller['address_line1'] ?? null) ? null : 'adres sprzedawcy (SEKTORCMS_SELLER_ADDRESS_LINE1)',
        ]));
    }

    public static function normalizeNip(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', preg_replace('/^\s*PL/i', '', (string) $value));

        return $digits === '' ? null : $digits;
    }

    public static function validNip(?string $value): bool
    {
        $nip = self::normalizeNip($value);

        if ($nip === null || strlen($nip) !== 10) {
            return false;
        }

        $sum = 0;
        foreach ([6, 5, 7, 2, 3, 4, 5, 6, 7] as $i => $weight) {
            $sum += $weight * (int) $nip[$i];
        }

        return $sum % 11 !== 10 && $sum % 11 === (int) $nip[9];
    }

    /** Faktura do należności (istniejąca albo nowa). */
    public function issueFor(Payment $payment, ?CarbonInterface $date = null): Invoice
    {
        if ($existing = Invoice::query()->where('payment_id', $payment->getKey())->first()) {
            return $existing;
        }

        if ($payment->status === 'cancelled') {
            throw new InvoiceException('Do anulowanej należności nie wystawia się faktury.');
        }

        if ($missing = self::missingSellerData()) {
            throw new InvoiceException('Brakuje danych sprzedawcy: '.implode(', ', $missing).'.');
        }

        $seller = $this->seller();
        $rate = $this->vatRate($payment, $seller);
        $buyer = $this->buyer($payment);
        $date ??= today();

        return DB::connection((new Invoice())->getConnectionName())->transaction(function () use ($payment, $seller, $rate, $buyer, $date) {
            $paid = $payment->status === 'paid';
            $vat = $rate === 'zw' ? 0 : $payment->amount_gross - $payment->amount_net;

            $invoice = Invoice::query()->create([
                'payment_id' => $payment->getKey(),
                'tenant_id' => $payment->tenant_id,
                'customer_id' => $payment->customer_id ?? $payment->tenant?->customer_id,
                'number' => Invoice::nextNumber($date),
                'issued_on' => $date->toDateString(),
                'seller' => $seller,
                'buyer' => $buyer,
                'description' => $payment->description,
                'period_from' => $payment->period_from,
                'period_to' => $payment->period_to,
                'amount_net' => $payment->amount_net,
                'amount_vat' => $vat,
                'amount_gross' => $payment->amount_net + $vat,
                'vat_rate' => $rate,
                'paid_on' => $paid ? ($payment->paid_at ?? $date)->toDateString() : null,
                'payment_method' => $paid ? $payment->method : null,
                'due_on' => $paid ? null : $payment->due_on,
                'ksef_status' => 'pending',
            ]);

            $invoice->setRelation('payment', $payment);
            $this->render($invoice);

            Activity::record('invoice.issued', "Wystawiono fakturę {$invoice->number} do {$payment->number}", $payment->tenant);

            return $invoice;
        });
    }

    /**
     * Ponowne przygotowanie faktury, której KSeF nie przyjął: aktualne dane sprzedawcy i nabywcy, data wystawienia
     * dzisiejsza, ten sam numer (faktura odrzucona nie istnieje w KSeF).
     */
    public function prepareRetry(Invoice $invoice): void
    {
        if ($missing = self::missingSellerData()) {
            throw new InvoiceException('Brakuje danych sprzedawcy: '.implode(', ', $missing).'.');
        }

        $attributes = ['seller' => $this->seller(), 'issued_on' => today()->toDateString()];

        if ($invoice->payment) {
            $attributes['buyer'] = $this->buyer($invoice->payment);
        }

        $invoice->update($attributes);
        $this->render($invoice);
    }

    public function render(Invoice $invoice): void
    {
        $xml = $this->builder->xml($invoice);
        $this->builder->validate($xml);
        $invoice->update(['xml' => $xml]);
    }

    /** @return array<string, string|null> */
    private function seller(): array
    {
        $config = (array) config('sektorcms.invoices.seller', []);

        return [
            'nip' => self::normalizeNip($config['nip'] ?? null),
            'name' => trim((string) $config['name']),
            'address_line1' => trim((string) $config['address_line1']),
            'address_line2' => filled($config['address_line2'] ?? null) ? trim((string) $config['address_line2']) : null,
            'email' => $config['email'] ?? null,
            'phone' => $config['phone'] ?? null,
            'bank_account' => $config['bank_account'] ?? null,
            'vat_exemption' => filled($config['vat_exemption'] ?? null) ? trim((string) $config['vat_exemption']) : null,
            'place' => config('sektorcms.invoices.place'),
        ];
    }

    private function vatRate(Payment $payment, array $seller): string
    {
        if ($seller['vat_exemption'] !== null) {
            if ((int) $payment->vat_rate !== 0) {
                throw new InvoiceException("Sprzedawca jest zwolniony z VAT, a należność {$payment->number} ma stawkę {$payment->vat_rate}%. Ustaw w planie VAT 0% i wystaw należność od nowa.");
            }

            return 'zw';
        }

        return match ((int) $payment->vat_rate) {
            23 => '23',
            8 => '8',
            5 => '5',
            0 => '0 KR',
            default => throw new InvoiceException("Stawka VAT {$payment->vat_rate}% nie jest obsługiwana na fakturze."),
        };
    }

    /** @return array<string, string|null> */
    private function buyer(Payment $payment): array
    {
        $customer = $payment->customer ?? $payment->tenant?->customer;
        $nip = self::normalizeNip($customer?->tax_id);

        if ($nip !== null && ! self::validNip($nip)) {
            throw new InvoiceException("NIP klienta „{$customer->tax_id}” jest niepoprawny. Popraw go w danych klienta.");
        }

        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $customer?->address) ?: [])));

        return [
            'name' => $customer?->name ?: ($payment->tenant?->name ?: 'Klient'),
            'nip' => $nip,
            'address_line1' => $lines[0] ?? null,
            'address_line2' => isset($lines[1]) ? implode(', ', array_slice($lines, 1)) : null,
            'email' => $customer?->email,
            'client_number' => $payment->tenant?->slug,
        ];
    }
}
