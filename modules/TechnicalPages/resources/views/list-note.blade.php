{{-- Moduł „Strony techniczne”: opis nad listą w zakładce „Strony techniczne”. Parametr: $technicalGroups. --}}
<div class="mb-4 rounded-md bg-gray-50 px-4 py-3 text-sm text-ink" role="note">
    <p class="font-bold">Strony techniczne{{ $technicalGroups ? ': ' . implode(', ', array_column($technicalGroups, 'label')) : '' }}</p>
    <p class="mt-1">Strony, które moduły zakładają na własne potrzeby (np. treść strony zbiórki i strona po płatności). Edytujesz w nich tylko treść, w edytorze blokowym. Publikacja, przenoszenie i usuwanie są zablokowane, bo moduły pokazują te strony same.</p>
</div>

