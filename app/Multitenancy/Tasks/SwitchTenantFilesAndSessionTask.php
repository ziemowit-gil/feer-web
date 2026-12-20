<?php

namespace App\Multitenancy\Tasks;

use App\Multitenancy\Tenant;
use Illuminate\Support\Facades\Storage;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Pliki każdej instalacji w osobnym katalogu, a ciasteczko sesji z osobną nazwą i ścieżką —
 * instalacje na app.sektorcms.pl dzielą jedną domenę, więc bez tego sesje by się mieszały.
 */
class SwitchTenantFilesAndSessionTask implements SwitchTenantTask
{
    private ?array $original = null;

    public function makeCurrent(IsTenant $tenant): void
    {
        /** @var Tenant $tenant */
        $this->original ??= [
            'filesystems.disks.local.root' => config('filesystems.disks.local.root'),
            'filesystems.disks.public.root' => config('filesystems.disks.public.root'),
            'filesystems.disks.public.url' => config('filesystems.disks.public.url'),
            'session.cookie' => config('session.cookie'),
            'session.path' => config('session.path'),
            'session.domain' => config('session.domain'),
        ];

        $key = $tenant->slug;
        $paths = $tenant->storagePaths();
        $publicUrl = rtrim((string) $this->original['filesystems.disks.public.url'], '/');

        config([
            'filesystems.disks.local.root' => $paths['private'],
            'filesystems.disks.public.root' => $paths['public'],
            'filesystems.disks.public.url' => $publicUrl.'/tenants/'.$key,
            'session.cookie' => 'sektorcms_'.str_replace('-', '_', $key).'_session',
            'session.path' => $tenant->domain && request()->getHost() === $tenant->domain ? '/' : '/'.$key,
            'session.domain' => null,
        ]);

        Storage::forgetDisk(['local', 'public']);
    }

    public function forgetCurrent(): void
    {
        if ($this->original === null) {
            return;
        }

        config($this->original);
        $this->original = null;
        Storage::forgetDisk(['local', 'public']);
    }
}
