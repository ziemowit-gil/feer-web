<?php

namespace App\Console\Commands\SektorCms;

use App\Console\Commands\SektorCms\Concerns\RequiresTenancy;
use App\SaaS\Ksef\KsefSender;
use App\SaaS\Models\Invoice;
use Illuminate\Console\Command;

class Ksef extends Command
{
    use RequiresTenancy;

    protected $signature = 'sektorcms:ksef
        {--invoice= : numer albo id jednej faktury}
        {--retry : wyślij ponownie także faktury z błędem i odrzucone}';

    protected $description = 'Wysyła faktury SektorCMS do KSeF i pobiera numery KSeF oraz UPO';

    public function handle(KsefSender $sender): int
    {
        if ($this->tenancyMissing()) {
            return self::FAILURE;
        }

        if (! KsefSender::enabled()) {
            $this->error('Wysyłka do KSeF jest wyłączona (SEKTORCMS_KSEF=false).');

            return self::FAILURE;
        }

        if ($key = $this->option('invoice')) {
            $invoice = Invoice::query()->where('number', $key)->orWhere('id', ctype_digit((string) $key) ? (int) $key : 0)->first();

            if (! $invoice) {
                $this->error("Nie ma faktury „{$key}”.");

                return self::FAILURE;
            }

            $sender->send($invoice);
            $sender->refresh($invoice->refresh());
            $invoice->refresh();
            $this->line("{$invoice->number}: {$invoice->statusLabel()}".($invoice->ksef_number ? ", {$invoice->ksef_number}" : '').($invoice->ksef_error ? " ({$invoice->ksef_error})" : ''));

            return $invoice->needsAttention() ? self::FAILURE : self::SUCCESS;
        }

        $stats = $sender->run((bool) $this->option('retry'));
        $this->info("Wysłane: {$stats['sent']}, w KSeF: {$stats['accepted']}, odrzucone: {$stats['rejected']}, błędy: {$stats['errors']}.");

        return self::SUCCESS;
    }
}
