<?php

namespace App\Support;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Miniaturka pierwszej strony PDF jako JPEG (szerokość do 800 px).
 * Najpierw pdftoppm (poppler-utils), potem Imagick z obsługą PDF (Ghostscript).
 * Bez żadnego z nich zwraca null — wtedy miniaturkę może przysłać przeglądarka (pdf.js) z formularza.
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class PdfThumbnail
{
    public const WIDTH = 800;

    /** Tworzy plik JPEG w katalogu tymczasowym; zwraca jego ścieżkę albo null. */
    public static function generate(string $pdfPath): ?string
    {
        if (! is_file($pdfPath)) {
            return null;
        }

        return self::viaPdftoppm($pdfPath) ?? self::viaImagick($pdfPath);
    }

    /**
     * Zapisuje miniaturkę przysłaną z przeglądarki (data URL JPEG/PNG/WebP, do 2 MB).
     * Zwraca ścieżkę pliku tymczasowego albo null, gdy dane nie są obrazem.
     */
    public static function fromDataUrl(?string $dataUrl): ?string
    {
        if (! $dataUrl || ! preg_match('~^data:image/(jpeg|png|webp);base64,([A-Za-z0-9+/=]+)$~', $dataUrl, $m)) {
            return null;
        }

        $bytes = base64_decode($m[2], true);
        if ($bytes === false || strlen($bytes) > 2 * 1024 * 1024 || @getimagesizefromstring($bytes) === false) {
            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'pdfthumb').'.'.($m[1] === 'jpeg' ? 'jpg' : $m[1]);
        file_put_contents($path, $bytes);

        return $path;
    }

    private static function viaPdftoppm(string $pdfPath): ?string
    {
        $binary = (new ExecutableFinder)->find('pdftoppm', null, ['/opt/homebrew/bin', '/usr/local/bin', '/usr/bin']);
        if (! $binary) {
            return null;
        }

        $base = tempnam(sys_get_temp_dir(), 'pdfthumb');
        @unlink($base);

        $process = new Process([$binary, '-f', '1', '-l', '1', '-singlefile', '-jpeg', '-jpegopt', 'quality=82', '-scale-to-x', (string) self::WIDTH, '-scale-to-y', '-1', $pdfPath, $base]);
        $process->setTimeout(60);
        $process->run();

        $out = $base.'.jpg';

        return $process->isSuccessful() && is_file($out) && filesize($out) > 0 ? $out : null;
    }

    private static function viaImagick(string $pdfPath): ?string
    {
        if (! class_exists(\Imagick::class) || ! \Imagick::queryFormats('PDF')) {
            return null;
        }

        try {
            $img = new \Imagick;
            $img->setResolution(110, 110);
            $img->readImage($pdfPath.'[0]');
            $img->setImageBackgroundColor('white');
            $img = $img->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
            if ($img->getImageWidth() > self::WIDTH) {
                $img->thumbnailImage(self::WIDTH, 0);
            }
            $img->setImageFormat('jpeg');
            $img->setImageCompressionQuality(82);
            $img->stripImage();

            $path = tempnam(sys_get_temp_dir(), 'pdfthumb').'.jpg';
            $img->writeImage($path);
            $img->clear();

            return $path;
        } catch (\Throwable) {
            return null;
        }
    }
}
