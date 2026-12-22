{{-- Formularz zapisu na meetup (szablon „ready4it”). Zmienne: $event, $meetup. --}}
@php
    $mtErrors = $errors->getBag(\Modules\Ready4IT_Meetupy\Http\Controllers\SignupController::ERROR_BAG);
    $mtState = $meetup->signupState();
    $mtFree = $meetup->freeSeats();
@endphp
<section id="zapisy-meetup" class="r4-signup scroll-mt-24" aria-labelledby="mt-signup-title">
    <h2 id="mt-signup-title">Zapisy</h2>
    @if (session('meetup_signup_sent'))
        <p class="r4-signup-note" role="status">Sprawdź e-mail. Wysłaliśmy wiadomość ze stanem Twojego zapisu i linkiem do rezygnacji. Jeśli jej nie ma, zajrzyj do spamu.</p>
    @elseif (! $meetup->acceptsSignups())
        <p class="r4-signup-note">{{ $meetup->stateLabel() }}.</p>
        @if ($mtErrors->has('closed'))<p class="r4-signup-err" role="alert">{{ $mtErrors->first('closed') }}</p>@endif
    @else
        <p class="r4-signup-lead">
            @if ($mtState === 'waitlist')
                Wszystkie miejsca są zajęte. Zapisz się na listę rezerwową, a napiszemy, gdy coś się zwolni.
            @else
                Potwierdzenie przyjdzie e-mailem.{{ $mtFree !== null ? ' Wolne miejsca: '.$mtFree.'.' : '' }}
            @endif
        </p>
        @if ($mtErrors->any())<p class="r4-signup-err" role="alert">{{ $mtErrors->first('closed') ?: 'Popraw zaznaczone pola i wyślij ponownie.' }}</p>@endif
        <form method="POST" action="{{ route('meetupy.signup', $event) }}" novalidate>
            @csrf
            @foreach ([
                ['name', 'Imię i nazwisko', 'text', 'name', true, 160],
                ['email', 'Adres e-mail', 'email', 'email', true, 190],
                ['affiliation', 'Szkoła, uczelnia lub firma', 'text', 'organization', false, 160],
            ] as [$f, $label, $type, $auto, $required, $max])
                <div>
                    <label for="mt-{{ $f }}">{{ $label }}@unless ($required) <span>(opcjonalnie)</span>@endunless</label>
                    <input id="mt-{{ $f }}" class="r4-field" name="{{ $f }}" type="{{ $type }}" autocomplete="{{ $auto }}" maxlength="{{ $max }}" value="{{ old($f) }}" @required($required)
                           @if ($mtErrors->has($f)) aria-invalid="true" aria-describedby="mt-{{ $f }}-err" @endif>
                    @if ($mtErrors->has($f))<p id="mt-{{ $f }}-err" class="r4-signup-err">{{ $mtErrors->first($f) }}</p>@endif
                </div>
            @endforeach
            <div>
                <label for="mt-needs">Czego potrzebujesz, żeby wygodnie wziąć udział? <span>(opcjonalnie)</span></label>
                <textarea id="mt-needs" class="r4-field" name="needs" rows="2" maxlength="500" aria-describedby="mt-needs-hint">{{ old('needs') }}</textarea>
                <p id="mt-needs-hint" class="r4-signup-hint">Na przykład wejście bez schodów, tłumacz języka migowego, dieta. Nie opisuj stanu zdrowia.</p>
            </div>
            <label class="r4-signup-check"><input type="checkbox" name="is_minor" value="1" @checked(old('is_minor'))> <span>Mam mniej niż 18 lat@if ($meetup->minors_info). Zasady udziału są wyżej na tej stronie@endif</span></label>
            <div>
                <label class="r4-signup-check"><input type="checkbox" name="consent" value="1" required @checked(old('consent')) @if ($mtErrors->has('consent')) aria-invalid="true" aria-describedby="mt-consent-err" @endif>
                    <span>Zgadzam się, żeby {{ $siteSettings->site_name }} używała moich danych do organizacji tego spotkania. Zgodę mogę wycofać w każdej chwili. Szczegóły: <a href="{{ url('/polityka-prywatnosci') }}">polityka prywatności</a>.</span></label>
                @if ($mtErrors->has('consent'))<p id="mt-consent-err" class="r4-signup-err">{{ $mtErrors->first('consent') }}</p>@endif
            </div>
            @include('partials.spam-protection', ['spamScope' => 'meetup', 'spamErrorBag' => \Modules\Ready4IT_Meetupy\Http\Controllers\SignupController::ERROR_BAG])
            <button type="submit" class="r4-btn">{{ $mtState === 'waitlist' ? 'Zapisz na listę rezerwową' : 'Zapisz się' }}</button>
        </form>
    @endif
</section>
