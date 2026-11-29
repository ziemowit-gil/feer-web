<?php

declare(strict_types=1);

namespace Modules\Donations\Support;

use Modules\Donations\Models\Campaign;
use Modules\Donations\Services\ModuleAccess;

/**
 * Edycja ze strony: odnośniki „Edytuj” przy każdej sekcji strony zbiórki i pasek edycji na górze.
 * Pokazujemy tylko to, na co pozwala rola osoby w module; goście nie widzą nic.
 */
final class FrontEdit
{
    /** Jeden przycisk edycji na stronę (na żądanie): pierwszy wywołujący go dostaje, kolejni nie. */
    public static function claimButton(): bool
    {
        $attrs = request()->attributes;
        if ($attrs->get('dn_edit_button')) {
            return false;
        }
        $attrs->set('dn_edit_button', true);

        return true;
    }

    public static function enabled(): bool
    {
        return auth()->check() && ModuleAccess::allows(auth()->user());
    }

    /** @return list<array{label: string, url: string}> */
    public static function forSection(string $section, Campaign $campaign, string $locale = 'pl'): array
    {
        if (! self::enabled()) {
            return [];
        }
        $u = auth()->user();
        $edit = fn (string $anchor) => route('admin.donations_module.campaigns.edit', $campaign) . '#' . $anchor;
        $links = match ($section) {
            'intro' => [['Tytuł, wstęp i zdjęcie', $edit('sec-basic'), 'campaigns.manage']],
            'progress' => [['Cel i termin', $edit('sec-basic'), 'campaigns.manage'], ['Środki spoza CMS', $edit('sec-external'), 'contributions.manage']],
            'content' => [['Treść w edytorze blokowym', route('admin.donations_module.content.edit', ['campaign:' . $campaign->id, $locale]), 'campaigns.manage']],
            'ticker' => [['Lista ostatnich wpłat', $edit('sec-social'), 'campaigns.manage']],
            'form' => [['Kwoty i kafelki', $edit('sec-amounts'), 'campaigns.manage'], ['Teksty formularza', route('admin.donations_module.texts.edit', ['grupa' => 'form']), 'texts.manage'],
                ['Bramki płatności', route('admin.donations_module.gateways.index'), 'gateways.manage']],
            'offline' => [['Rachunki bankowe', route('admin.donations_module.rachunki.index'), 'bank.manage'], ['Przelew i BLIK w kampanii', $edit('sec-offline'), 'campaigns.manage']],
            'page' => [['Kampania', route('admin.donations_module.campaigns.edit', $campaign), 'campaigns.manage'], ['Układ strony', $edit('sec-basic'), 'campaigns.manage'],
                ['Treść (bloki)', route('admin.donations_module.content.edit', ['campaign:' . $campaign->id, $locale]), 'campaigns.manage'],
                ['Wygląd i pasek na stronie', route('admin.donations_module.settings.edit') . '#theme-h', 'settings.manage'],
                ['Teksty', route('admin.donations_module.texts.edit'), 'texts.manage'], ['Wpłaty', route('admin.donations_module.payments.index', ['campaign' => $campaign->id]), 'payments.view']],
            default => [],
        };

        return array_values(array_map(fn ($l) => ['label' => $l[0], 'url' => $l[1]], array_filter($links, fn ($l) => ModuleAccess::can($u, $l[2]))));
    }

    /** Odnośnik do edycji strony modułu (po płatności, samoobsługa). */
    public static function forModulePage(string $owner, string $locale = 'pl'): array
    {
        if (! self::enabled() || ! ModuleAccess::can(auth()->user(), 'texts.manage')) {
            return [];
        }

        return [['label' => 'Treść strony w edytorze blokowym', 'url' => route('admin.donations_module.content.edit', [$owner, $locale])],
            ['label' => 'Teksty', 'url' => route('admin.donations_module.texts.edit', ['grupa' => $owner === 'thanks' ? 'thanks' : 'manage'])]];
    }
}
