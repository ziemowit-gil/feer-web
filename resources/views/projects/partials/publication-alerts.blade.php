{{-- Zapis na wiadomości o publikacjach (Mautic): e-mail, zgoda, zadanie antyspamowe. Zmienna: $project. --}}
@php
    $paErrors = $errors->getBag('publicationAlerts');
    $paInput = 'min-h-11 w-full rounded-md border-gray-500 text-base focus:border-brand-dark focus:ring-brand-dark';
@endphp
<section id="powiadomienia" class="not-prose mt-8 scroll-mt-24 rounded-md bg-gray-50 p-5 sm:p-6" aria-labelledby="pub-alerts-h">
    <h2 id="pub-alerts-h" class="text-lg font-bold text-ink">Powiadomimy Cię o nowych publikacjach</h2>
    @if (session('publication_alerts_sent'))
        <p class="mt-3 font-bold text-ink" role="status">Sprawdź skrzynkę i kliknij link w wiadomości od nas. Dopiero wtedy zapis będzie gotowy.</p>
        <p class="mt-2 text-ink">Jeśli maila nie ma po kilku minutach, zajrzyj do spamu albo napisz na <a href="mailto:kontakt@feer.org.pl" class="font-bold text-brand-dark underline underline-offset-4 hover:no-underline">kontakt@feer.org.pl</a>.</p>
    @else
        <p class="mt-2 text-ink">Zostaw adres, a napiszemy, gdy wydamy coś nowego albo zmienimy publikację, która już tu jest, na przykład dołożymy karty pracy.</p>
        @if ($paErrors->any())
            <p class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm font-bold text-red-800" role="alert">{{ $paErrors->first('send') ?: 'Popraw zaznaczone pola i wyślij ponownie.' }}</p>
        @endif
        <form method="POST" action="{{ route('projects.publication-alerts', $project) }}#powiadomienia" class="mt-5 space-y-5" novalidate>
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="pa-email" class="mb-1 block text-sm font-bold text-ink">E-mail <span class="text-red-700" aria-hidden="true">*</span></label>
                    <input id="pa-email" name="email" type="email" required autocomplete="email" maxlength="190" value="{{ old('email') }}" class="{{ $paInput }}"
                        @if ($paErrors->has('email')) aria-invalid="true" aria-describedby="pa-email-err" @endif>
                    @if ($paErrors->has('email'))<p id="pa-email-err" class="mt-1 text-sm text-red-700">{{ $paErrors->first('email') }}</p>@endif
                </div>
                <div>
                    <label for="pa-name" class="mb-1 block text-sm font-bold text-ink">Imię <span class="font-normal text-muted">(opcjonalnie)</span></label>
                    <input id="pa-name" name="first_name" type="text" autocomplete="given-name" maxlength="100" value="{{ old('first_name') }}" class="{{ $paInput }}">
                </div>
            </div>
            <div>
                <label class="flex items-start gap-3 text-ink">
                    <input type="checkbox" name="consent" value="1" required @checked(old('consent')) class="mt-1 h-5 w-5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark"
                        @if ($paErrors->has('consent')) aria-invalid="true" aria-describedby="pa-consent-err" @endif>
                    <span>Chcę dostawać od Fundacji FEER e-maile o nowych publikacjach i zmianach w wydanych. <span class="text-red-700" aria-hidden="true">*</span></span>
                </label>
                @if ($paErrors->has('consent'))<p id="pa-consent-err" class="mt-1 text-sm text-red-700">{{ $paErrors->first('consent') }}</p>@endif
            </div>
            @include('partials.spam-protection', ['spamScope' => 'publikacje', 'spamErrorBag' => 'publicationAlerts'])
            <p class="text-sm text-ink">Zgodę możesz wycofać w każdej chwili, link jest w każdej wiadomości. Administratorem danych jest Fundacja Edukacji Empatii Rozwoju „FEER”. Szczegóły są w <a href="{{ url('/polityka-prywatnosci') }}" class="font-bold text-brand-dark underline underline-offset-4 hover:no-underline">polityce prywatności</a>.</p>
            <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-md bg-brand-dark px-5 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                <i class="fa-solid fa-envelope" aria-hidden="true"></i> Powiadom mnie
            </button>
        </form>
    @endif
</section>
