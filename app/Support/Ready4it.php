<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Project;
use App\Modules\ModuleManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/** Dane wspólne dla widoków szablonu „ready4it” (strona główna, wydarzenia, stopka). */
class Ready4it
{
    /** Opublikowane wydarzenia od pół roku wstecz, rosnąco: lista i kalendarz (templates/ready4it/partials/agenda). */
    public static function agenda(): Collection
    {
        return Event::query()->forCurrentSite()
            ->when(self::meetupsActive(), fn ($q) => $q->with('meetup'))
            ->where('is_published', true)->whereNull('archived_at')
            ->where('starts_at', '>=', now()->subMonths(6)->startOfMonth())
            ->orderBy('starts_at')->orderBy('order')
            ->limit(120)->get();
    }

    /** Czy działa moduł Ready4IT Meetupy (modules/Ready4IT_Meetupy). */
    public static function meetupsActive(): bool
    {
        return app(ModuleManager::class)->isActive('ready4it_meetupy') && Route::has('meetupy.signup');
    }

    /** Dane meetupu dopięte do wydarzenia albo null (brak danych lub wyłączony moduł). */
    public static function meetup(Event $event): ?Model
    {
        return self::meetupsActive() ? $event->meetup?->setRelation('event', $event) : null;
    }

    /**
     * Zapisy na wydarzenie: formularz meetupu ma pierwszeństwo przed linkiem z wydarzenia.
     *
     * @return array{url: ?string, label: string, external: bool, status: ?string}
     */
    public static function signup(Event $event): array
    {
        $meetup = self::meetup($event);
        if ($meetup && $meetup->signup_enabled) {
            $state = $meetup->signupState();

            return [
                'url' => $meetup->acceptsSignups() ? '#zapisy-meetup' : null,
                'label' => $state === 'waitlist' ? 'Lista rezerwowa' : 'Zapisz się',
                'external' => false,
                'status' => $meetup->stateLabel(),
            ];
        }
        $url = $event->isPast() ? null : $event->registrationHref();

        return ['url' => $url, 'label' => $event->registration_cta_label ?: 'Zapisz się', 'external' => $event->registrationIsExternal(), 'status' => $url ? 'Zapisy trwają' : null];
    }

    /** Najbliższe spotkanie cyklu (projektu) z modułu meetupów. */
    public static function nextInProject(Project $project): ?Event
    {
        return self::meetupsActive()
            ? Event::upcoming()->forCurrentSite()->whereHas('meetup', fn ($q) => $q->where('project_id', $project->id))->first()
            : null;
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
