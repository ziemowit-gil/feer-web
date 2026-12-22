<?php

namespace App\Providers;

use App\Support\Blocks\Types\ChangesBlock;
use App\Support\SektorCmsComparison;
use App\Support\ShortcodeParser;
use Illuminate\Support\ServiceProvider;

/**
 * Wstawki rozwijane przy wyświetlaniu strony: [zmiany-2027:…] (blok „changes2027”) i [sektorcms-porownanie]
 * (porównanie wersji Free i Pro).
 */
class OfferChangesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        ShortcodeParser::extend(ChangesBlock::DETECT, fn (string $content) => ChangesBlock::expand($content));
        ShortcodeParser::extend(SektorCmsComparison::DETECT, fn (string $content) => SektorCmsComparison::expand($content));
    }
}
