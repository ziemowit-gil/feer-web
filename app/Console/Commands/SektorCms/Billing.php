<?php

namespace App\Console\Commands\SektorCms;

use App\Console\Commands\SektorCms\Concerns\RequiresTenancy;
use App\SaaS\Billing as BillingService;
use App\SaaS\Models\Activity;
use Carbon\Carbon;
use Illuminate\Console\Command;

class Billing extends Command
{
    use RequiresTenancy;

    protected $signature = 'sektorcms:billing {--date= : dzień przeglądu RRRR-MM-DD (domyślnie dziś)}';

    protected $description = 'Przegląd rozliczeń SektorCMS: koniec okresu próbnego, należności, zaległości i wstrzymanie po karencji';

    public function handle(BillingService $billing): int
    {
        if ($this->tenancyMissing()) {
            return self::FAILURE;
        }

        $date = $this->option('date') ? Carbon::parse($this->option('date'))->startOfDay() : null;
        $stats = $billing->run($date);
        Activity::record('operations.billing', 'Przegląd rozliczeń (konsola)', null, $stats);

        $this->info("Koniec próby: {$stats['trial_ended']}, nowe zaległości: {$stats['past_due']}, wstrzymane: {$stats['suspended']}.");

        return self::SUCCESS;
    }
}
