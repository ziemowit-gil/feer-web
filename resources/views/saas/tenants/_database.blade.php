@php($dbFields = ['database', 'db_host', 'db_port', 'db_username', 'db_password'])
<details class="advanced" @if ($errors->hasAny($dbFields) || $tenant->usesOwnDatabaseServer()) open @endif>
    <summary>Baza danych</summary>
    <p class="hint">Każda instalacja ma własną bazę. Puste pola serwera: jak w konfiguracji SektorCMS (TENANT_DB_*).</p>

    <div class="field">
        <label for="database">Nazwa bazy</label>
        <input id="database" name="database" type="text" value="{{ old('database', $tenant->database) }}" maxlength="190" autocomplete="off" spellcheck="false" @if (! $isNew) required @endif aria-describedby="database-hint @error('database') database-error @enderror" @error('database') aria-invalid="true" @enderror>
        <span id="database-hint" class="hint">{{ $isNew ? 'Puste: sektorcms_nazwa (z adresu). Panel założy ją sam.' : 'Zmiana nie przenosi danych. Zmień nazwę dopiero, gdy baza już tak się nazywa.' }}</span>
        @error('database')<span class="error-text" id="database-error">{{ $message }}</span>@enderror
    </div>

    <div class="inline-fields">
        <div class="field">
            <label for="db_host">Serwer bazy</label>
            <input id="db_host" name="db_host" type="text" value="{{ old('db_host', $tenant->db_host) }}" maxlength="190" autocomplete="off" spellcheck="false">
            @error('db_host')<span class="error-text">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="db_port">Port</label>
            <input id="db_port" name="db_port" type="number" min="1" max="65535" value="{{ old('db_port', $tenant->db_port) }}">
            @error('db_port')<span class="error-text">{{ $message }}</span>@enderror
        </div>
    </div>

    <div class="inline-fields">
        <div class="field">
            <label for="db_username">Użytkownik bazy</label>
            <input id="db_username" name="db_username" type="text" value="{{ old('db_username', $tenant->db_username) }}" maxlength="190" autocomplete="off" spellcheck="false">
            @error('db_username')<span class="error-text">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="db_password">Hasło bazy</label>
            <input id="db_password" name="db_password" type="password" value="" maxlength="190" autocomplete="new-password" aria-describedby="db_password-hint">
            <span id="db_password-hint" class="hint">{{ $isNew ? 'Zapisujemy je zaszyfrowane.' : 'Puste: zostaje zapisane hasło.' }}</span>
            @error('db_password')<span class="error-text">{{ $message }}</span>@enderror
        </div>
    </div>

    <ul class="checks">
        @if ($isNew)
            <li><label><input type="checkbox" name="use_existing_database" value="1" @checked(old('use_existing_database'))>Baza już istnieje i jest pusta (nie zakładaj nowej)</label></li>
        @elseif ($tenant->getRawOriginal('db_password') !== null)
            <li><label><input type="checkbox" name="forget_db_password" value="1">Usuń zapisane hasło bazy</label></li>
        @endif
    </ul>
</details>
