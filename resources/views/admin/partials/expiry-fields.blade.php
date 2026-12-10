{{--
    Data ważności i co po niej (HasExpiry): „Przenieś do archiwum” albo „Zostaw i pokaż baner o zakończeniu”.
    Expects: $model; opcjonalnie $withDate (pole expires_at, domyślnie true), $dateHelp.
    Bez daty wybór akcji nic nie zmienia. Czas jest czasem polskim (Europe/Warsaw).
--}}
@php
    $withDate = $withDate ?? true;
    $expiryAction = old('expiry_action', $model->expiry_action ?? 'archive') ?: 'archive';
@endphp
<div class="mt-3 rounded-lg bg-gray-50 p-3">
    @if ($withDate)
        <label for="expires_at" class="mb-1.5 block text-sm font-bold text-ink"><i class="fa-regular fa-calendar-check mr-1 text-brand-dark" aria-hidden="true"></i>Ważne do <span class="font-normal text-muted">(opcjonalnie)</span></label>
        <input type="datetime-local" id="expires_at" name="expires_at" value="{{ old('expires_at', $model->expires_at?->format('Y-m-d\TH:i')) }}"
            aria-describedby="expires_at-help" class="w-full rounded-lg border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
        @error('expires_at') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        <p id="expires_at-help" class="mt-1 text-xs text-muted">{{ $dateHelp ?? 'Np. koniec naboru albo konkursu. Czas polski. Treść zostaje opublikowana — niżej wybierasz, co się z nią stanie.' }}</p>
    @endif
    <fieldset class="{{ $withDate ? 'mt-3' : '' }}">
        <legend class="mb-1 text-sm font-bold text-ink">Po terminie ważności</legend>
        @foreach ($model::EXPIRY_ACTIONS as $value => $label)
            <label class="flex items-start gap-2 py-1 text-sm text-ink">
                <input type="radio" name="expiry_action" value="{{ $value }}" @checked($expiryAction === $value) class="mt-0.5 border-gray-500 text-brand-dark focus:ring-brand-dark">
                <span>{{ $label }}
                    <span class="block text-xs text-muted">{{ $value === 'archive'
                        ? 'Znika z list i menu, trafia do Archiwum; pod swoim adresem ma baner o zakończeniu.'
                        : 'Zostaje na listach, a na górze strony pojawia się baner „Uwaga: … zakończył się [data]”.' }}</span>
                </span>
            </label>
        @endforeach
        @error('expiry_action') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </fieldset>
</div>
