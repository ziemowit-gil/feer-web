{{-- Formularz „Zarządzaj wpłatami cyklicznymi” (też blok [zbiorka-moje-wplaty]). --}}
<h2>{{ $t('manage.title') }}</h2>
<p>{{ $t('manage.intro') }}</p>
<form method="POST" action="{{ route('donations.manage.send') }}" novalidate>
    @csrf
    <div class="dn-field">
        <label for="dn-mb-email">{{ $t('manage.email') }}</label>
        <input class="dn-input" type="email" id="dn-mb-email" name="email" required autocomplete="email">
    </div>
    <button class="dn-btn" type="submit">{{ $t('manage.send') }}</button>
</form>
