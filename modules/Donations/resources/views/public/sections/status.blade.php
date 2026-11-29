{{-- Status wpłaty na stronie po płatności (też blok [zbiorka-status]). Wymaga $payment, $campaign, $amount, $t, $locale. --}}
@if ($payment->status === 'completed')
    <h1>{{ $t('thanks.title') }}</h1>
    <p class="dn-alert dn-alert--ok" role="status">{{ $t('thanks.completed', ['amount' => $amount, 'email' => $payment->snapshot('email')]) }}</p>
    @if ($campaign?->tr('thank_you', $locale))
        @foreach (preg_split('/\n\s*\n/', trim($campaign->tr('thank_you', $locale))) as $para)<p>{!! nl2br(e($para)) !!}</p>@endforeach
    @endif
@elseif ($payment->status === 'pending')
    <h1>{{ $t('thanks.title') }}</h1>
    <p class="dn-alert dn-alert--info" role="status">{{ $t('thanks.pending') }}</p>
@else
    <h1>{{ $t('thanks.failed') }}</h1>
    <p class="dn-alert dn-alert--error" role="alert">{{ $t('thanks.failed') }}</p>
    @if ($campaign)<p><a class="dn-btn" href="{{ route('donations.show', $campaign) }}?lang={{ $locale }}">{{ $t('thanks.retry') }}</a></p>@endif
@endif
