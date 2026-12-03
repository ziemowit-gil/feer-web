@extends('admin.layout')

@section('title', 'Dział BIP — '.$category->name)

@section('content')
    @include('bip::admin.nav-tabs')
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ route('admin.bip-dzialy.update', $category) }}" class="space-y-4 rounded-md bg-white p-6">
        @csrf @method('PUT')
        @include('bip::admin.categories.fields')
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Zapisz</button>
            <a href="{{ route('admin.bip-dzialy.index') }}" class="text-sm text-gray-700 underline">Anuluj</a>
        </div>
    </form>
    <form method="POST" action="{{ route('admin.bip-dzialy.destroy', $category) }}" class="mt-4">
        @csrf @method('DELETE')
        <button type="submit" class="text-sm font-bold text-red-700 underline">Usuń pusty dział</button>
    </form>
@endsection
