@extends('saas.layout')
@section('title', 'Logowanie')
@section('content')
    <div class="login card">
        <h1>Panel SektorCMS</h1>
        <form method="post" action="{{ route('saas.login.attempt') }}">
            @csrf
            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<span class="error-text" id="email-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password">Hasło</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <ul class="checks">
                <li><label><input type="checkbox" name="remember" value="1">Zapamiętaj mnie na tym urządzeniu</label></li>
            </ul>
            <button class="btn" type="submit">Zaloguj</button>
        </form>
    </div>
@endsection
