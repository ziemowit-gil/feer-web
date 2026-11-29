<?php

declare(strict_types=1);

namespace Modules\Donations\Console;

use Illuminate\Console\Command;
use Modules\Donations\Services\DonationLicenseService;

class CheckDonationsLicense extends Command
{
    protected $signature = 'donations:license-check';

    protected $description = 'Sprawdza licencję modułu darowizn na serwerze licencji (z okresem karencji)';

    public function handle(DonationLicenseService $license): int
    {
        $state = $license->state(refresh: true);
        $this->line("Status: {$state['status']}, plan: " . ($state['plan'] ?? '—'));
        $this->line($state['message']);

        return self::SUCCESS;
    }
}
