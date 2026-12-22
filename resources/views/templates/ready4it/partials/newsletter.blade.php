{{--
    Zapis na newsletter w szablonie „ready4it” (podmienia widok <x-newsletter-widget>). Zmienne z komponentu: $form,
    $challenge, $source, $style, $heading. Klasy nlw__* i data-nlw-* to uchwyty wspólnego skryptu wysyłki.
--}}
@php
    $id = 'r4n-' . $form->id . '-' . substr(md5($source), 0, 6);
    $r4Topics = $form->show_topics ? $form->topicOptions() : [];
    $r4Picked = (array) old('topics', $form->default_topics ?: []);
    $r4Band = $style === 'band';
@endphp
<section class="r4-news r4-scope r4-dark {{ $r4Band ? 'is-band r4-section' : '' }}" aria-labelledby="{{ $id }}-title" data-nlw>
    @if ($r4Band)<span class="r4-ring" aria-hidden="true"></span>@endif
    <div class="r4-news-grid {{ $r4Band ? 'r4-wrap' : '' }}">
        <div @if (! $heading) class="sr-only" @endif>
            <h2 id="{{ $id }}-title" class="{{ $r4Band ? 'r4-title' : 'text-2xl font-bold' }}">{{ $form->heading }}</h2>
            @if ($form->lead)<p class="r4-intro">{{ $form->lead }}</p>@endif
            @if ($form->benefits)
                <ul class="r4-news-list">@foreach ($form->benefits as $benefit)<li>{{ $benefit }}</li>@endforeach</ul>
            @endif
            @if ($form->proof)<p class="mt-4 font-bold">{{ $form->proof }}</p>@endif
        </div>

        <form class="r4-news-form" action="{{ route('newsletter.subscribe') }}" method="post" novalidate data-nlw-form>
            @csrf
            <input type="hidden" name="form_id" value="{{ $form->id }}">
            <input type="hidden" name="source" value="{{ $source }}">
            <input type="hidden" name="{{ \App\Support\SpamGuard::TOKEN_FIELD }}" value="{{ $challenge['token'] }}">
            <div class="nlw__hp" aria-hidden="true">
                <label for="{{ $id }}-website">Nie wypełniaj tego pola</label>
                <input id="{{ $id }}-website" type="text" name="{{ \App\Support\SpamGuard::HONEYPOT_FIELD }}" tabindex="-1" autocomplete="off">
            </div>

            <div class="nlw__field">
                <label for="{{ $id }}-email" class="r4-news-label">Adres e-mail</label>
                <input id="{{ $id }}-email" class="r4-field" type="email" name="email" value="{{ old('email') }}" autocomplete="email" inputmode="email" required
                       aria-describedby="{{ $id }}-email-err" @error('email') aria-invalid="true" @enderror data-nlw-email>
                <p id="{{ $id }}-email-err" class="r4-news-err nlw__error" @error('email') @else hidden @enderror data-nlw-email-err>@error('email'){{ $message }}@enderror</p>
            </div>
            @if ($form->ask_name)
                <div class="nlw__field">
                    <label for="{{ $id }}-name" class="r4-news-label">Imię <span>(opcjonalnie)</span></label>
                    <input id="{{ $id }}-name" class="r4-field" type="text" name="name" value="{{ old('name') }}" autocomplete="given-name" maxlength="100">
                </div>
            @endif
            @if ($form->ask_phone)
                <div class="nlw__field">
                    <label for="{{ $id }}-phone" class="r4-news-label">Telefon <span>(opcjonalnie{{ $form->offer_sms ? ', do powiadomień SMS' : '' }})</span></label>
                    <input id="{{ $id }}-phone" class="r4-field" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="30">
                    @error('phone')<p class="r4-news-err">{{ $message }}</p>@enderror
                </div>
            @endif
            @if ($r4Topics)
                <fieldset class="r4-news-topics nlw__topics">
                    <legend class="r4-news-label">Co Cię interesuje?</legend>
                    @foreach ($r4Topics as $key => $label)
                        <label class="r4-news-check"><input type="checkbox" name="topics[]" value="{{ $key }}" @checked(in_array($key, $r4Picked, true))> <span>{{ $label }}</span></label>
                    @endforeach
                    @error('topics')<p class="r4-news-err">{{ $message }}</p>@enderror
                </fieldset>
            @endif
            <div class="r4-news-quiz nlw__field">
                <label for="{{ $id }}-answer" class="r4-news-label">Zabezpieczenie: {{ $challenge['question'] }} <span>Cyfrą lub słownie.</span></label>
                <input id="{{ $id }}-answer" class="r4-field" type="text" name="{{ \App\Support\SpamGuard::ANSWER_FIELD }}" required autocomplete="off"
                       @error('form_answer') aria-invalid="true" aria-describedby="{{ $id }}-answer-err" @enderror>
                @error('form_answer')<p id="{{ $id }}-answer-err" class="r4-news-err">{{ $message }}</p>@enderror
            </div>
            <div class="nlw__field">
                <label class="r4-news-check">
                    <input type="checkbox" name="consent" value="1" required aria-describedby="{{ $id }}-consent-err" @checked(old('consent')) data-nlw-consent>
                    <span>{{ $form->consent_text }}@if ($form->privacy_url) <a href="{{ $form->privacy_url }}">Jak przetwarzamy dane</a>@endif</span>
                </label>
                <p id="{{ $id }}-consent-err" class="r4-news-err nlw__error" @error('consent') @else hidden @enderror data-nlw-consent-err>@error('consent'){{ $message }}@enderror</p>
            </div>
            @if ($form->offer_sms && $form->ask_phone)
                <label class="r4-news-check nlw__consent"><input type="checkbox" name="consent_sms" value="1" @checked(old('consent_sms'))> <span>Chcę otrzymywać także krótkie powiadomienia SMS na podany numer (opcjonalnie).</span></label>
            @endif
            <div class="nlw__actions"><button type="submit" class="r4-btn" data-nlw-submit><span data-nlw-label>{{ $form->button_label }}</span></button></div>
            <p class="nlw__status" role="status" aria-live="polite" tabindex="-1" data-nlw-status data-success="{{ $form->success_message }}"></p>
        </form>

        @if ($form->faq)
            <div class="r4-news-faq">@foreach ($form->faq as $item)<details><summary>{{ $item['q'] }}</summary><p>{{ $item['a'] }}</p></details>@endforeach</div>
        @endif
    </div>
</section>
@include('newsletter::components._widget-script')
