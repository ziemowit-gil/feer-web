@php
    $map = ['completed' => ['bg-green-50 text-green-900', 'fa-circle-check'], 'pending' => ['bg-amber-50 text-amber-900', 'fa-clock'],
        'failed' => ['bg-red-50 text-red-900', 'fa-circle-xmark'], 'refunded' => ['bg-gray-100 text-ink', 'fa-rotate-left'], 'cancelled' => ['bg-gray-100 text-ink', 'fa-ban'],
        'active' => ['bg-green-50 text-green-900', 'fa-circle-check'], 'past_due' => ['bg-red-50 text-red-900', 'fa-triangle-exclamation'],
        'draft' => ['bg-gray-100 text-ink', 'fa-pen'], 'ended' => ['bg-gray-100 text-ink', 'fa-flag-checkered']];
    [$cls, $icon] = $map[$status] ?? ['bg-gray-100 text-ink', 'fa-circle'];
@endphp
<span class="inline-flex items-center gap-1 whitespace-nowrap rounded px-2 py-0.5 text-xs font-bold {{ $cls }}"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i>{{ $label }}</span>
