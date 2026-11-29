<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Donations\Services\Texts;

class TextController extends AdminController
{
    public const GROUP_LABELS = [
        'form' => 'Formularz', 'wizard' => 'Kreator 3 kroków', 'impact' => 'Opisy wpływu', 'consent' => 'Zgody i RODO',
        'reward' => 'Cegiełka rzeczowa', 'blik' => 'BLIK na stronie', 'campaign' => 'Pasek postępu', 'ticker' => 'Ostatnie wpłaty',
        'offline' => 'Przelew tradycyjny i BLIK na telefon', 'external' => 'Zbiórka zewnętrzna', 'embed' => 'Widżet wplacam.ngo.pl',
        'validation' => 'Komunikaty błędów', 'payment' => 'Opis płatności u operatora', 'thanks' => 'Strona po płatności',
        'manage' => 'Samoobsługa darczyńcy', 'email' => 'E-maile', 'pdf' => 'Potwierdzenie PDF', 'test' => 'Tryb testowy', 'block' => 'Bloki w edytorze', 'bar' => 'Pasek zbiórki',
    ];

    public function edit(Request $request): View
    {
        $groups = Texts::groups();
        $group = array_key_exists((string) $request->query('grupa'), $groups) ? $request->query('grupa') : array_key_first($groups);

        return view('donations::admin.texts', [
            'groups' => $groups,
            'group' => $group,
            'overrides' => Texts::overrides(),
            'locales' => \Modules\Donations\Services\Locale::enabled(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['t' => ['array']]);
        // Zapisujemy tylko wysłaną grupę — pozostałe nadpisania zostają.
        $input = (array) $request->input('t', []);
        $current = Texts::overrides();
        $merged = [];
        foreach (Texts::keys() as $key) {
            $field = str_replace('.', '__', $key);
            $merged[$field] = array_key_exists($field, $input) ? $input[$field] : ($current[$key] ?? []);
        }
        Texts::save($merged);

        return back()->with('status', 'Teksty zapisane. Puste pole = tekst domyślny.');
    }
}
