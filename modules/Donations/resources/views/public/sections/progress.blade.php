{{-- Sekcja układu strony zbiórki: Pasek postępu, liczba darczyńców i data końca. Nadpisanie w szablonie witryny: templates/<szablon>/donations/sections/progress.blade.php --}}
@if ($campaign->isGoal())
    <div class="dn-progress">
        <label for="dn-progress" class="dn-sr">{{ $t('campaign.progress_label') }}</label>
        <progress id="dn-progress" max="100" value="{{ $campaign->progressPercent() }}">{{ $campaign->progressPercent() }}%</progress>
        <p class="dn-progress-figures"><span>{{ $t('campaign.raised', ['raised' => $M($campaign->raised_amount), 'goal' => $M($campaign->goal_amount)]) }} ({{ $campaign->progressPercent() }}%)</span>
            @if ($campaign->show_donors_count)<span>{{ \Modules\Donations\Services\Texts::choice('campaign.donors', $campaign->donors_count, [], $locale) }}</span>@endif</p>
        @if ($campaign->ends_at)<p class="dn-muted">{{ $t('campaign.ends', ['date' => $campaign->ends_at->format('d.m.Y')]) }}</p>@endif
    </div>
@elseif ($campaign->show_donors_count && $campaign->raised_amount > 0)
    <p class="dn-muted">{{ $t('campaign.raised_nogoal', ['raised' => $M($campaign->raised_amount)]) }} · {{ \Modules\Donations\Services\Texts::choice('campaign.donors', $campaign->donors_count, [], $locale) }}</p>
@endif
