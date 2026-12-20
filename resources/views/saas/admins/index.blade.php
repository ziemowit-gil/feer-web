@extends('saas.layout')
@section('title', 'Administratorzy panelu')
@section('content')
    <div class="page-head"><h1>Administratorzy panelu</h1></div>
    <p class="muted">Osoby z dostępem do panelu SektorCMS. To osobne konta, niezależne od kont w instalacjach.</p>

    <div class="table-wrap">
        <table>
            <caption class="sr-only">Administratorzy</caption>
            <thead><tr><th scope="col">Osoba</th><th scope="col">Ostatnie logowanie</th><th scope="col">Dostęp</th><th scope="col"><span class="sr-only">Akcje</span></th></tr></thead>
            <tbody>
                @foreach ($admins as $admin)
                    <tr>
                        <td>{{ $admin->name }}<br><span class="muted">{{ $admin->email }}</span></td>
                        <td>{{ $admin->last_login_at?->format('d.m.Y H:i') ?? 'jeszcze nie' }}</td>
                        <td><span class="dot {{ $admin->is_active ? 'dot-ok' : 'dot-muted' }}">{{ $admin->is_active ? 'Ma dostęp' : 'Bez dostępu' }}</span></td>
                        <td>
                            @unless ($admin->is(auth('landlord')->user()))
                                <form method="post" action="{{ route('saas.admins.toggle', $admin) }}" @if ($admin->is_active) data-confirm="Odebrać dostęp osobie {{ $admin->email }}?" @endif>
                                    @csrf
                                    <button class="link-btn {{ $admin->is_active ? 'danger' : '' }}" type="submit">{{ $admin->is_active ? 'Odbierz dostęp' : 'Przywróć dostęp' }}<span class="sr-only"> {{ $admin->email }}</span></button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h2>Dodaj osobę</h2>
    <form method="post" action="{{ route('saas.admins.store') }}" class="card">
        @csrf
        <div class="inline-fields">
            <div class="field">
                <label for="name">Imię i nazwisko</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="150" autocomplete="off">
                @error('name')<span class="error-text">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="off">
                @error('email')<span class="error-text">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="inline-fields">
            <div class="field">
                <label for="password">Hasło</label>
                <input id="password" name="password" type="password" required minlength="12" autocomplete="new-password" aria-describedby="password-hint">
                <span id="password-hint" class="hint">Co najmniej 12 znaków.</span>
                @error('password')<span class="error-text">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Powtórz hasło</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" autocomplete="new-password">
            </div>
        </div>
        <div class="actions"><button class="btn" type="submit">Dodaj</button></div>
    </form>
@endsection
