<?php

namespace App\Providers;

use App\Support\Blocks\Types\ChangesBlock;
use App\Support\ShortcodeParser;
use Illuminate\Support\ServiceProvider;

/** Moduł „Nowości i zmiany 2027”: rozwijanie shortcode'u [zmiany-2027:…] zapisanego przez blok „changes2027”. */
class OfferChangesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        ShortcodeParser::extend(ChangesBlock::DETECT, fn (string $content) => ChangesBlock::expand($content));
    }
}
