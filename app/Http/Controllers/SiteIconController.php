<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Support\SiteIcon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Ikona i manifest aplikacji bieżącej witryny (witrynę rozpoznaje ResolveCurrentSite po domenie albo prefiksie ścieżki).
 * Witryna bez ikony dostaje 404 i manifest bez ikon. Trasy działają bez grupy „web” (bez sesji i ciasteczek),
 * więc przeglądarki i Cloudflare mogą trzymać pliki w pamięci podręcznej.
 */
class SiteIconController extends Controller
{
    private const CACHE = 'public, max-age=86400';

    public function favicon(): Response
    {
        $ico = SiteIcon::for(SiteSetting::current())?->favicon();

        return $ico === null
            ? $this->missing()
            : response($ico, 200, ['Content-Type' => 'image/x-icon', 'Cache-Control' => self::CACHE]);
    }

    /** Ikona iPhone'a i iPada (180 px): iOS pobiera /apple-touch-icon.png także bez znacznika w stronie. */
    public function appleTouchIcon(): Response
    {
        return $this->png(180);
    }

    /** Ikony aplikacji z manifestu (192 i 512 px); dawne adresy /img/pwa-icon-….png, więc działają też w sw.js. */
    public function appIcon(string $size): Response
    {
        return $this->png((int) $size);
    }

    public function manifest(): JsonResponse
    {
        $site = SiteSetting::current();
        $icon = SiteIcon::for($site);

        $manifest = [
            'name' => (string) $site->site_name,
            'short_name' => $this->shortName((string) $site->site_name),
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => $site->brandPalette()['color'],
            'description' => Str::limit((string) $site->meta_description, 100),
        ];

        if ($icon?->hasImage()) {
            foreach ([192, 512] as $size) {
                $manifest['icons'][] = [
                    'src' => route('site-icon.app', ['size' => $size, 'v' => $icon->version()]),
                    'sizes' => "{$size}x{$size}",
                    'type' => 'image/png',
                ];
            }
        }

        return response()->json($manifest, 200, ['Content-Type' => 'application/manifest+json'],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** Podpis pod ikoną na telefonie: skrót z cudzysłowu w nazwie (Fundacja … "FEER" → FEER), a bez niego cała nazwa. */
    private function shortName(string $name): string
    {
        return preg_match('/["„“«]\s*([^"„“”«»]{1,20}?)\s*["”“»]/u', $name, $m) ? $m[1] : trim($name);
    }

    private function png(int $size): Response
    {
        $png = SiteIcon::for(SiteSetting::current())?->png($size);

        return $png === null
            ? $this->missing()
            : response($png, 200, ['Content-Type' => 'image/png', 'Cache-Control' => self::CACHE]);
    }

    private function missing(): Response
    {
        return response('', 404, ['Cache-Control' => 'public, max-age=3600']);
    }
}
