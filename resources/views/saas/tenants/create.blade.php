@extends('saas.layout')
@section('title', 'Nowa instalacja')
@section('content')
    <div class="page-head"><h1>Nowa instalacja</h1></div>
    <p class="muted">Panel założy bazę, uruchomi migracje, włączy moduły z planu i utworzy konto administratora organizacji.</p>

    <form method="post" action="{{ route('saas.tenants.store') }}" class="card">
        @csrf
        @include('saas.tenants._fields', ['isNew' => true])

        <div class="field">
            <label for="trial_days">Dni okresu próbnego</label>
            <input id="trial_days" name="trial_days" type="number" min="0" max="365" value="{{ old('trial_days') }}" aria-describedby="trial_days-hint">
            <span id="trial_days-hint" class="hint">Puste: tyle, ile w planie. 0: bez okresu próbnego.</span>
            @error('trial_days')<span class="error-text">{{ $message }}</span>@enderror
        </div>

        <fieldset class="field">
            <legend>Administrator organizacji</legend>
            <div class="field">
                <label for="admin_name">Imię i nazwisko</label>
                <input id="admin_name" name="admin_name" type="text" value="{{ old('admin_name') }}" maxlength="150" autocomplete="off">
            </div>
            <div class="field">
                <label for="admin_email">E-mail</label>
                <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" maxlength="190" autocomplete="off" aria-describedby="admin_email-hint @error('admin_email') admin_email-error @enderror" @error('admin_email') aria-invalid="true" @enderror>
                <span id="admin_email-hint" class="hint">Puste: bez konta. Do instalacji wejdziesz wtedy przyciskiem „Zaloguj do panelu instalacji”.</span>
                @error('admin_email')<span class="error-text" id="admin_email-error">{{ $message }}</span>@enderror
            </div>
            <ul class="checks">
                <li><label><input type="checkbox" name="send_welcome" value="1" @checked(session()->hasOldInput() ? old('send_welcome') : true)>Wyślij e-mail powitalny z linkiem do ustawienia hasła</label></li>
                @unless (app()->isProduction())
                    <li><label><input type="checkbox" name="demo_content" value="1" @checked(old('demo_content'))>Dodaj przykładowe treści (tylko poza produkcją)</label></li>
                @endunless
            </ul>
        </fieldset>

        <div class="field">
            <label for="notes">Notatki (widać je tylko w panelu SektorCMS)</label>
            <textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea>
        </div>

        @include('saas.tenants._database', ['isNew' => true])

        <div class="actions">
            <button class="btn" type="submit">Załóż instalację</button>
            <a class="btn secondary" href="{{ route('saas.tenants.index') }}">Anuluj</a>
        </div>
    </form>
@endsection
