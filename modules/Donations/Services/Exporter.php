<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Illuminate\Database\Eloquent\Builder;
use Modules\Donations\Models\Payment;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Eksport wpłat do CSV (UTF-8 z BOM, średnik — Excel PL) i XLSX (ZipArchive, bez zależności). */
final class Exporter
{
    public const HEADERS = ['Numer', 'Data utworzenia', 'Data opłacenia', 'Status', 'Kwota', 'Waluta', 'Częstotliwość', 'Rodzaj', 'Bramka', 'Metoda',
        'ID u operatora', 'Kampania', 'E-mail', 'Imię', 'Nazwisko', 'Firma', 'Anonimowo', 'Zgoda marketing', 'Adres wysyłki', 'Test'];

    public static function filtered(array $f): Builder
    {
        return Payment::query()->with('campaign')
            ->when(empty($f['test']), fn ($q) => $q->where('is_test', false))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['gateway'] ?? null, fn ($q, $v) => $q->where('gateway', $v))
            ->when($f['campaign'] ?? null, fn ($q, $v) => $q->where('campaign_id', $v))
            ->when($f['frequency'] ?? null, fn ($q, $v) => $q->where('frequency', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v . ' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v . ' 23:59:59'))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('session_id', 'like', "%{$v}%")->orWhere('external_id', 'like', "%{$v}%")->orWhere('donor_snapshot', 'like', "%{$v}%")))
            ->latest('id');
    }

    public static function row(Payment $p): array
    {
        return [
            $p->session_id, $p->created_at?->format('Y-m-d H:i'), $p->paid_at?->format('Y-m-d H:i'), Payment::STATUSES[$p->status] ?? $p->status,
            number_format($p->amount / 100, 2, ',', ''), $p->currency, $p->frequency === 'monthly' ? 'co miesiąc' : 'jednorazowo', $p->kind,
            $p->gateway, $p->method, $p->external_id, $p->campaign?->tr('title', 'pl'), $p->snapshot('email'), $p->snapshot('first_name'),
            $p->snapshot('last_name'), $p->snapshot('company'), $p->is_anonymous ? 'tak' : 'nie', data_get($p->consents, 'marketing') ? 'tak' : 'nie',
            $p->shipping ? implode(', ', array_filter((array) $p->shipping)) : '',
            $p->is_test ? 'tak' : 'nie',
        ];
    }

    public static function csv(Builder $query, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::HEADERS, ';');
            $query->chunk(500, function ($rows) use ($out): void {
                foreach ($rows as $p) {
                    fputcsv($out, array_map(fn ($v) => self::safeCell((string) $v), self::row($p)), ';');
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Ochrona przed wstrzyknięciem formuł w arkuszu (=, +, -, @). */
    private static function safeCell(string $v): string
    {
        return $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && ! is_numeric($v) ? "'" . $v : $v;
    }

    public static function xlsx(Builder $query, string $filename): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $rows = [self::HEADERS];
        $query->chunk(500, function ($chunk) use (&$rows): void {
            foreach ($chunk as $p) {
                $rows[] = self::row($p);
            }
        });
        $path = tempnam(sys_get_temp_dir(), 'dnx');
        self::writeXlsx($path, $rows);

        return response()->download($path, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    public static function writeXlsx(string $path, array $rows): void
    {
        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $col = function (int $i): string {
            $s = '';
            for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
                $s = chr(65 + ($i - 1) % 26) . $s;
            }

            return $s;
        };
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($rows as $r => $row) {
            $sheet .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $c => $value) {
                $ref = $col($c) . ($r + 1);
                $sheet .= '<c r="' . $ref . '" t="inlineStr"' . ($r === 0 ? ' s="1"' : '') . '><is><t xml:space="preserve">' . $esc($value) . '</t></is></c>';
            }
            $sheet .= '</row>';
        }
        $sheet .= '</sheetData></worksheet>';

        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Wpłaty" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf/><xf fontId="1" applyFont="1"/></cellXfs></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
    }
}
