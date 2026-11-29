<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Models\ExternalContribution;
use Modules\Donations\Services\Money;

/** Środki zebrane poza CMS (wplacam.ngo.pl, Pomagam.pl, przelewy) — ręcznie albo z CSV. */
class ExternalContributionController extends AdminController
{
    public function store(Request $request, Campaign $campaign): RedirectResponse
    {
        $data = $request->validate([
            'source' => ['required', Rule::in(array_keys(ExternalContribution::SOURCES))],
            'amount' => ['required', 'string', 'max:20'],
            'donors_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'contributed_on' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $amount = Money::toMinor($data['amount']);
        if ($amount <= 0) {
            return back()->withErrors(['amount' => 'Podaj kwotę większą od zera.'])->withInput();
        }
        $campaign->externalContributions()->create(['amount' => $amount, 'donors_count' => $data['donors_count'] ?? 1] + $data);

        return back()->with('status', 'Doliczono ' . Money::format($amount, $campaign->currency) . ' do licznika zbiórki.');
    }

    /**
     * CSV (UTF-8, separator ; albo ,): data;kwota;[liczba wpłat];[identyfikator];[opis]. Pierwszy wiersz
     * z nagłówkiem jest pomijany. Identyfikator chroni przed podwójnym importem tego samego pliku.
     */
    public function import(Request $request, Campaign $campaign): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'source' => ['required', Rule::in(array_keys(ExternalContribution::SOURCES))],
        ]);
        $content = (string) file_get_contents($request->file('file')->getRealPath());
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        $delimiter = substr_count($lines[0] ?? '', ';') >= substr_count($lines[0] ?? '', ',') ? ';' : ',';
        $added = 0;
        $skipped = 0;
        foreach ($lines as $i => $line) {
            $cols = str_getcsv($line, $delimiter);
            $date = trim($cols[0] ?? '');
            $amount = Money::toMinor($cols[1] ?? '');
            if ($amount <= 0 || ! strtotime(str_replace('.', '-', $date))) {
                $i === 0 ? null : $skipped++;
                continue;
            }
            $reference = trim($cols[3] ?? '') ?: 'csv-' . md5($line);
            $model = ExternalContribution::query()->firstOrCreate(
                ['campaign_id' => $campaign->id, 'source' => $request->input('source'), 'reference' => mb_substr($reference, 0, 120)],
                ['amount' => $amount, 'donors_count' => max(0, (int) ($cols[2] ?? 1)) ?: 1, 'contributed_on' => date('Y-m-d', strtotime(str_replace('.', '-', $date))), 'note' => mb_substr(trim($cols[4] ?? ''), 0, 255) ?: null],
            );
            $model->wasRecentlyCreated ? $added++ : $skipped++;
        }

        return back()->with('status', "Zaimportowano {$added} pozycji, pominięto {$skipped} (duplikaty lub błędne wiersze).");
    }

    public function destroy(Campaign $campaign, ExternalContribution $contribution): RedirectResponse
    {
        abort_unless($contribution->campaign_id === $campaign->id, 404);
        $contribution->delete();

        return back()->with('status', 'Pozycja usunięta, licznik przeliczony.');
    }
}
