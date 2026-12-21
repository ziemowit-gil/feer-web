<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Ikona witryny (Ustawienia → Ogólne → Ikona strony): kwadratowy obraz, z którego biblioteka mediów robi PNG
 * w rozmiarach z SIZES (SiteSetting::registerMediaConversions), i opcjonalny własny favicon.ico na małe rozmiary.
 * Każda witryna ma własną ikonę, witryna w sieci bez własnej dziedziczy ikonę witryny głównej (jak logo).
 * Pliki wydaje SiteIconController pod stałymi adresami: /favicon.ico, /apple-touch-icon.png, /img/pwa-icon-{192,512}.png.
 */
final class SiteIcon
{
    /** Rozmiary PNG (konwersje icon-{px}): klatki favicon.ico, ikona iPhone'a (180) i ikony aplikacji (192, 512). */
    public const SIZES = [16, 32, 48, 180, 192, 512];

    /** Klatki favicon.ico składanego z obrazu, gdy witryna nie ma własnego pliku .ico. */
    public const FAVICON_SIZES = [16, 32, 48];

    /** Najmniejszy bok wgrywanego obrazu: tyle ma największa ikona aplikacji. */
    public const MIN_SIZE = 512;

    private function __construct(
        private readonly ?Media $image,
        private readonly ?Media $favicon,
    ) {}

    /** Ikona witryny albo, gdy witryna w sieci nie ma własnej, ikona witryny głównej; null, gdy żadnej nie ma. */
    public static function for(SiteSetting $site): ?self
    {
        if ($own = self::ofSite($site)) {
            return $own;
        }
        if (! $site->parent_site_id) {
            return null;
        }

        $parent = $site->relationLoaded('parentSite') ? $site->parentSite : SiteSetting::query()->find($site->parent_site_id);

        return $parent ? self::ofSite($parent) : null;
    }

    private static function ofSite(SiteSetting $site): ?self
    {
        $image = $site->getFirstMedia('site_icon');
        $favicon = $site->getFirstMedia('site_favicon');

        return $image || $favicon ? new self($image, $favicon) : null;
    }

    /** Czy jest obraz ikony. Bez niego (sam favicon.ico) nie ma ikony iPhone'a ani ikon aplikacji. */
    public function hasImage(): bool
    {
        return $this->image !== null;
    }

    /** Znacznik do adresów (?v=…): nowa ikona to nowy adres, więc przeglądarki i Cloudflare nie podają starej. */
    public function version(): string
    {
        return substr(md5(($this->image?->id ?? 0).'-'.($this->favicon?->id ?? 0)), 0, 8);
    }

    /** Ikona PNG w rozmiarze z SIZES; null, gdy nie ma obrazu albo jego konwersji. */
    public function png(int $size): ?string
    {
        if (! $this->image || ! in_array($size, self::SIZES, true)) {
            return null;
        }

        return self::read($this->image, 'icon-'.$size);
    }

    /** Zawartość favicon.ico: własny plik witryny albo plik złożony z ikon 16, 32 i 48 px. */
    public function favicon(): ?string
    {
        if ($this->favicon && ($own = self::read($this->favicon)) !== null) {
            return $own;
        }

        $frames = [];
        foreach (self::FAVICON_SIZES as $size) {
            if (($png = $this->png($size)) !== null) {
                $frames[$size] = $png;
            }
        }

        return $frames ? self::ico($frames) : null;
    }

    /**
     * Plik .ico z klatek PNG (klatkę PNG czytają wszystkie przeglądarki i Windows od wersji Vista).
     *
     * @param  array<int, string>  $pngs  bok w pikselach => zawartość pliku PNG
     */
    public static function ico(array $pngs): string
    {
        $offset = 6 + 16 * count($pngs);
        $entries = '';
        $images = '';

        foreach ($pngs as $size => $png) {
            $side = $size >= 256 ? 0 : $size;
            $entries .= pack('CCCCvvVV', $side, $side, 0, 0, 1, 32, strlen($png), $offset);
            $images .= $png;
            $offset += strlen($png);
        }

        return pack('vvv', 0, 1, count($pngs)).$entries.$images;
    }

    private static function read(Media $media, string $conversion = ''): ?string
    {
        $disk = Storage::disk($conversion === '' ? $media->disk : ($media->conversions_disk ?: $media->disk));
        $path = $media->getPathRelativeToRoot($conversion);

        return $disk->exists($path) ? $disk->get($path) : null;
    }
}
