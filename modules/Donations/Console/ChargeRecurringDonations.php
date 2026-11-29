<?php

declare(strict_types=1);

namespace Modules\Donations\Console;

use Illuminate\Console\Command;
use Modules\Donations\Services\SubscriptionService;

class ChargeRecurringDonations extends Command
{
    protected $signature = 'donations:charge-recurring';

    protected $description = 'Obciąża zapisane karty w terminie wpłat cyklicznych i ponawia nieudane obciążenia';

    public function handle(SubscriptionService $subscriptions): int
    {
        [$ok, $failed] = $subscriptions->chargeDue();
        $this->info("Obciążenia: udane/oczekujące {$ok}, nieudane {$failed}.");

        return self::SUCCESS;
    }
}
