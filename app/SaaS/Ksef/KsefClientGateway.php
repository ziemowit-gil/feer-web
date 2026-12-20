<?php

namespace App\SaaS\Ksef;

use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use N1ebieski\KSEFClient\ClientBuilder;
use N1ebieski\KSEFClient\Contracts\Resources\ClientResourceInterface;
use N1ebieski\KSEFClient\Factories\EncryptionKeyFactory;
use N1ebieski\KSEFClient\Requests\Sessions\Online\Send\SendXmlRequest;
use N1ebieski\KSEFClient\ValueObjects\Mode;
use N1ebieski\KSEFClient\ValueObjects\Requests\ReferenceNumber;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\FormCode;

/** KSeF przez n1ebieski/ksef-php-client: logowanie tokenem albo certyfikatem sprzedawcy (config sektorcms.ksef). */
class KsefClientGateway implements KsefGateway
{
    private ?ClientResourceInterface $client = null;

    public function send(string $xml): array
    {
        $online = $this->client()->sessions()->online();
        $session = (string) $online->open(['formCode' => FormCode::Fa3->value])->object()->referenceNumber;

        try {
            $sent = $online->send(new SendXmlRequest(
                referenceNumber: ReferenceNumber::from($session),
                faktura: $xml,
            ))->object();
        } finally {
            rescue(fn () => $online->close(['referenceNumber' => $session]), null, false);
        }

        return ['session' => $session, 'reference' => (string) $sent->referenceNumber];
    }

    public function status(string $session, string $reference): array
    {
        $response = $this->client()->sessions()->invoices()->status([
            'referenceNumber' => $session,
            'invoiceReferenceNumber' => $reference,
        ])->object();

        return [
            'code' => (int) ($response->status->code ?? 0),
            'description' => (string) ($response->status->description ?? ''),
            'details' => array_values(array_map('strval', (array) ($response->status->details ?? []))),
            'ksef_number' => isset($response->ksefNumber) ? (string) $response->ksefNumber : null,
        ];
    }

    public function upo(string $session, string $reference): ?string
    {
        $body = $this->client()->sessions()->invoices()->upo([
            'referenceNumber' => $session,
            'invoiceReferenceNumber' => $reference,
        ])->body();

        return trim($body) === '' ? null : $body;
    }

    private function client(): ClientResourceInterface
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $config = (array) config('sektorcms.ksef', []);
        $nip = Invoicing::normalizeNip(config('sektorcms.invoices.seller.nip'));

        if (! Invoicing::validNip($nip)) {
            throw new InvoiceException('Brak poprawnego NIP sprzedawcy (SEKTORCMS_SELLER_NIP).');
        }

        $builder = (new ClientBuilder())
            ->withMode(Mode::tryFrom((string) ($config['mode'] ?? 'test')) ?? Mode::Test)
            ->withIdentifier($nip)
            ->withEncryptionKey(EncryptionKeyFactory::makeRandom())
            ->withValidateXml(true)
            ->withLogger(new Logger('ksef', [new StreamHandler(storage_path('logs/ksef.log'), Level::Warning)]));

        if (filled($config['certificate_path'] ?? null)) {
            $builder = $builder->withCertificatePath((string) $config['certificate_path'], (string) ($config['certificate_passphrase'] ?? ''));
        } elseif (filled($config['token'] ?? null)) {
            $builder = $builder->withKsefToken((string) $config['token']);
        } else {
            throw new InvoiceException('Brak tokenu KSeF (SEKTORCMS_KSEF_TOKEN) albo certyfikatu (SEKTORCMS_KSEF_CERTIFICATE).');
        }

        return $this->client = $builder->build();
    }
}
