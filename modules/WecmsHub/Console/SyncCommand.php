<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Console;

use Illuminate\Console\Command;
use Modules\WecmsHub\Support\HubClient;
use RuntimeException;

class SyncCommand extends Command
{
    protected $signature = 'wecms-hub:sync';

    protected $description = 'Synchronizuje licencje, usługi i płatności z usługą weCMS (licencje i płatności)';

    public function handle(): int
    {
        if (! HubClient::connected()) {
            $this->line('Instalacja nie jest połączona z usługą (brak tokenu) — pomijam.');

            return self::SUCCESS;
        }

        try {
            $s = HubClient::sync();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Połączono: '.$s['site']['name'].' ('.$s['site']['domain'].'), klient: '.$s['site']['customer']);
        foreach ($s['subscriptions'] as $sub) {
            $this->line(' - '.$sub['name'].': '.$sub['status_label'].($sub['expires_on'] ? ' do '.$sub['expires_on'] : ''));
        }
        $this->line('Płatności do zrobienia: '.count($s['orders']));

        return self::SUCCESS;
    }
}
