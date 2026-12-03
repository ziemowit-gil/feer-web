{{--
    Pola modułu BIP w formularzu dokumentu (panel → Dokumenty BIP): metryczka informacji i powód zmiany.
    Dołączane z resources/views/admin/bip/form.blade.php. Pola, których kolumn nie ma jeszcze w bazie, są pomijane.
--}}
@php
    $bipHas = fn (string $c) => \Modules\Bip\Support\BipSchema::document($c);
    $inputCls = 'w-full rounded border-gray-500 focus:border-brand-dark focus-visible:ring-2 focus-visible:ring-brand-dark';
@endphp

{{-- Obieg akceptacji: stan dokumentu i co się stanie po zapisie. --}}
@if ($bipHas('pending_approval'))
    @php
        $bipNeedsApproval = \Modules\Bip\Support\BipRoles::requiresApproval(auth()->user());
        $bipChanges = json_decode((string) $document->pending_changes, true) ?: [];
    @endphp
    @if ($document->pending_approval || $document->rejection_reason || $bipNeedsApproval)
        <div class="p-4 rounded-md bg-white text-sm text-ink" role="status" style="border-left:4px solid #1d1d1a">
            @if ($document->pending_approval)
                <p><strong>{{ $bipChanges ? 'Zmiana czeka na zatwierdzenie' : 'Dokument czeka na zatwierdzenie' }}</strong> — zgłosił(a) {{ $document->submittedBy?->name ?? '—' }}.</p>
            @elseif ($document->rejection_reason)
                <p><strong>Zgłoszenie odrzucone.</strong> Powód: {{ $document->rejection_reason }}</p>
            @endif
            @if ($bipNeedsApproval)
                <p class="mt-1">Jesteś redaktorem wprowadzającym: zaznacz „Widoczny na stronie BIP”, aby zgłosić dokument do publikacji. Opublikuje go redaktor zatwierdzający.
                    @if ($document->exists && $document->is_published) Zmiana opublikowanego dokumentu wejdzie po zatwierdzeniu; nowe pliki dodasz, gdy zmiana zostanie zatwierdzona. @endif</p>
            @endif
        </div>
    @endif
@endif

@if ($bipHas('author_name'))
    <fieldset class="p-6 space-y-5 rounded-md bg-white">
        <legend class="px-2 text-sm font-bold text-ink">Metryczka informacji</legend>
        <p class="text-xs text-muted">Wymóg ustawy o dostępie do informacji publicznej: kto wytworzył informację i kiedy. Kto ją wprowadził i kiedy, zapisuje się samo.</p>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="author_name" class="mb-1 block text-sm font-bold">Informację wytworzył(a)</label>
                <input type="text" id="author_name" name="author_name" maxlength="255" aria-describedby="author_name-hint"
                    value="{{ old('author_name', $document->author_name) }}" class="{{ $inputCls }}">
                <p id="author_name-hint" class="mt-1 text-xs text-muted">Osoba albo komórka, np. „Zarząd Fundacji”. Puste = osoba wprowadzająca.</p>
            </div>
            <div>
                <label for="produced_at" class="mb-1 block text-sm font-bold">Data i godzina wytworzenia</label>
                <input type="datetime-local" id="produced_at" name="produced_at" aria-describedby="produced_at-hint"
                    value="{{ old('produced_at', $document->produced_at?->format('Y-m-d\TH:i')) }}" class="{{ $inputCls }}">
                <p id="produced_at-hint" class="mt-1 text-xs text-muted">Np. data uchwały albo podpisania dokumentu. Puste = data wprowadzenia.</p>
            </div>
        </div>
    </fieldset>
@endif

@if ($document->exists)
    <div class="p-6 rounded-md bg-white">
        <label for="change_reason" class="mb-1 block text-sm font-bold">Powód zmiany <span class="text-red-700" aria-hidden="true">*</span><span class="sr-only">(wymagane)</span></label>
        <input type="text" id="change_reason" name="change_reason" maxlength="500" required aria-describedby="change_reason-hint"
            value="{{ old('change_reason') }}" class="{{ $inputCls }}" @error('change_reason') aria-invalid="true" @enderror>
        <p id="change_reason-hint" class="mt-1 text-xs text-muted">Np. „aktualizacja składu zarządu”. Widoczny publicznie w rejestrze wersji dokumentu.</p>
        @error('change_reason') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
@endif

@if ($bipHas('archived_at'))
    <fieldset class="p-6 space-y-5 rounded-md bg-white">
        <legend class="px-2 text-sm font-bold text-ink">Harmonogram i archiwum</legend>
        <p class="text-xs text-muted">W BIP nic się nie kasuje: nieaktualna informacja trafia do archiwum i nadal jest dostępna publicznie, z oznaczeniem „informacja archiwalna”.</p>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="published_at" class="mb-1 block text-sm font-bold">Data i godzina publikacji</label>
                <input type="datetime-local" id="published_at" name="published_at" aria-describedby="published_at-hint"
                    value="{{ old('published_at', $document->published_at?->format('Y-m-d\TH:i')) }}" class="{{ $inputCls }}">
                <p id="published_at-hint" class="mt-1 text-xs text-muted">Data w przyszłości = publikacja zaplanowana (dokument pojawi się sam). Puste = od razu.</p>
            </div>
            <div>
                <label for="archived_at" class="mb-1 block text-sm font-bold">Przenieś do archiwum dnia</label>
                <input type="datetime-local" id="archived_at" name="archived_at" aria-describedby="archived_at-hint"
                    value="{{ old('archived_at', $document->archived_at?->format('Y-m-d\TH:i')) }}" class="{{ $inputCls }}">
                <p id="archived_at-hint" class="mt-1 text-xs text-muted">Np. koniec obowiązywania. Puste = bez archiwizacji.</p>
            </div>
            <div class="sm:col-span-2">
                <label for="archive_reason" class="mb-1 block text-sm font-bold">Powód archiwizacji</label>
                <input type="text" id="archive_reason" name="archive_reason" maxlength="500"
                    value="{{ old('archive_reason', $document->archive_reason) }}" class="{{ $inputCls }}">
            </div>
        </div>
    </fieldset>
@endif

{{-- Dostępność (WCAG 2.1 AA): bieżące uwagi i świadome obejście blokady publikacji. --}}
@php
    $a11yIssues = $document->exists ? \Modules\Bip\Support\AccessibilityCheck::all($document) : [];
    $a11yCanOverride = \Modules\Bip\Support\AccessibilityCheck::canOverride(auth()->user());
@endphp
<div class="p-6 rounded-md bg-white">
    <h2 class="mb-2 text-sm font-bold text-ink">Dostępność treści (WCAG 2.1 AA)</h2>
    @if ($a11yIssues)
        <ul class="mb-3 list-inside list-disc text-sm text-red-800" role="status">
            @foreach ($a11yIssues as $issue)<li>{{ $issue }}</li>@endforeach
        </ul>
    @else
        <p class="mb-3 text-sm text-gray-700">Przy zapisie sprawdzamy: grafiki bez tekstu alternatywnego i tabele bez nagłówków (blokują publikację) oraz PDF-skany bez warstwy tekstowej (ostrzeżenie).</p>
    @endif
    @if ($a11yCanOverride)
        <label class="flex items-center gap-2 text-sm font-bold">
            <input type="checkbox" name="a11y_override" value="1" @checked(old('a11y_override')) class="rounded border-gray-500 text-brand-dark focus-visible:ring-2 focus-visible:ring-brand-dark">
            Publikuję mimo uwag dostępności (zapisze się w dzienniku zmian)
        </label>
    @endif
</div>
