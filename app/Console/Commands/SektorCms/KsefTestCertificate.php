<?php

namespace App\Console\Commands\SektorCms;

use App\SaaS\Ksef\Invoicing;
use App\SaaS\Ksef\TestCertificate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class KsefTestCertificate extends Command
{
    protected $signature = 'sektorcms:ksef-test-certificate {--nip= : NIP sprzedawcy (domyślnie losowy)}';

    protected $description = 'Tworzy samopodpisany certyfikat do testowego KSeF (api-test) i plik z ustawieniami do .env';

    public function handle(): int
    {
        if (config('sektorcms.ksef.mode', 'test') !== 'test') {
            $this->error('Certyfikat własny działa tylko w środowisku testowym KSeF (SEKTORCMS_KSEF_MODE=test).');

            return self::FAILURE;
        }

        $nip = Invoicing::normalizeNip($this->option('nip')) ?? TestCertificate::randomNip();

        if (! Invoicing::validNip($nip)) {
            $this->error("NIP „{$this->option('nip')}” jest niepoprawny.");

            return self::FAILURE;
        }

        $dir = storage_path('app/private/ksef-test');
        File::ensureDirectoryExists($dir, 0700);
        $passphrase = bin2hex(random_bytes(16));
        $certificate = $dir."/{$nip}.p12";
        $settings = $dir."/{$nip}.env";

        File::put($certificate, TestCertificate::make($nip, $passphrase));
        File::put($settings, implode("\n", [
            "SEKTORCMS_SELLER_NIP={$nip}",
            'SEKTORCMS_KSEF=true',
            'SEKTORCMS_KSEF_MODE=test',
            "SEKTORCMS_KSEF_CERTIFICATE={$certificate}",
            "SEKTORCMS_KSEF_CERTIFICATE_PASSPHRASE={$passphrase}",
        ])."\n");
        chmod($certificate, 0600);
        chmod($settings, 0600);

        $this->info("Certyfikat testowy KSeF dla NIP {$nip}: {$certificate}");
        $this->line("Ustawienia do .env są w pliku {$settings}. NIP sprzedawcy na fakturach musi być ten sam.");

        return self::SUCCESS;
    }
}
