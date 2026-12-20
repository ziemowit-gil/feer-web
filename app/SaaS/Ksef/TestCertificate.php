<?php

namespace App\SaaS\Ksef;

/**
 * Samopodpisany certyfikat pieczęci do środowiska testowego KSeF (api-test): organizationIdentifier „VATPL-<NIP>”,
 * klucz RSA 2048, SHA-256. Na środowiskach demo i produkcyjnym KSeF go nie przyjmie.
 */
class TestCertificate
{
    /** @return string zawartość pliku .p12 */
    public static function make(string $nip, string $passphrase, string $name = 'SektorCMS Test'): string
    {
        if (! Invoicing::validNip($nip)) {
            throw new InvoiceException("NIP „{$nip}” jest niepoprawny.");
        }

        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        $dn = ['countryName' => 'PL', 'organizationName' => $name, 'organizationIdentifier' => 'VATPL-'.Invoicing::normalizeNip($nip), 'commonName' => $name];
        $csr = openssl_csr_new($dn, $key, ['digest_alg' => 'sha256']);
        $certificate = $csr === false ? false : openssl_csr_sign($csr, null, $key, 365, ['digest_alg' => 'sha256'], random_int(1, PHP_INT_MAX));

        if ($certificate === false || ! openssl_pkcs12_export($certificate, $pkcs12, $key, $passphrase)) {
            throw new InvoiceException('Nie udało się utworzyć certyfikatu: '.(openssl_error_string() ?: 'nieznany błąd OpenSSL'));
        }

        return $pkcs12;
    }

    /** Losowy poprawny NIP (dokumentacja KSeF zaleca losowe NIP-y na środowisku testowym, bo dane są wspólne). */
    public static function randomNip(): string
    {
        do {
            $nip = (string) random_int(1, 9);
            for ($i = 0; $i < 8; $i++) {
                $nip .= random_int(0, 9);
            }
            $sum = 0;
            foreach ([6, 5, 7, 2, 3, 4, 5, 6, 7] as $i => $weight) {
                $sum += $weight * (int) $nip[$i];
            }
        } while ($sum % 11 === 10);

        return $nip.($sum % 11);
    }
}
