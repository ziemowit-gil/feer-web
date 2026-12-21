<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Ikona strony FEER dla witryny głównej feer.org.pl (Ustawienia → Ogólne → Ikona strony): uścisk dłoni z logo,
 * biały na niebieskim #1559e0, jak na rezerwacje.feer.org.pl. Obraz 512 px (z niego ikona iPhone'a i aplikacji)
 * i favicon.ico 16/32/48 px z pogrubionymi liniami w 16 i 32 px. Instalacja innej organizacji jest pomijana.
 *
 * Uruchomienie: php84 artisan db:seed --class=FeerSiteIconSeeder --force
 */
class FeerSiteIconSeeder extends Seeder
{
    public function run(): void
    {
        $site = SiteSetting::main();

        if (! Str::contains((string) $site->site_name, 'FEER')) {
            $this->command?->warn("Witryna główna to nie FEER ({$site->site_name}), ikony nie ustawiam.");

            return;
        }

        $assets = database_path('seeders/assets/feer');
        $site->addMedia($assets.'/ikona-strony.png')->preservingOriginal()->usingName('Ikona strony FEER')->toMediaCollection('site_icon');
        $site->addMedia($assets.'/favicon.ico')->preservingOriginal()->usingName('favicon.ico FEER')->toMediaCollection('site_favicon');

        $this->command?->info('Ustawiono ikonę strony FEER (Ustawienia → Ogólne → Ikona strony).');
    }
}
