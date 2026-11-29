{{-- Przyciski „Edytuj w edytorze blokowym” dla każdego języka. Parametry: $owner, $title, $help. --}}
@php $status = \Modules\Donations\Services\ContentPages::status($owner); @endphp
<div class="rounded-md bg-gray-50 p-4">
    <p class="font-bold">{{ $title }}</p>
    <p class="mb-3 text-xs text-muted">{{ $help }}</p>
    <ul class="flex flex-wrap gap-2 text-sm">
        @foreach (\Modules\Donations\Services\Locale::enabled() as $code => $langLabel)
            <li><a href="{{ route('admin.donations_module.content.edit', [$owner, $code]) }}" class="inline-flex items-center gap-2 rounded bg-white px-3 py-2 font-bold text-brand-dark shadow-sm hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i> Edytuj bloki — {{ $langLabel }}
                <span class="text-xs font-normal {{ $status[$code] ? 'text-green-900' : 'text-muted' }}">({{ $status[$code] ? 'ma treść' : 'pusto' }})</span></a></li>
        @endforeach
    </ul>
</div>
