<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Modules\Donations\Services\DonationLicenseService;

abstract class AdminController extends Controller
{
    public function __construct(protected readonly DonationLicenseService $license) {}

    /** Zapisy kampanii wymagają ważnej licencji (lub karencji). Odczyt, eksport i ustawienia — zawsze. */
    protected function ensureCanManage(): void
    {
        abort_unless($this->license->canManage(), 403, 'Licencja modułu darowizn jest nieaktywna — wpisz klucz w Ustawieniach modułu. Wpłaty w trwających zbiórkach działają dalej.');
    }
}
