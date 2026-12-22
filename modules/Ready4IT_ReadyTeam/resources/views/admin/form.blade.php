@extends('admin.layout')

@section('title', $member->exists ? 'Edytuj osobę' : 'Nowa osoba')

@section('content')
    @include('readyteam::admin._css')
    @if (session('status'))<p class="mb-4 rounded-md bg-brand-light px-4 py-2 text-sm text-ink" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())
        <div class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><p class="font-bold">Popraw formularz:</p><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <p class="mb-4"><a href="{{ route('admin.readyteam.index') }}" class="rt-btn" style="background:#fff"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> ReadyTeam</a></p>
    @php $picked = array_map('intval', (array) old('groups', $member->exists ? $member->groups->pluck('id')->all() : [])); @endphp
    <form method="POST" enctype="multipart/form-data" action="{{ $member->exists ? route('admin.readyteam.update', $member->id) : route('admin.readyteam.store') }}" class="rt-grid">
        @csrf
        @if ($member->exists) @method('PUT') @endif
        <div class="rt-card">
            <label>Imię i nazwisko<input type="text" name="name" required maxlength="160" value="{{ old('name', $member->name) }}"></label>
            <label>Rola w jednym zdaniu<input type="text" name="role" maxlength="160" value="{{ old('role', $member->role) }}"></label>
            <label>Opis<textarea name="bio" rows="9" maxlength="5000">{{ old('bio', $member->bio) }}</textarea></label>
            <label>Profil LinkedIn<input type="url" name="linkedin_url" maxlength="500" placeholder="https://www.linkedin.com/in/" value="{{ old('linkedin_url', $member->linkedin_url) }}"></label>
        </div>
        <div class="rt-card">
            <label class="rt-check"><input type="checkbox" name="is_published" value="1" @checked($errors->any() ? old('is_published') : $member->is_published)> Widoczna na stronie</label>
            <fieldset><legend class="mb-1 font-bold">Grupy</legend>
                @forelse ($groups as $group)
                    <label class="rt-check"><input type="checkbox" name="groups[]" value="{{ $group->id }}" @checked(in_array($group->id, $picked, true))> {{ $group->name }}</label>
                @empty
                    <p class="rt-hint">Najpierw dodaj grupę na liście ReadyTeam.</p>
                @endforelse
            </fieldset>
            <div>
                @if ($photo = $member->photoUrl())
                    <img src="{{ $photo }}" alt="Obecne zdjęcie" class="mb-2 h-32 w-32 rounded-md object-cover">
                    <label class="rt-check"><input type="checkbox" name="remove_photo" value="1"> Usuń zdjęcie</label>
                @endif
                <label for="rt-photo">Zdjęcie</label>
                <input id="rt-photo" type="file" name="photo" accept="image/*" class="mt-1 w-full text-sm" aria-describedby="rt-photo-hint">
                <p id="rt-photo-hint" class="rt-hint mt-1">Kwadrat, najlepiej 900 × 900 px, do 6 MB. Dodaj je za zgodą tej osoby, a przy niepełnoletnich także opiekuna.</p>
            </div>
            <label>Kolejność<input type="number" name="order" min="0" max="999" value="{{ old('order', $member->order) }}"></label>
            <button class="rt-btn is-main">Zapisz</button>
        </div>
    </form>
@endsection
