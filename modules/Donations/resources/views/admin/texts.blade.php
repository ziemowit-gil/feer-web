@extends('admin.layout')
@section('title', 'Teksty modułu darowizn')
@section('content')
    @include('donations::admin.partials.nav')
    @php $labels = \Modules\Donations\Http\Controllers\Admin\TextController::GROUP_LABELS; @endphp
    <p class="mb-4 text-sm text-muted">Wszystko, co widzi darczyńca: etykiety, komunikaty błędów, zgody RODO, e-maile i szablon potwierdzenia PDF — w trzech językach. Puste pole = tekst domyślny (pokazany jako podpowiedź). Zmienne zaczynają się od dwukropka, np. <code>:amount</code> — nie tłumacz ich.</p>
    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        @include('donations::admin.partials.block-content', ['owner' => 'thanks', 'title' => 'Strona po płatności (edytor blokowy)', 'help' => 'Bloki pod komunikatem o statusie wpłaty.'])
        @include('donations::admin.partials.block-content', ['owner' => 'manage', 'title' => 'Zarządzanie wpłatami cyklicznymi (edytor blokowy)', 'help' => 'Bloki na stronie /wesprzyj/moje-wplaty.'])
    </div>
    <div class="grid gap-6 lg:grid-cols-4">
        <nav aria-label="Grupy tekstów" class="lg:col-span-1">
            <ul class="space-y-1 text-sm">
                @foreach ($groups as $g => $keys)
                    <li><a href="{{ route('admin.donations_module.texts.edit', ['grupa' => $g]) }}" @if ($g === $group) aria-current="page" @endif
                        class="flex justify-between rounded-md px-3 py-2 font-bold {{ $g === $group ? 'bg-brand-dark text-white' : 'bg-white hover:bg-brand-light' }}"><span>{{ $labels[$g] ?? $g }}</span><span class="text-xs font-normal">{{ count($keys) }}</span></a></li>
                @endforeach
            </ul>
        </nav>
        <form method="POST" action="{{ route('admin.donations_module.texts.update') }}" class="space-y-4 lg:col-span-3">
            @csrf @method('PUT')
            <h2 class="text-lg font-bold">{{ $labels[$group] ?? $group }}</h2>
            @foreach ($groups[$group] as $key)
                @php $field = str_replace('.', '__', $key); $long = mb_strlen(\Modules\Donations\Services\Texts::default($key, 'pl')) > 90; @endphp
                <fieldset class="rounded-md bg-white p-4">
                    <legend class="px-1 font-mono text-xs font-bold text-muted">{{ $key }}</legend>
                    <div class="grid gap-3 md:grid-cols-3">
                        @foreach ($locales as $code => $langLabel)
                            @php $id = 't-' . $field . '-' . $code; $value = $overrides[$key][$code] ?? ''; $default = \Modules\Donations\Services\Texts::default($key, $code); @endphp
                            <div class="{{ $long ? 'md:col-span-3' : '' }}">
                                <label for="{{ $id }}" class="mb-1 block text-xs font-bold">{{ $langLabel }}</label>
                                @if ($long)
                                    <textarea id="{{ $id }}" name="t[{{ $field }}][{{ $code }}]" rows="{{ $key === 'pdf.template' ? 14 : 5 }}" lang="{{ $code }}" placeholder="{{ $default }}" class="w-full rounded border-gray-300 text-sm {{ $key === 'pdf.template' ? 'font-mono text-xs' : '' }}">{{ $value }}</textarea>
                                @else
                                    <input id="{{ $id }}" name="t[{{ $field }}][{{ $code }}]" value="{{ $value }}" lang="{{ $code }}" placeholder="{{ $default }}" class="w-full rounded border-gray-300 text-sm">
                                @endif
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <button class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink" type="submit">Zapisz teksty</button>
        </form>
    </div>
@endsection
