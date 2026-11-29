<?php

declare(strict_types=1);

namespace Modules\Donations\Console;

use Illuminate\Console\Command;
use Modules\Donations\Services\SubscriptionService;

class NotifyExpiringCards extends Command
{
    protected $signature = 'donations:notify-expiring-cards';

    protected $description = 'Wysyła darczyńcom przypomnienia o kartach wygasających w ciągu 30 dni';

    public function handle(SubscriptionService $subscriptions): int
    {
        $this->info('Wysłane przypomnienia: ' . $subscriptions->notifyExpiring());

        return self::SUCCESS;
    }
}
