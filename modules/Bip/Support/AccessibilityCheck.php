<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use App\Models\BipDocument;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Kontrola dostępności treści BIP przed publikacją (WCAG 2.1 AA):
 *  - grafika bez tekstu alternatywnego (1.1.1) — blokuje publikację,
 *  - tabela bez komórek nagłówkowych <th> (1.3.1) — blokuje publikację,
 *  - PDF bez warstwy tekstowej, czyli skan (1.1.1, 1.4.5) — ostrzeżenie (plik już jest w dokumencie).
 * Blokadę może obejść administrator albo Edytor BIP+ polem „Publikuję mimo uwag dostępności”.
 */
final class AccessibilityCheck
{
    /** @return array<int, string> uwagi blokujące publikację */
    public static function contentIssues(?string $html): array
    {
        $html = trim((string) $html);
        if ($html === '') {
            return [];
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);

        $issues = [];
        $noAlt = 0;
        foreach ($xpath->query('//img') as $img) {
            /** @var DOMElement $img */
            $decorative = $img->getAttribute('role') === 'presentation' || $img->getAttribute('aria-hidden') === 'true';
            if (! $img->hasAttribute('alt') && ! $decorative) {
                $noAlt++;
            } elseif ($img->hasAttribute('alt') && preg_match('/\.(jpe?g|png|gif|webp|svg)$/i', trim($img->getAttribute('alt')))) {
                $noAlt++; // nazwa pliku zamiast opisu
            }
        }
        if ($noAlt > 0) {
            $issues[] = "Grafika bez tekstu alternatywnego: {$noAlt}. Dodaj opis (alt) albo oznacz grafikę jako dekoracyjną (alt=\"\").";
        }

        $noHeaders = 0;
        foreach ($xpath->query('//table') as $table) {
            if ($table->getAttribute('role') === 'presentation') {
                continue;
            }
            if ((new DOMXPath($dom))->query('.//th', $table)->length === 0) {
                $noHeaders++;
            }
        }
        if ($noHeaders > 0) {
            $issues[] = "Tabela bez nagłówków: {$noHeaders}. Oznacz pierwszy wiersz lub kolumnę jako nagłówek (<th>).";
        }

        return $issues;
    }

    /** @return array<int, string> ostrzeżenia o załącznikach (PDF-skany) */
    public static function attachmentWarnings(BipDocument $document): array
    {
        $scans = $document->getMedia('files')->filter(fn ($m) => Attachments::isScan($m))->pluck('file_name');

        return $scans->isEmpty() ? [] : ['PDF bez warstwy tekstowej (skan): '.$scans->implode(', ').'. Dodaj dostępną wersję tekstową albo PDF z rozpoznanym tekstem (OCR).'];
    }

    /** @return array<int, string> */
    public static function all(BipDocument $document): array
    {
        return array_merge(self::contentIssues($document->content), self::attachmentWarnings($document));
    }

    public static function canOverride(?User $user): bool
    {
        return $user !== null && ($user->isAdmin() || $user->role === User::ROLE_BIP_EDITOR_PLUS);
    }

    /** Walidator formularza dokumentu: publikacja z uwagami blokującymi tylko z świadomym obejściem uprawnionej osoby. */
    public static function validate(\Illuminate\Validation\Validator $validator, \Illuminate\Http\Request $request): void
    {
        $validator->after(function ($v) use ($request) {
            if (! $request->boolean('is_published')) {
                return;
            }
            $issues = self::contentIssues($request->input('content'));
            if ($issues === []) {
                return;
            }
            if ($request->boolean('a11y_override') && self::canOverride($request->user())) {
                return;
            }
            foreach ($issues as $issue) {
                $v->errors()->add('content', 'Dostępność (WCAG): '.$issue);
            }
            $v->errors()->add('content', self::canOverride($request->user())
                ? 'Popraw treść albo zaznacz „Publikuję mimo uwag dostępności”. Możesz też zapisać dokument jako ukryty.'
                : 'Popraw treść albo zapisz dokument jako ukryty i poproś administratora lub Edytora BIP+ o publikację.');
        });
    }
}
