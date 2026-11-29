{{--
    Pole tłumaczone PL / EN / UA. Parametry: $name, $label, $value (array|null), opcjonalnie $type (input|textarea),
    $rows, $required (tylko PL), $help, $max.
--}}
@php
    $locales = \Modules\Donations\Services\Locale::enabled();
    $type = $type ?? 'input';
    $value = (array) ($value ?? []);
    $fid = 'f-' . str_replace(['[', ']', '.'], '-', $name);
    $inp = 'w-full rounded border-gray-300 focus:border-brand-dark focus:ring-brand-dark';
@endphp
<div x-data="{ lang: 'pl' }" class="space-y-1">
    <div class="flex flex-wrap items-end justify-between gap-2">
        <span id="{{ $fid }}-label" class="block text-sm font-bold text-ink">{{ $label }} @if ($required ?? false)<span class="text-red-700" aria-hidden="true">*</span>@endif</span>
        <div role="tablist" aria-label="Język: {{ $label }}" class="inline-flex gap-1 text-xs">
            @foreach ($locales as $code => $langLabel)
                <button type="button" role="tab" id="{{ $fid }}-tab-{{ $code }}" :aria-selected="lang === '{{ $code }}'" aria-controls="{{ $fid }}-panel-{{ $code }}"
                    @click="lang = '{{ $code }}'" :class="lang === '{{ $code }}' ? 'bg-brand-dark text-white' : 'bg-gray-100 text-ink hover:bg-brand-light'"
                    class="rounded px-2 py-1 font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">{{ $code === 'uk' ? 'UA' : strtoupper($code) }}@if (filled($value[$code] ?? null))<span class="sr-only"> (wypełnione)</span>@endif</button>
            @endforeach
        </div>
    </div>
    @foreach ($locales as $code => $langLabel)
        <div role="tabpanel" id="{{ $fid }}-panel-{{ $code }}" aria-labelledby="{{ $fid }}-tab-{{ $code }}" x-show="lang === '{{ $code }}'" @if ($code !== 'pl') x-cloak @endif>
            <label for="{{ $fid }}-{{ $code }}" class="sr-only">{{ $label }} — {{ $langLabel }}</label>
            @if ($type === 'textarea')
                <textarea id="{{ $fid }}-{{ $code }}" name="{{ $name }}[{{ $code }}]" rows="{{ $rows ?? 4 }}" class="{{ $inp }}" @if (($required ?? false) && $code === 'pl') required @endif @if ($help ?? null) aria-describedby="{{ $fid }}-help" @endif lang="{{ $code }}">{{ old(str_replace(['[', ']'], ['.', ''], $name) . '.' . $code, $value[$code] ?? '') }}</textarea>
            @else
                <input id="{{ $fid }}-{{ $code }}" name="{{ $name }}[{{ $code }}]" value="{{ old(str_replace(['[', ']'], ['.', ''], $name) . '.' . $code, $value[$code] ?? '') }}" class="{{ $inp }}" maxlength="{{ $max ?? 250 }}" @if (($required ?? false) && $code === 'pl') required @endif @if ($help ?? null) aria-describedby="{{ $fid }}-help" @endif lang="{{ $code }}">
            @endif
        </div>
    @endforeach
    @if ($help ?? null)<p id="{{ $fid }}-help" class="text-xs text-muted">{{ $help }} @if (count($locales) > 1) Puste EN/UA = wersja polska. @endif</p>@endif
</div>
