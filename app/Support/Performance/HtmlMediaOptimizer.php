<?php

namespace App\Support\Performance;

/**
 * Poprawki HTML w locie:
 *  - <img> i <iframe> bez atrybutu loading dostają loading="lazy", a <img> także decoding="async";
 *    pierwsze config('performance.media.eager_images') obrazy (logo, hero — kandydaci na LCP) zostają bez lazy,
 *    podobnie każdy element z data-no-lazy albo fetchpriority="high",
 *  - adresy zasobów statycznych (config('performance.cdn.paths')) w src, srcset, href, poster i url(...)
 *    dostają domenę CDN, gdy ustawiono CDN_URL.
 * Zawartość <script>, <style>, <template>, <textarea>, <pre> i <noscript> zostaje bez zmian (oprócz url() w <style>).
 */
class HtmlMediaOptimizer
{
    public static function optimize(string $html, ?string $appUrl = null): string
    {
        $lazy = (bool) config('performance.media.lazy', true);
        $cdn = rtrim((string) config('performance.cdn.url'), '/');
        if (! $lazy && $cdn === '') {
            return $html;
        }

        $preserved = [];
        $html = (string) preg_replace_callback(
            '#<(script|template|textarea|pre|noscript)\b[^>]*>.*?</\1\s*>#si',
            function (array $m) use (&$preserved): string {
                $key = "\x02MEDIA".count($preserved)."\x03";
                $preserved[$key] = $m[0];

                return $key;
            },
            $html,
        );

        if ($lazy) {
            $html = self::addLazyLoading($html, max(0, (int) config('performance.media.eager_images', 2)));
        }

        if ($cdn !== '') {
            $html = self::rewriteToCdn($html, $cdn, $appUrl ?? (string) config('app.url'));
        }

        return strtr($html, $preserved);
    }

    private static function addLazyLoading(string $html, int $eager): string
    {
        $seenImages = 0;

        return (string) preg_replace_callback('#<(img|iframe)\b([^>]*)>#i', function (array $m) use (&$seenImages, $eager): string {
            $tag = strtolower($m[1]);
            $attrs = $m[2];
            $selfClosing = str_ends_with(rtrim($attrs), '/');
            if ($selfClosing) {
                $attrs = substr(rtrim($attrs), 0, -1);
            }

            $isEager = $tag === 'img' && $seenImages++ < $eager;
            $optOut = preg_match('#\s(data-no-lazy|loading)\b|\sfetchpriority\s*=\s*["\']?high#i', $attrs) === 1;

            if (! $isEager && ! $optOut) {
                $attrs .= ' loading="lazy"';
            }
            if ($tag === 'img' && ! preg_match('#\sdecoding\s*=#i', $attrs)) {
                $attrs .= ' decoding="async"';
            }

            return '<'.$m[1].$attrs.($selfClosing ? ' />' : '>');
        }, $html);
    }

    private static function rewriteToCdn(string $html, string $cdn, string $appUrl): string
    {
        $paths = array_map(fn (string $p) => preg_quote('/'.trim($p, '/').'/', '#'), (array) config('performance.cdn.paths', []));
        if ($paths === []) {
            return $html;
        }

        $origin = preg_quote(rtrim($appUrl, '/'), '#');
        $url = '(?:'.($origin !== '' ? $origin : '(?!)').')?(?='.implode('|', $paths).')';

        // Atrybuty: src, href, poster, data-src i każdy adres w srcset.
        $html = (string) preg_replace_callback(
            '#(\s(?:src|href|poster|data-src|srcset|data-srcset)\s*=\s*)(["\'])(.*?)\2#si',
            fn (array $m) => $m[1].$m[2].preg_replace('#(^|[\s,])'.$url.'#', '$1'.$cdn, $m[3]).$m[2],
            $html,
        );

        // url(...) w style="" i <style>.
        return (string) preg_replace('#(url\(\s*["\']?)'.$url.'#i', '$1'.$cdn, $html);
    }
}
