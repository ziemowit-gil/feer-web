@php $st = $licenseState ?? app(\Modules\Donations\Services\DonationLicenseService::class)->state(); @endphp
@if ($st['status'] === 'grace')
    <div role="status" class="mb-4 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900"><strong>Okres karencji licencji.</strong> {{ $st['message'] }} Moduł działa w pełnym planie, wpłaty nie są zagrożone.</div>
@elseif (! in_array($st['status'], ['valid'], true))
    <div role="alert" class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-900"><strong>Licencja modułu nieaktywna.</strong> {{ $st['message'] }}
        Trwające zbiórki dalej przyjmują wpłaty; zablokowane są tylko zmiany kampanii. <a href="{{ route('admin.donations_module.settings.edit') }}" class="font-bold underline">Wpisz klucz licencji</a>.</div>
@endif
