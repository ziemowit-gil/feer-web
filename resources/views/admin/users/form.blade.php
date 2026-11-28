@extends('admin.layout')

@section('title', $user->exists ? 'Edytuj użytkownika' : 'Nowy użytkownik')

@section('content')
    <form method="POST" action="{{ $user->exists ? route('admin.uzytkownicy.update', $user) : route('admin.uzytkownicy.store') }}" class="max-w-xl space-y-5 p-6 rounded-md bg-white">
        @csrf
        @if ($user->exists) @method('PUT') @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-bold">Imię i nazwisko</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="mb-1 block text-sm font-bold">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div x-data="{ role: '{{ old('role', $user->role ?? 'editor') }}' }">
            <label for="role" class="mb-1 block text-sm font-bold">Rola</label>
            <select id="role" name="role" required x-model="role"
                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                @foreach (\App\Models\User::ROLES as $val => $label)
                    <option value="{{ $val }}" {{ old('role', $user->role) === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            @error('role') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

            {{-- Podpowiedzi per rola --}}
            <p x-show="role === 'content_editor'" x-cloak class="mt-1.5 rounded-md bg-brand-light px-3 py-2 text-xs text-ink">
                <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                Edytor treści ma dostęp do wszystkich aktywnych modułów z treścią (aktualności, blog, wydarzenia, materiały, działania itp.), bez ustawień i systemu. Publikację stron, aktualności i działań zatwierdza osoba z prawem akceptacji.
            </p>
            <p x-show="role === 'independent_editor'" x-cloak class="mt-1.5 rounded-md bg-brand-light px-3 py-2 text-xs text-ink">
                <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                Samodzielny edytor ma te same moduły co Edytor treści, ale publikuje bez zatwierdzania — jego strony, aktualności, działania i wersje robocze stron od razu trafiają na stronę. Nie zatwierdza cudzych zgłoszeń i nie ma ustawień, użytkowników ani witryn.
            </p>
            <p x-show="role === 'coordinator'" x-cloak class="mt-1.5 rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                Koordynator ma dostęp do: wolontariat, ogłoszenia o pracę, szkolenia i wydarzenia, materiały edukacyjne.
            </p>
            <p x-show="role === 'pr_editor'" x-cloak class="mt-1.5 rounded border border-purple-200 bg-purple-50 px-3 py-2 text-xs text-purple-800">
                <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                Redaktor PR ma dostęp do: aktualności, blog, landing pages, działania, ankiety.
            </p>
            @if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'blog_editor'))
                {{-- Blog jako dodatek do roli (np. koordynator, redaktor BIP). Admin i „Edytor bloga” mają blog i tak. --}}
                <label x-show="! ['admin', 'blog_editor'].includes(role)" x-cloak class="mt-3 flex min-h-11 items-start gap-2 rounded-md bg-gray-50 px-3 py-2 text-sm text-ink">
                    <input type="hidden" name="blog_editor" value="0">
                    <input type="checkbox" name="blog_editor" value="1" @checked(old('blog_editor', $user->blog_editor ?? false))
                        class="mt-0.5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                    <span><span class="font-bold">Także edytor bloga</span>
                        <span class="block text-xs text-muted">Dodaje do tej roli pełny dostęp do bloga: wpisy, kategorie, autorzy i komentarze.</span></span>
                </label>
            @endif
            <p x-show="role === 'blog_editor'" x-cloak class="mt-1.5 rounded-md bg-brand-light px-3 py-2 text-xs text-ink">
                <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                Edytor bloga ma dostęp tylko do bloga: wpisy (także import z Worda), kategorie, autorzy i moderacja komentarzy, oraz do biblioteki mediów. Nie edytuje stron, aktualności ani ustawień.
            </p>
            <p x-show="role === 'bip_editor_plus'" x-cloak class="mt-1.5 rounded-md bg-brand-light px-3 py-2 text-xs text-ink">
                <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                Edytor BIP+ ma dostęp do modułu BIP oraz sprawozdań finansowych.
            </p>
            <p x-show="role === 'bip_editor'" x-cloak class="mt-1.5 rounded-md bg-brand-light px-3 py-2 text-xs text-ink">
                <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                Edytor BIP ma dostęp wyłącznie do modułu BIP. Imię i nazwisko są wymagane — widoczne publicznie na stronie BIP.
            </p>
            <p x-show="role === 'newsletter_editor'" x-cloak class="mt-1.5 rounded-md bg-brand-light px-3 py-2 text-xs text-ink">
                <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                Redaktor newslettera ma dostęp tylko do newslettera: tworzy i edytuje kampanie (Mosaico), szablony i maile systemowe, widzi raporty. Nie wysyła kampanii i nie ma dostępu do danych subskrybentów.
            </p>
            <p x-show="role === 'newsletter_publisher'" x-cloak class="mt-1.5 rounded-md bg-brand-light px-3 py-2 text-xs text-ink">
                <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                Wydawca newslettera może to co redaktor, a do tego wysyła i planuje kampanie oraz zarządza subskrybentami, listami i segmentami (w tym eksport danych). Bez ustawień newslettera.
            </p>
            <p x-show="role === 'editor'" x-cloak class="mt-1.5 px-3 py-2 text-xs text-gray-700 rounded-md bg-gray-50">
                <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                Edytor (grupy) ma dostęp tylko do modułów przypisanych przez grupę poniżej.
            </p>
        </div>

        <div id="group-field" x-data="{ role: '{{ old('role', $user->role ?? 'editor') }}' }" x-show="role === 'editor'" x-cloak
            @change.window="role = document.getElementById('role').value">
            <label for="user_group_id" class="mb-1 block text-sm font-bold">Grupa</label>
            <select id="user_group_id" name="user_group_id" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                <option value="">— brak (bez dostępu do modułów) —</option>
                @foreach ($groups as $group)
                    <option value="{{ $group->id }}" {{ (int) old('user_group_id', $user->user_group_id) === $group->id ? 'selected' : '' }}>
                        {{ $group->name }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-muted">Decyduje, do których modułów panelu edytor ma dostęp. Dotyczy tylko roli Edytor (grupy).</p>
            @error('user_group_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

            {{-- Dodatkowe grupy (jak kilka be_groups w TYPO3): uprawnienia się sumują, wygrywa szersze. --}}
            @if (\App\Models\User::supportsExtraGroups() && $groups->count() > 1)
                @php $extraSel = array_map('intval', (array) old('extra_group_ids', $user->exists ? $user->extraGroups()->pluck('user_groups.id')->all() : [])); @endphp
                <fieldset class="mt-4">
                    <legend class="mb-1 text-sm font-bold">Dodatkowe grupy</legend>
                    <p id="extra-groups-help" class="mb-2 text-xs text-muted">Np. „Redakcja aktualności” + „Koordynacja szkoleń”. Moduły, gałęzie stron i typy bloków z grup się sumują; publikować może, gdy pozwala na to którakolwiek grupa.</p>
                    <div class="grid gap-x-4 rounded-md bg-gray-50 p-2 sm:grid-cols-2" aria-describedby="extra-groups-help">
                        @foreach ($groups as $group)
                            <label class="flex min-h-9 items-center gap-2 px-1 text-sm">
                                <input type="checkbox" name="extra_group_ids[]" value="{{ $group->id }}" @checked(in_array($group->id, $extraSel, true)) class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                                {{ $group->name }}
                            </label>
                        @endforeach
                    </div>
                    @error('extra_group_ids.*') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </fieldset>
            @endif
        </div>

        {{-- Gałęzie stron tej osoby (jak „DB mounts” w TYPO3): widzi i edytuje w module Strony tylko zaznaczone strony z podstronami.
             Sumują się z gałęziami z grupy. Dla ról Edytor (grupy), Edytor treści i Samodzielny edytor. --}}
        @php
            $mountSel = array_map('intval', (array) old('page_mounts', $user->page_mounts ?? []));
            $mountPages = \App\Models\Page::forCurrentSite()->where('type', '!=', 'about_person')->orderBy('order')->orderBy('title')->get(['id', 'title', 'parent_id']);
            $mountByParent = $mountPages->groupBy(fn ($p) => $p->parent_id && $mountPages->contains('id', $p->parent_id) ? $p->parent_id : 0);
            $renderMounts = function ($parentId, $depth) use (&$renderMounts, $mountByParent, $mountSel) {
                $html = '';
                foreach ($mountByParent->get($parentId, collect()) as $p) {
                    $html .= '<li><label class="flex min-h-9 items-center gap-2 rounded px-1 text-sm hover:bg-white" style="padding-left:'.(0.25 + $depth * 1.25).'rem">'
                        .'<input type="checkbox" name="page_mounts[]" value="'.$p->id.'"'.(in_array($p->id, $mountSel, true) ? ' checked' : '').' class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">'
                        .'<span>'.e($p->title).'</span>'
                        .($mountByParent->has($p->id) ? '<span class="text-xs text-muted">(+ '.$mountByParent->get($p->id)->count().' podstron)</span>' : '')
                        .'</label></li>';
                    $html .= $renderMounts($p->id, $depth + 1);
                }

                return $html;
            };
        @endphp
        <fieldset id="page-mounts-field" x-data="{ role: '{{ old('role', $user->role ?? 'editor') }}' }" x-show="['editor', 'content_editor', 'independent_editor'].includes(role)" x-cloak
            @change.window="role = document.getElementById('role').value">
            <legend class="mb-1 text-sm font-bold">Gałęzie stron tej osoby</legend>
            <p id="page-mounts-help" class="mb-2 text-xs text-muted">Zaznacz strony (działy), np. stronę ośrodka. Osoba zobaczy w module Strony tylko je i ich podstrony — drzewo zaczyna się od nich — i tylko tam doda nowe strony. Sumuje się z gałęziami z grupy. Bez zaznaczenia — bez ograniczenia (albo jak w grupie).</p>
            @if ($mountPages->isEmpty())
                <p class="text-xs text-muted">Brak stron w serwisie.</p>
            @else
                <div class="max-h-72 overflow-y-auto rounded-md bg-gray-50 p-2" aria-describedby="page-mounts-help">
                    <ul role="list">{!! $renderMounts(0, 0) !!}</ul>
                </div>
            @endif
            @error('page_mounts.*') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </fieldset>

        {{-- Ważność konta (jak start/stop w TYPO3): praktykant, audytor dostępności, redakcja jednego wydarzenia. --}}
        @if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'active_until'))
            @php $warsaw = fn ($d) => $d ? $d->copy()->timezone('Europe/Warsaw')->format('Y-m-d\TH:i') : ''; @endphp
            <fieldset>
                <legend class="mb-1 text-sm font-bold">Ważność konta</legend>
                <p id="account-window-help" class="mb-2 text-xs text-muted">Puste — konto bez ograniczeń. Poza tym czasem nie da się zalogować, a zalogowana osoba zostanie wylogowana. Czas polski.</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="active_from" class="mb-1 block text-sm">Aktywne od</label>
                        <input type="datetime-local" id="active_from" name="active_from" value="{{ old('active_from', $warsaw($user->active_from)) }}" aria-describedby="account-window-help" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    </div>
                    <div>
                        <label for="active_until" class="mb-1 block text-sm">Wygasa</label>
                        <input type="datetime-local" id="active_until" name="active_until" value="{{ old('active_until', $warsaw($user->active_until)) }}" aria-describedby="account-window-help" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    </div>
                </div>
                @error('active_from') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                @error('active_until') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                @if ($user->exists && ($msg = $user->accountWindowState()))
                    <p class="mt-2 text-sm font-bold text-red-700">{{ $msg === 'expired' ? 'Konto wygasło — osoba nie może się zalogować.' : 'Konto jeszcze nieaktywne.' }}</p>
                @endif
            </fieldset>
        @endif

        <div>
            <label for="password" class="mb-1 block text-sm font-bold">
                {{ $user->exists ? 'Nowe hasło' : 'Hasło' }}
            </label>
            <input type="password" id="password" name="password" autocomplete="new-password"
                placeholder="{{ $user->exists ? 'zostaw puste, aby nie zmieniać' : '' }}"
                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @if ($user->exists)
            <div>
                <label for="admin_scheme" class="mb-1 block text-sm font-bold">Schemat kolorów panelu</label>
                <select id="admin_scheme" name="admin_scheme" aria-describedby="admin_scheme_help" class="min-h-11 w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    @foreach (\App\Models\User::ADMIN_SCHEMES as $val => [$label, $hint])
                        <option value="{{ $val }}" @selected(old('admin_scheme', $user->adminScheme()) === $val)>{{ $label }} — {{ $hint }}</option>
                    @endforeach
                </select>
                <p id="admin_scheme_help" class="mt-1 text-xs text-muted">Wygląd panelu tej osoby. Może go też zmienić sama w Mój profil → Wygląd panelu.</p>
                @error('admin_scheme') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="border-t border-gray-100 pt-5">
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="hidden" name="local_login_allowed" value="0">
                <input type="checkbox" name="local_login_allowed" value="1"
                    {{ old('local_login_allowed', $user->local_login_allowed ?? false) ? 'checked' : '' }}
                    class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                Dostęp awaryjny (logowanie hasłem gdy MS wyłączone)
            </label>
            <p class="ml-6 mt-1 text-xs text-muted">
                Pozwala temu kontu logować się hasłem nawet gdy opcja „tylko Microsoft 365" jest aktywna. Używaj tylko dla konta zapasowego.
            </p>
        </div>

        <div class="flex items-center gap-3 border-t border-gray-100 pt-5">
            <button type="submit" class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Zapisz</button>
            <a href="{{ route('admin.uzytkownicy.index') }}" class="text-sm text-muted hover:text-brand-dark">Anuluj</a>
        </div>
    </form>

    @if ($user->exists)
        <div class="mt-6 max-w-xl p-6 rounded-md bg-white">
            <h2 class="text-sm font-bold text-ink">Logowanie Microsoft 365</h2>
            @if ($user->microsoft_id)
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="inline-flex items-center gap-2 text-sm text-green-700">
                        <i class="fa-brands fa-microsoft"></i>
                        Konto połączone z Microsoft 365 — użytkownik może logować się przez SSO.
                    </p>
                    <form method="POST" action="{{ route('admin.uzytkownicy.microsoft.unlink', $user) }}"
                        onsubmit="return confirm('Odłączyć konto Microsoft 365 od tego użytkownika?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded border border-amber-300 px-3 py-1.5 text-sm font-medium text-amber-700 hover:bg-amber-50">
                            <i class="fa-solid fa-link-slash"></i> Odłącz konto
                        </button>
                    </form>
                </div>
            @else
                <p class="mt-3 text-sm text-muted">
                    Brak połączenia. Konto zostanie powiązane automatycznie, gdy użytkownik pierwszy raz zaloguje się przez
                    Microsoft 365 tym samym adresem e-mail.
                </p>
            @endif
        </div>
    @endif
@endsection
