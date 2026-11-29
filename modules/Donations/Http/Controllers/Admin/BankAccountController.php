<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Donations\Models\BankAccount;

class BankAccountController extends AdminController
{
    public function index(): View
    {
        return view('donations::admin.bank-accounts.index', ['accounts' => BankAccount::query()->orderBy('sort')->get()]);
    }

    public function create(): View
    {
        return view('donations::admin.bank-accounts.form', ['account' => new BankAccount(['currency' => 'PLN', 'is_active' => true])]);
    }

    public function edit(BankAccount $account): View
    {
        return view('donations::admin.bank-accounts.form', ['account' => $account]);
    }

    public function store(Request $request): RedirectResponse
    {
        BankAccount::query()->create($this->data($request));

        return redirect()->route('admin.donations_module.rachunki.index')->with('status', 'Rachunek dodany.');
    }

    public function update(Request $request, BankAccount $account): RedirectResponse
    {
        $account->update($this->data($request));

        return redirect()->route('admin.donations_module.rachunki.index')->with('status', 'Rachunek zapisany.');
    }

    public function destroy(BankAccount $account): RedirectResponse
    {
        $account->delete();

        return redirect()->route('admin.donations_module.rachunki.index')->with('status', 'Rachunek usunięty.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'label.pl' => ['required', 'string', 'max:120'],
            'label.*' => ['nullable', 'string', 'max:120'],
            'transfer_title.*' => ['nullable', 'string', 'max:140'],
            'currency' => ['required', Rule::in(config('donations.currencies'))],
            'iban' => ['required', 'string', 'max:40', function ($attr, $value, $fail) {
                $iban = strtoupper((string) preg_replace('/\s+/', '', $value));
                if (preg_match('/^\d{26}$/', $iban)) {
                    $iban = 'PL' . $iban;
                }
                if (! self::validIban($iban)) {
                    $fail('Numer rachunku jest nieprawidłowy (suma kontrolna IBAN się nie zgadza).');
                }
            }],
            'swift' => ['nullable', 'string', 'max:11', 'regex:/^[A-Za-z0-9]{8}([A-Za-z0-9]{3})?$/'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'recipient' => ['required', 'string', 'max:160'],
            'recipient_nip' => ['nullable', 'digits:10'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99'],
        ]);
        $iban = strtoupper((string) preg_replace('/\s+/', '', $data['iban']));

        return [
            'label' => BankAccount::translationInput($request->input('label')),
            'transfer_title' => BankAccount::translationInput($request->input('transfer_title')) ?: null,
            'currency' => $data['currency'],
            'iban' => preg_match('/^\d{26}$/', $iban) ? 'PL' . $iban : $iban,
            'swift' => ($data['swift'] ?? null) ? strtoupper($data['swift']) : null,
            'bank_name' => $data['bank_name'] ?? null,
            'recipient' => $data['recipient'],
            'recipient_nip' => $data['recipient_nip'] ?? null,
            'sort' => (int) ($data['sort'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    public static function validIban(string $iban): bool
    {
        if (! preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban)) {
            return false;
        }
        $rearranged = substr($iban, 4) . substr($iban, 0, 4);
        $numeric = preg_replace_callback('/[A-Z]/', fn ($m) => (string) (ord($m[0]) - 55), $rearranged);
        $mod = 0;
        foreach (str_split($numeric, 7) as $chunk) {
            $mod = (int) (($mod . $chunk) % 97);
        }

        return $mod === 1;
    }
}
