<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventRequest;
use App\Models\Event;
use App\Services\SzoClient;
use App\Services\SzoFormMirror;
use App\Models\Facilitator;
use App\Models\Faq;
use App\Models\LandingPage;
use App\Models\News;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Panel admin: pełny CRUD szkoleń/wydarzeń z archiwizacją, klonowaniem, operacjami
 * zbiorczymi i konwersją na aktualność lub landing page.
 *
 * Metody: index(), archive(), restore(), create(), store(), edit(), update(), destroy(),
 *         clone(), bulk(), toNews(), toLanding().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class EventController extends Controller
{
    use \App\Http\Controllers\Concerns\CopiesToSite;

    /** Wyświetla stronę statystyk wydarzeń. */
    public function stats()
    {
        $base = fn () => Event::forCurrentSite()->whereNull('archived_at');

        $total     = Event::forCurrentSite()->count();
        $active    = $base()->count();
        $archived  = Event::forCurrentSite()->whereNotNull('archived_at')->count();
        $published = $base()->where('is_published', true)->count();
        $drafts    = $base()->where('is_published', false)->count();

        $upcoming = Event::forCurrentSite()->upcoming()->count();
        $past = $base()->where('is_published', true)
            ->where(function ($q) {
                $q->where('ends_at', '<', now())
                  ->orWhere(function ($inner) {
                      $inner->whereNull('ends_at')->whereDate('starts_at', '<', now());
                  });
            })->count();

        $byType = $base()->selectRaw('type, count(*) as cnt')->groupBy('type')->pluck('cnt', 'type');
        $byMode = $base()->selectRaw('mode, count(*) as cnt')->groupBy('mode')->pluck('cnt', 'mode');

        $seriesCount    = $base()->whereNotNull('recurrence_type')->whereNull('recurrence_parent_id')->count();
        $instancesCount = $base()->whereNotNull('recurrence_parent_id')->count();

        $withUrl       = $base()->whereNotNull('registration_url')->where('registration_url', '!=', '')->count();
        $emailOnly     = $base()->where(fn ($q) => $q->whereNull('registration_url')->orWhere('registration_url', ''))
                                ->whereNotNull('contact_email')->where('contact_email', '!=', '')->count();
        $noRegistration = max(0, $active - $withUrl - $emailOnly);

        $withFacilitator = $base()->whereNotNull('facilitator_name')->where('facilitator_name', '!=', '')->count();

        $currentYear = now()->year;
        $rawByMonth  = $base()->whereYear('starts_at', $currentYear)
            ->selectRaw('MONTH(starts_at) as m, count(*) as cnt')
            ->groupBy('m')
            ->pluck('cnt', 'm');
        $byMonth = collect(range(1, 12))->map(fn ($m) => (int) $rawByMonth->get($m, 0));

        return view('admin.events.stats', compact(
            'total', 'active', 'archived', 'published', 'drafts',
            'upcoming', 'past',
            'byType', 'byMode',
            'seriesCount', 'instancesCount',
            'withUrl', 'emailOnly', 'noRegistration',
            'withFacilitator',
            'byMonth', 'currentYear',
        ));
    }

    /** Wyświetla listę wydarzeń — aktywnych lub zarchiwizowanych (parametr ?archived=1). */
    public function index(Request $request)
    {
        $showArchived = $request->boolean('archived');

        $events = Event::forCurrentSite()->when($showArchived,
            fn ($q) => $q->whereNotNull('archived_at'),
            fn ($q) => $q->whereNull('archived_at'))
            ->withCount('instances')
            // Moduł Ready4IT Meetupy: liczba potwierdzonych uczestników na liście.
            ->when(\App\Support\Ready4it::meetupsActive(), fn ($q) => $q->with(['meetup' => fn ($m) => $m
                ->withCount(['registrations as confirmed_count' => fn ($r) => $r->where('status', 'confirmed')])]))
            ->orderByDesc('starts_at')
            ->get();

        $archivedCount = Event::forCurrentSite()->whereNotNull('archived_at')->count();

        return view('admin.events.index', compact('events', 'showArchived', 'archivedCount'));
    }

    /** Schowaj wydarzenie z domyślnej listy (ręczna archiwizacja). */
    public function archive(Event $event)
    {
        $event->update(['archived_at' => now()]);

        return redirect()->back()->with('status', 'Wydarzenie zostało zarchiwizowane.');
    }

    /** Przywróć wydarzenie z archiwum na aktywną listę. */
    public function restore(Event $event)
    {
        $event->update(['archived_at' => null]);

        return redirect()->back()->with('status', 'Wydarzenie zostało przywrócone z archiwum.');
    }

    /** Wyświetla formularz tworzenia nowego wydarzenia. */
    public function create()
    {
        return view('admin.events.form', [
            'event' => new Event([
                'type' => 'szkolenie',
                'mode' => 'stacjonarnie',
                'registration_cta_label' => 'Zapisz się',
                'is_published' => true,
            ]),
            'allFaqs' => $this->faqOptions(),
            'facilitatorCatalog' => $this->facilitatorCatalog(),
            'szoForms' => app(SzoClient::class)->forms(),
        ]);
    }

    /** Zapisuje nowe wydarzenie z FAQ i zdjęciem prowadzącej. */
    public function store(EventRequest $request)
    {
        $data = $this->prepared($request);
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? '') ?: $data['title']);

        $event = Event::create($data);
        $this->syncFacilitatorPhoto($request, $event);
        $this->syncCover($request, $event);
        $this->syncFaqs($request, $event);

        if ($event->isSeries()) {
            $count = $event->generateInstances();
            $suffix = $count > 0 ? " Wygenerowano {$count} " . ($count === 1 ? 'instancję' : ($count < 5 ? 'instancje' : 'instancji')) . ' serii.' : '';
            return redirect()->route('admin.wydarzenia.index')->with('status', "Wydarzenie zostało dodane.{$suffix}");
        }

        return redirect()->route('admin.wydarzenia.index')->with('status', 'Wydarzenie zostało dodane.');
    }

    /** Wyświetla formularz edycji wydarzenia. */
    public function edit(Event $event)
    {
        return view('admin.events.form', [
            'event' => $event,
            'allFaqs' => $this->faqOptions(),
            'facilitatorCatalog' => $this->facilitatorCatalog(),
            'szoForms' => app(SzoClient::class)->forms(),
        ]);
    }

    /** Katalog prowadzących jako tablica do Alpine.js. */
    private function facilitatorCatalog(): array
    {
        return Facilitator::orderBy('name')
            ->get()
            ->map->toPickerArray()
            ->toArray();
    }

    /** Globalne pytania FAQ do dopięcia (puste, gdy moduł FAQ wyłączony). */
    private function faqOptions()
    {
        return SiteSetting::current()->isModuleEnabled('faq')
            ? Faq::orderBy('category')->orderBy('order')->orderBy('id')->get()
            : collect();
    }

    /** Aktualizuje wydarzenie wraz z FAQ i zdjęciem prowadzącej. */
    public function update(EventRequest $request, Event $event)
    {
        $data = $this->prepared($request);
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? '') ?: $data['title'], $event->id);

        $oldRecurrenceType = $event->recurrence_type;
        $event->update($data);
        $this->syncFacilitatorPhoto($request, $event);
        $this->syncCover($request, $event);
        $this->syncFaqs($request, $event);

        if ($event->isSeries()) {
            // Seria — regeneruj instancje (nowe parametry lub zmiana daty)
            $count = $event->generateInstances();
            $suffix = $count > 0
                ? " Zaktualizowano serię: {$count} " . ($count === 1 ? 'instancja' : ($count < 5 ? 'instancje' : 'instancji')) . '.'
                : ' Seria bez instancji (sprawdź datę zakończenia).';
            return redirect()->route('admin.wydarzenia.index')->with('status', "Wydarzenie zostało zaktualizowane.{$suffix}");
        }

        // Usunięto cykl z wydarzenia, które wcześniej było serią — posprzątaj sieroty
        if ($oldRecurrenceType && ! $event->recurrence_type) {
            Event::where('recurrence_parent_id', $event->id)->each->delete();
        }

        return redirect()->route('admin.wydarzenia.index')->with('status', 'Wydarzenie zostało zaktualizowane.');
    }

    /** Usuwa wydarzenie (wraz z całą serią, gdy to rekord-rodzic). */
    public function destroy(Request $request, Event $event)
    {
        if ($event->isSeries() || $request->boolean('delete_series')) {
            // Usuń wszystkie instancje serii, a potem samego rodzica
            $count = $event->instances()->count();
            $event->instances()->each->delete();
            $event->delete();
            $label = $count > 0 ? " (usunięto też {$count} " . ($count === 1 ? 'instancję' : ($count < 5 ? 'instancje' : 'instancji')) . ' serii)' : '';
            return redirect()->route('admin.wydarzenia.index')->with('status', "Seria wydarzeń została usunięta{$label}.");
        }

        if ($event->isInstance()) {
            // Usuwamy tylko tę instancję (seria zostaje)
            $event->delete();
            return redirect()->route('admin.wydarzenia.index')->with('status', 'Instancja serii została usunięta.');
        }

        $event->delete();

        return redirect()->route('admin.wydarzenia.index')->with('status', 'Wydarzenie zostało usunięte.');
    }

    /** Klonuje wydarzenie jako szkic bez daty, kopiując powiązane FAQ. */
    /** Kopiuje wydarzenie (z pytaniami FAQ i zdjęciem prowadzącej) do innej witryny sieci jako szkic. */
    public function copyToSite(Request $request, Event $event)
    {
        $target = $this->copyTargetSite($request, $event);
        if ($target instanceof \Illuminate\Http\RedirectResponse) {
            return $target;
        }

        $copy = $event->replicate();
        $copy->site_id = $target->id;
        $copy->slug = $this->uniqueSlug($event->title);
        $copy->is_published = false;
        $copy->is_featured = false;
        $copy->archived_at = null;
        $copy->recurrence_type = null;
        $copy->recurrence_ends_at = null;
        $copy->recurrence_parent_id = null;
        $copy->save();

        foreach ($event->faqs()->get() as $faq) {
            $copy->faqs()->create($faq->only(['question', 'answer', 'order']));
        }
        $this->copyMediaTo($event, $copy, 'facilitator_photo');
        $this->copyMediaTo($event, $copy, 'cover');

        return back()->with('status', "Skopiowano wydarzenie „{$event->title}” do witryny „{$this->siteLabel($target)}” jako szkic. Sprawdź termin po przełączeniu na tę witrynę (został taki sam jak w oryginale).");
    }

    public function clone(Event $event)
    {
        $clone = $event->replicate();
        $clone->title = "{$event->title} (kopia)";
        $clone->slug = $this->uniqueSlug($clone->title);
        $clone->is_published = false;
        $clone->is_featured = false;
        $clone->archived_at = null;
        // Klon to nowe, samodzielne wydarzenie — bez powiązania z serią
        $clone->recurrence_type = null;
        $clone->recurrence_ends_at = null;
        $clone->recurrence_parent_id = null;
        $clone->save();

        foreach ($event->faqs()->get() as $faq) {
            $clone->faqs()->create($faq->only(['question', 'answer', 'order']));
        }

        return redirect()->route('admin.wydarzenia.edit', $clone)
            ->with('status', 'Wydarzenie zostało sklonowane jako "' . $clone->title . '". Jest zapisane jako szkic — zmień termin (jest taki sam jak w oryginale).');
    }

    /** Wykonuje operację zbiorczą na zaznaczonych wydarzeniach (archiwizacja, przywrócenie, usunięcie). */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:archive,restore,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $events = Event::whereIn('id', $data['ids'])->get();

        if ($events->isEmpty()) {
            return redirect()->back()->with('error', 'Nie znaleziono wydarzeń do przetworzenia.');
        }

        $count = $events->count();

        match ($data['action']) {
            'archive' => Event::whereIn('id', $events->pluck('id'))->update(['archived_at' => now()]),
            'restore' => Event::whereIn('id', $events->pluck('id'))->update(['archived_at' => null]),
            'delete' => $events->each->delete(),
        };

        $message = match ($data['action']) {
            'archive' => "Zarchiwizowano wydarzeń: {$count}.",
            'restore' => "Przywrócono z archiwum wydarzeń: {$count}.",
            'delete' => "Usunięto wydarzeń: {$count}.",
        };

        return redirect()->back()->with('status', $message);
    }

    /**
     * Utwórz aktualność (News) na podstawie wydarzenia — jako szkic do
     * przejrzenia. Treść składamy z terminu, miejsca, opisu, prowadzącej
     * i linku do zapisów; zdjęcie prowadzącej (jeśli jest) kopiujemy jako
     * zdjęcie newsa. Redagujemy dalej już w edytorze aktualności.
     */
    public function toNews(Event $event)
    {
        abort_unless(SiteSetting::current()->isModuleEnabled('news'), 404);

        $news = News::create([
            'title' => $event->title,
            'slug' => $this->uniqueNewsSlug($event->title),
            'excerpt' => $event->lead,
            'audience' => $event->audience ?: 'brand',
            'content' => $this->newsContentFromEvent($event),
            'published_at' => now(),
            'is_published' => false,
        ]);

        if ($photo = $event->getFirstMedia('facilitator_photo')) {
            $photo->copy($news, 'image');
        }

        return redirect()->route('admin.newsy.edit', $news)
            ->with('status', 'Aktualność “' . $news->title . '” utworzona jako szkic.')
            ->with('preview_url', $news->previewUrl());
    }

    /**
     * Tworzy landing page webinaru na podstawie wydarzenia (szkic do przejrzenia),
     * przenosząc termin, miejsce, opis, prowadzącego i link zapisu.
     */
    public function toLanding(Event $event)
    {
        abort_unless(SiteSetting::current()->isModuleEnabled('landing'), 404);

        $landing = LandingPage::create([
            'slug' => $this->uniqueLandingSlug($event->slug),
            'title' => $event->title,
            'is_published' => false,
            'hero_eyebrow' => Event::TYPES[$event->type] ?? null,
            'hero_title' => $event->title,
            'hero_lead' => $event->lead,
            'hero_cta_label' => $event->registration_cta_label ?: 'Zapisz się',
            'hero_cta_url' => $event->registration_url,
            'event_start' => $event->starts_at,
            'event_location' => $event->location ?: ($event->mode === 'zdalnie' ? 'Online' : $event->modeLabel()),
            'speakers' => $event->hasFacilitator() ? [[
                'name' => $event->facilitator_name,
                'role' => $event->facilitator_role,
                'bio' => $event->facilitator_bio,
                'photo' => $event->getFirstMediaUrl('facilitator_photo') ?: '',
            ]] : [],
            'section_order' => ['speakers', 'benefits', 'agenda'],
            'form_title' => 'Zapisz się na: '.$event->title,
        ]);

        return redirect()->route('admin.lp.edit', $landing)
            ->with('status', 'Utworzono landing page na podstawie wydarzenia. Zapisany jako szkic — uzupełnij treść i opublikuj.');
    }

    /** Unikalny slug landing page'a wyprowadzony ze sluga wydarzenia. */
    private function uniqueLandingSlug(string $base): string
    {
        $base = $base ?: 'landing';
        $slug = $base;
        $i = 1;

        while (LandingPage::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }

    /** Treść newsa (HTML) złożona z pól wydarzenia; dane użytkownika escapujemy. */
    private function newsContentFromEvent(Event $event): string
    {
        $parts = [
            '<p><strong>Termin:</strong> '.e($event->dateRangeLabel()).'</p>',
            '<p><strong>Miejsce:</strong> '.e($event->modeLabel().($event->location ? ' · '.$event->location : '')).'</p>',
        ];

        if (filled($event->description)) {
            foreach (preg_split('/\n{2,}/', trim($event->description)) as $paragraph) {
                $parts[] = '<p>'.nl2br(e(trim($paragraph))).'</p>';
            }
        }

        if ($event->hasFacilitator()) {
            $parts[] = '<h2>Prowadzący / Prowadząca</h2>';
            $line = trim($event->facilitator_name.($event->facilitator_role ? ' — '.$event->facilitator_role : ''));
            if ($line !== '') {
                $parts[] = '<p><strong>'.e($line).'</strong></p>';
            }
            if (filled($event->facilitator_bio)) {
                $parts[] = '<p>'.nl2br(e(trim($event->facilitator_bio))).'</p>';
            }
        }

        if ($event->registrationHref()) {
            $parts[] = '<p><a href="'.e($event->registrationHref()).'">'.e($event->registration_cta_label).'</a></p>';
        }

        return implode("\n", $parts);
    }

    /** Unikalny slug dla nowo tworzonej aktualności. */
    private function uniqueNewsSlug(string $base): string
    {
        $slug = Str::slug($base) ?: 'aktualnosc';
        $candidate = $slug;
        $i = 2;

        while (News::where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }

    /** Znormalizowane dane z żądania (checkbox publikacji, domyślne wartości). */
    private function prepared(EventRequest $request): array
    {
        $data = $request->validated();
        // „Zapisz wersję roboczą” zapisuje bez publikacji, niezależnie od przełącznika.
        $data['is_published'] = $request->boolean('draft') ? false : $request->boolean('is_published');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['show_benefits'] = $request->boolean('show_benefits');
        $data['hide_registration'] = $request->boolean('hide_registration');
        $data['order'] = $data['order'] ?? 0;
        $data['registration_cta_label'] = trim((string) ($data['registration_cta_label'] ?? '')) ?: 'Zapisz się';

        // Formularz zapisów z SZO: odświeżamy jego lustro w CMS-ie przy każdym zapisie wydarzenia.
        $data = app(SzoFormMirror::class)->attach($data, $data['contact_email'] ?? null);

        // Pliki, FAQ i pomocnicze pola obsługujemy osobno.
        unset($data['cover'], $data['remove_cover'], $data['facilitator_photo'], $data['remove_facilitator_photo'], $data['faqs'], $data['global_faqs'], $data['delete_series']);

        return $data;
    }

    /**
     * Zsynchronizuj FAQ wydarzenia: usuwamy dotychczasowe i zapisujemy na nowo
     * (pomijając wiersze bez pytania), zachowując kolejność z formularza.
     */
    private function syncFaqs(EventRequest $request, Event $event): void
    {
        $event->faqs()->delete();

        collect($request->input('faqs', []))
            ->map(fn ($row) => [
                'question' => trim((string) ($row['question'] ?? '')),
                'answer' => trim((string) ($row['answer'] ?? '')),
            ])
            ->filter(fn ($row) => $row['question'] !== '' && $row['answer'] !== '')
            ->values()
            ->each(fn ($row, $i) => $event->faqs()->create($row + ['order' => $i]));

        // Globalne FAQ dopięte relacją — na stronie wydarzenia wyświetlane razem z własnymi.
        $event->globalFaqs()->sync(array_map('intval', array_filter((array) $request->input('global_faqs', []))));
    }

    /** Wgraj/usuń/skopiuj zdjęcie prowadzącej (kolekcja jednoplikowa). */
    private function syncFacilitatorPhoto(EventRequest $request, Event $event): void
    {
        if ($request->hasFile('facilitator_photo')) {
            $event->addMediaFromRequest('facilitator_photo')->toMediaCollection('facilitator_photo');
        } elseif ($request->boolean('remove_facilitator_photo')) {
            $event->clearMediaCollection('facilitator_photo');
        } elseif ($request->filled('facilitator_id')) {
            $facilitator = Facilitator::find($request->input('facilitator_id'));
            if ($facilitator && ($photo = $facilitator->getFirstMedia('photo'))) {
                $event->clearMediaCollection('facilitator_photo');
                $photo->copy($event, 'facilitator_photo');
            }
        }
    }

    /** Wgraj/usuń grafikę wydarzenia (pole widoczne w szablonie „ready4it”). */
    private function syncCover(EventRequest $request, Event $event): void
    {
        if ($request->hasFile('cover')) {
            $event->addMediaFromRequest('cover')->toMediaCollection('cover');
        } elseif ($request->boolean('remove_cover')) {
            $event->clearMediaCollection('cover');
        }
    }

    /** Unikalny slug wydarzenia (pomijając bieżące przy edycji). */
    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'wydarzenie';
        $candidate = $slug;
        $i = 2;

        while (Event::where('slug', $candidate)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }
}
