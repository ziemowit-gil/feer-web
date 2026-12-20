<?php

namespace App\Console\Commands\SektorCms\Concerns;

trait RequiresTenancy
{
    protected function tenancyMissing(): bool
    {
        if (config('sektorcms.tenancy')) {
            return false;
        }

        $this->error('To polecenie działa tylko w SektorCMS z wieloma instalacjami (SEKTORCMS_TENANCY=true).');

        return true;
    }
}
