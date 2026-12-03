<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

/**
 * Wyciąga tekst z załącznika do wyszukiwarki BIP: PDF (pdftotext z poppler-utils, a bez niego prosty
 * odczyt strumieni PDF w PHP), DOCX/ODT/XLSX/ODS (XML w archiwum ZIP), TXT/CSV. Pusty tekst z PDF-a
 * oznacza zwykle skan bez warstwy tekstowej (ostrzeżenie WCAG w panelu).
 */
final class AttachmentText
{
    private const MAX = 500000;

    public static function extract(string $path, string $extension): string
    {
        try {
            $text = match (strtolower($extension)) {
                'pdf' => self::pdf($path),
                'docx' => self::zipXml($path, ['word/document.xml']),
                'odt', 'ods' => self::zipXml($path, ['content.xml']),
                'xlsx' => self::zipXml($path, ['xl/sharedStrings.xml']),
                'txt', 'csv' => (string) file_get_contents($path, false, null, 0, self::MAX),
                default => '',
            };
        } catch (Throwable) {
            $text = '';
        }

        $text = preg_replace('/\s+/u', ' ', (string) $text) ?? '';

        return mb_substr(trim($text), 0, self::MAX);
    }

    private static function pdf(string $path): string
    {
        $binary = config('bip-module.pdftotext');
        if ($binary !== false) {
            $binary = $binary ?: (new ExecutableFinder)->find('pdftotext', null, ['/opt/homebrew/bin', '/usr/local/bin', '/usr/bin']);
        }
        if ($binary) {
            $process = new Process([$binary, '-enc', 'UTF-8', '-q', $path, '-']);
            $process->setTimeout(30);
            $process->run();
            if ($process->isSuccessful()) {
                return $process->getOutput();
            }
        }
        if (class_exists(\Smalot\PdfParser\Parser::class)) {
            return (new \Smalot\PdfParser\Parser)->parseFile($path)->getText();
        }

        return self::pdfFallback((string) file_get_contents($path));
    }

    /** Prosty odczyt tekstu PDF bez narzędzi: strumienie (także FlateDecode), operatory Tj/TJ. */
    private static function pdfFallback(string $raw): string
    {
        $out = [];
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $streams);
        foreach ($streams[1] as $stream) {
            $data = @gzuncompress($stream);
            if ($data === false) {
                $data = @gzinflate($stream) ?: $stream;
            }
            preg_match_all('/\((.*?)(?<!\\\\)\)\s*Tj|\[(.*?)\]\s*TJ/s', $data, $m, PREG_SET_ORDER);
            foreach ($m as $hit) {
                if (! empty($hit[1])) {
                    $out[] = stripcslashes($hit[1]);
                } elseif (! empty($hit[2])) {
                    preg_match_all('/\((.*?)(?<!\\\\)\)/s', $hit[2], $parts);
                    $out[] = stripcslashes(implode('', $parts[1]));
                }
            }
        }
        $text = implode(' ', $out);

        return mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'ISO-8859-2');
    }

    /** @param array<int, string> $entries */
    private static function zipXml(string $path, array $entries): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return '';
        }
        $text = '';
        foreach ($entries as $entry) {
            $xml = $zip->getFromName($entry);
            if ($xml !== false) {
                // Akapity i komórki rozdzielone spacją, żeby słowa się nie sklejały.
                $xml = preg_replace('/<\/(w:p|text:p|text:h|si|w:tc)>/', '$0 ', $xml);
                $text .= ' '.html_entity_decode(strip_tags((string) $xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }
        $zip->close();

        return $text;
    }
}
