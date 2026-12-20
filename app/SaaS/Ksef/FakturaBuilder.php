<?php

namespace App\SaaS\Ksef;

use App\SaaS\Models\Invoice;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\Faktura;
use N1ebieski\KSEFClient\Exceptions\XmlValidationException;
use N1ebieski\KSEFClient\Validator\Rules\Xml\SchemaRule;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\FormCode;
use N1ebieski\KSEFClient\ValueObjects\SchemaPath;

/** Faktura FA(3) z danych zapisanych w App\SaaS\Models\Invoice (DTO i XML z n1ebieski/ksef-php-client). */
class FakturaBuilder
{
    /** Kody formy płatności FA(3); pozostałe sposoby idą jako „płatność inna” z opisem. */
    private const PAYMENT_FORMS = ['gotowka' => '1', 'przelew' => '6'];

    public function xml(Invoice $invoice): string
    {
        try {
            return Faktura::from($this->data($invoice))->toXml();
        } catch (InvoiceException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new InvoiceException('Nie udało się zbudować faktury FA(3): '.mb_substr($e->getMessage(), 0, 400), 0, $e);
        }
    }

    /** Sprawdza XML schematem FA(3) dołączonym do biblioteki. */
    public function validate(string $xml): void
    {
        try {
            (new SchemaRule(SchemaPath::from(FormCode::Fa3->getSchemaPath())))->handle($xml);
        } catch (XmlValidationException $e) {
            $errors = collect(is_array($e->context) ? ($e->context['errors'] ?? []) : [])
                ->map(fn ($error) => trim((string) ($error->message ?? $error)))
                ->filter()->unique()->take(3)->implode(' ');

            throw new InvoiceException('Faktura nie spełnia schematu FA(3). '.$errors, 0, $e);
        }
    }

    /** @return array<string, mixed> */
    public function data(Invoice $invoice): array
    {
        $seller = $invoice->seller;
        $buyer = $invoice->buyer;
        $rate = $invoice->vat_rate;

        $fa = [
            'kodWaluty' => 'PLN',
            'p_1' => $invoice->issued_on->toDateString(),
            'p_2' => $invoice->number,
        ];

        if (filled($seller['place'] ?? null)) {
            $fa['p_1M'] = $seller['place'];
        }

        if ($invoice->period_from && $invoice->period_to) {
            $fa['p_6Group'] = ['okresFa' => ['p_6_Od' => $invoice->period_from->toDateString(), 'p_6_Do' => $invoice->period_to->toDateString()]];
        } elseif ($invoice->paid_on && ! $invoice->paid_on->isSameDay($invoice->issued_on)) {
            $fa['p_6Group'] = ['p_6' => $invoice->paid_on->toDateString()];
        }

        $net = self::amount($invoice->amount_net);
        $vat = self::amount($invoice->amount_vat);

        $fa += match ($rate) {
            '23' => ['p_13_1Group' => ['p_13_1' => $net, 'p_14_1' => $vat]],
            '8' => ['p_13_2Group' => ['p_13_2' => $net, 'p_14_2' => $vat]],
            '5' => ['p_13_3Group' => ['p_13_3' => $net, 'p_14_3' => $vat]],
            '0 KR' => ['p_13_6_1' => $net],
            'zw' => ['p_13_7' => $net],
            default => throw new InvoiceException("Stawka VAT „{$rate}” nie jest obsługiwana na fakturze."),
        };

        $fa['p_15'] = self::amount($invoice->amount_gross);

        if ($rate === 'zw') {
            $fa['adnotacje'] = ['zwolnienie' => ['p_19Group' => ['p_19ABCGroup' => ['p_19A' => (string) $seller['vat_exemption']], 'p_19' => '1']]];
        }

        $fa['rodzajFaktury'] = 'VAT';
        $fa['faWiersz'] = [[
            'nrWierszaFa' => 1,
            'p_7' => mb_substr($invoice->description, 0, 512),
            'p_8A' => 'usł.',
            'p_8B' => 1,
            'p_9A' => $net,
            'p_11' => $net,
            'p_12' => $rate,
        ]];
        $fa['platnosc'] = $this->payment($invoice);

        $data = [
            'naglowek' => ['wariantFormularza' => 'FA (3)', 'systemInfo' => 'SektorCMS'],
            'podmiot1' => array_filter([
                'daneIdentyfikacyjne' => ['nip' => $seller['nip'], 'nazwa' => $seller['name']],
                'adres' => $this->address($seller),
                'daneKontaktowe' => $this->contact($seller),
            ]),
            'podmiot2' => array_filter([
                'daneIdentyfikacyjne' => [
                    'idGroup' => filled($buyer['nip'] ?? null) ? ['nip' => $buyer['nip']] : ['brakID' => '1'],
                    'nazwa' => $buyer['name'],
                ],
                'adres' => filled($buyer['address_line1'] ?? null) ? $this->address($buyer) : null,
                'daneKontaktowe' => $this->contact($buyer),
                'nrKlienta' => $buyer['client_number'] ?? null,
            ]),
            'fa' => $fa,
        ];

        if (filled($invoice->payment?->number)) {
            $data['stopka'] = ['informacje' => [['stopkaFaktury' => 'Należność '.$invoice->payment->number.'.']]];
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function payment(Invoice $invoice): array
    {
        $method = $invoice->payment_method ?: 'przelew';
        $form = isset(self::PAYMENT_FORMS[$method])
            ? ['formaPlatnosci' => self::PAYMENT_FORMS[$method]]
            : ['opisPlatnosci' => $method === 'online' ? 'Płatność online' : 'Inna', 'platnoscInna' => '1'];

        if ($invoice->paid_on) {
            return ['zaplataGroup' => ['zaplacono' => '1', 'dataZaplaty' => $invoice->paid_on->toDateString()], 'platnoscGroup' => $form];
        }

        $payment = ['platnoscGroup' => ['formaPlatnosci' => '6']];

        if ($invoice->due_on) {
            $payment = ['terminPlatnosci' => [['termin' => $invoice->due_on->toDateString()]]] + $payment;
        }

        $account = preg_replace('/\s+/', '', (string) ($invoice->seller['bank_account'] ?? ''));
        if ($account !== '') {
            $payment['rachunekBankowy'] = [['nrRBGroup' => ['nrRB' => preg_replace('/^PL/i', '', $account)]]];
        }

        return $payment;
    }

    /** @return array<string, string> */
    private function address(array $party): array
    {
        return array_filter([
            'kodKraju' => 'PL',
            'adresL1' => mb_substr((string) $party['address_line1'], 0, 512),
            'adresL2' => filled($party['address_line2'] ?? null) ? mb_substr((string) $party['address_line2'], 0, 512) : null,
        ]);
    }

    /** @return array<int, array<string, string>>|null */
    private function contact(array $party): ?array
    {
        $contact = array_filter([
            'email' => $party['email'] ?? null,
            'telefon' => $party['phone'] ?? null,
        ], fn ($value) => filled($value));

        return $contact ? [$contact] : null;
    }

    public static function amount(int $grosze): string
    {
        return number_format($grosze / 100, 2, '.', '');
    }
}
