<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Dane wspólne dla widoków szablonu „ready4it” (strona główna, wydarzenia, stopka). */
class Ready4it
{
    /** Opublikowane wydarzenia od pół roku wstecz, rosnąco: lista i kalendarz (templates/ready4it/partials/agenda). */
    public static function agenda(): Collection
    {
        return Event::query()->forCurrentSite()
            ->where('is_published', true)->whereNull('archived_at')
            ->where('starts_at', '>=', now()->subMonths(6)->startOfMonth())
            ->orderBy('starts_at')->orderBy('order')
            ->limit(120)->get();
    }

    /** Trwające działania najwyższego poziomu; najpierw oznaczone „na stronie głównej”, a gdy ich brak — wszystkie. */
    public static function projects(int $limit): Collection
    {
        $query = fn () => Project::forCurrentSite()->where('is_published', true)->where('is_completed', false)
            ->whereNull('parent_id')->orderBy('order')->orderBy('title')->limit($limit);
        $home = $query()->onHome()->get();

        return $home->isNotEmpty() ? $home : $query()->get();
    }

    /** Opis wydarzenia: zwykły tekst z zachowanymi wierszami, a do tego nagłówki, listy, pogrubienia i linki z Markdown. HTML jest usuwany. */
    public static function richText(string $text): string
    {
        return Str::markdown($text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
    }
}
