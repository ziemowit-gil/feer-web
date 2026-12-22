<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Project extends Model implements HasMedia
{
    use \App\Models\Concerns\HasBlockContent;
    use \App\Models\Concerns\Approvable;
    use \App\Models\Concerns\RedirectsOldSlug;
    use \App\Models\Concerns\BelongsToSite;
    use \App\Models\Concerns\BuildsSitePublicUrls;
    use \App\Models\Concerns\ScopedByEditor;
    use \App\Models\Concerns\HasRevisions;
    use \App\Models\Concerns\LogsActivity;
    use \Illuminate\Database\Eloquent\SoftDeletes;
    use InteractsWithMedia;
    use Searchable;

    public function toSearchableArray(): array
    {
        return [
            'title'    => $this->title,
            'excerpt'  => $this->excerpt,
            'for_whom' => $this->for_whom,
            'content'  => strip_tags((string) $this->content),
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->is_published && ! $this->trashed();
    }

    public function revisionFields(): array
    {
        return ['title', 'slug', 'excerpt', 'for_whom', 'content', 'why', 'outcomes', 'meta_title', 'meta_description'];
    }

    protected $fillable = [
        'unpublish_at', 'reviewed_at',
        'site_id', 'created_by', 'category_id', 'title', 'nav_title', 'slug', 'excerpt', 'for_whom', 'audience', 'accent_color', 'since', 'image_alt', 'image_hero', 'content', 'blocks', 'why', 'outcomes', 'is_published', 'show_on_home', 'hero_style', 'layout_template', 'coordinator_id', 'is_completed', 'completed_at', 'is_paid', 'pricing', 'order',
        'meta_title', 'meta_description', 'pending_approval', 'submitted_by_id',
        'coordinator_name', 'coordinator_email', 'coordinator_phone', 'coordinator_phone_hours', 'is_featured_contact', 'show_coordinator',
        'custom_sections', 'sections_as_tabs', 'sections_nav', 'sidebar_buttons', 'sidebar_note', 'parent_id', 'inherit', 'is_offered', 'paid_info_show', 'paid_info_text', 'terms', 'kind', 'quick_facts', 'easy_summary', 'main_cta', 'metrics', 'testimonials', 'faq', 'status', 'starts_on', 'ends_on', 'stages', 'team', 'funding', 'funding_notice', 'show_legacy_box', 'legacy_url', 'banners',
    ];

    /**
     * Grupy pól, które poddziałanie może dziedziczyć z działania nadrzędnego (klucz => [etykieta, pola kolumn]).
     * Obraz dziedziczy się osobno (media), dlatego klucz „image" nie ma kolumn poza opisem alternatywnym.
     */
    public const INHERITABLE = [
        'category'    => ['Kategoria', ['category_id']],
        'excerpt'    => ['Krótki opis (zajawka)', ['excerpt']],
        'content'    => ['Opis, uzasadnienie i efekty', ['content', 'why', 'outcomes']],
        'for_whom'   => ['Dla kogo i od kiedy', ['for_whom', 'since']],
        'image'      => ['Zdjęcie', ['image_alt']],
        'look'       => ['Kolorystyka (grupa docelowa i akcent)', ['audience', 'accent_color']],
        'coordinator' => ['Koordynator i kontakt', ['coordinator_id', 'coordinator_name', 'coordinator_email', 'coordinator_phone', 'coordinator_phone_hours', 'show_coordinator', 'is_featured_contact']],
        'pricing'    => ['Płatność i cennik', ['is_paid', 'pricing']],
        'terms'      => ['Kto może wziąć udział', ['terms']],
        'extras'     => ['W skrócie, wskaźniki, opinie i FAQ', ['quick_facts', 'easy_summary', 'main_cta', 'metrics', 'testimonials', 'faq']],
        'buttons'    => ['Przyciski i notka pod menu sekcji', ['sidebar_buttons', 'sidebar_note']],
    ];

    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Metryczka („Pokaż metkę”) na stronie działania: cały serwis albo pozycja „Strony działań” w ustawieniach metryczki. */
    public function showsMetka(): bool
    {
        $settings = SiteSetting::current();

        return match ($settings->metka_mode ?? 'off') {
            'all' => true,
            'types' => in_array(self::METKA_TYPE, (array) ($settings->metka_types ?? []), true),
            default => false,
        };
    }

    /**
     * Zdjęcie koordynatora z jego strony w zespole (osoba „O organizacji”): dopasowanie po e-mailu,
     * a gdy go brak — po imieniu i nazwisku. Null, gdy nie ma osoby ze zdjęciem (wtedy avatar z inicjałami).
     */
    /**
     * Banery wybrane dla tego działania: aktywne pojedyncze banery (w oknie czasowym) i slugi stref z modułu Banery.
     *
     * @return array{banners: \Illuminate\Support\Collection, zones: array<int, string>}
     */
    public function bannerSelection(): array
    {
        $sel = (array) ($this->banners ?? []);
        $ids = array_values(array_filter(array_map('intval', (array) ($sel['banners'] ?? []))));
        $zones = array_values(array_filter(array_map('strval', (array) ($sel['zones'] ?? []))));

        $banners = $ids
            ? \App\Models\Banner::whereIn('id', $ids)->get()
                ->filter(fn ($b) => $b->is_active && ! $b->isScheduled() && ! $b->isExpired())
                ->sortBy(fn ($b) => array_search($b->id, $ids, true))
                ->values()
            : collect();

        return ['banners' => $banners, 'zones' => $zones];
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(Coordinator::class);
    }

    public function coordinatorPhoto(): ?string
    {
        if ($this->coordinator_id && ($c = once(fn () => Coordinator::withoutGlobalScopes()->with('personPage')->find($this->coordinator_id)))) {
            return $c->photoUrl();
        }
        $email = mb_strtolower(trim((string) $this->coordinator_email));
        $name = trim((string) $this->coordinator_name);
        if ($email === '' && $name === '') {
            return null;
        }

        return once(function () use ($email, $name) {
            $person = Page::query()->forCurrentSite()->where('type', 'about_person')->where('is_published', true)
                ->whereNotNull('content_image')->where('content_image', '!=', '')
                ->where(fn ($q) => $q
                    ->when($email !== '', fn ($w) => $w->orWhereRaw('lower(person_email) = ?', [$email]))
                    ->when($name !== '', fn ($w) => $w->orWhere('title', $name)))
                ->first();

            return $person?->content_image;
        });
    }

    /** Klucz „Strony działań” w liście typów metryczki (obok typów stron). */
    public const METKA_TYPE = '__projects';

    /** Tylko działania zaznaczone „Pokaż na stronie głównej” (przed migracją kolumny — bez filtra). */
    public function scopeOnHome($query)
    {
        return once(fn () => \Illuminate\Support\Facades\Schema::hasColumn('projects', 'show_on_home'))
            ? $query->where('show_on_home', true)
            : $query;
    }

    protected $casts = [
        'unpublish_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'is_published' => 'boolean',
        'pending_approval' => 'boolean',
        'is_completed' => 'boolean',
        'show_on_home' => 'boolean',
        'completed_at' => 'date',
        'is_paid' => 'boolean',
        'pricing' => 'array',
        'is_featured_contact' => 'boolean',
        'show_coordinator' => 'boolean',
        'show_legacy_box' => 'boolean',
        'banners' => 'array',
        'image_hero' => 'boolean',
        'sections_as_tabs' => 'boolean',
        'custom_sections' => 'array',
        'sidebar_buttons' => 'array',
        'inherit' => 'array',
        'is_offered' => 'boolean',
        'paid_info_show' => 'boolean',
        'terms' => 'array',
        'quick_facts' => 'array',
        'main_cta' => 'array',
        'metrics' => 'array',
        'testimonials' => 'array',
        'faq' => 'array',
        'starts_on' => 'date',
        'ends_on' => 'date',
        'stages' => 'array',
        'team' => 'array',
        'funding' => 'array',
        'blocks' => 'array',
    ];

    /** Mikropis do list działań: zajawka, a gdy jej brak — „dla kogo”, a potem początek treści. */
    public function teaser(int $limit = 140): ?string
    {
        $text = trim((string) ($this->excerpt ?: $this->for_whom));
        if ($text === '') {
            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />', '</li>'], ' ', (string) $this->content)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        }

        return $text === '' ? null : \Illuminate\Support\Str::limit(strip_tags($text), $limit);
    }

    /** Zakres edytora: działania tylko z kategorii wskazanych w grupie użytkownika. */
    public function constrainForEditor($query, User $user): void
    {
        if (($ids = $user->allowedProjectCategoryIds()) !== null) {
            $query->whereIn($this->getTable().'.category_id', $ids);
        }
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)->forCurrentSite();
    }

    /** Rodzaje działania: zwykłe działanie albo usługa wyłącznie odpłatna. */
    /** Szablony strony działania (wybór w panelu): klucz => [nazwa, opis]. Oba nowe mają menu podstron z boku; treść jest ta sama. */
    public const LAYOUT_TEMPLATES_INFO = [
        'classic' => ['Klasyczny (obecny)', 'Treść po lewej, panel boczny (menu podstron, kontakt, harmonogram) po prawej. Menu boczne albo zakładki, zależnie od ustawienia nawigacji.'],
        'left' => ['Panel po lewej', 'Menu podstron po lewej, treść po prawej, jak w dokumentacji. Menu boczne włącza się samo.'],
        'three' => ['Trzy kolumny', 'Wąskie menu podstron po lewej, treść pośrodku, kontakt i harmonogram po prawej. Menu boczne włącza się samo.'],
    ];

    public const LAYOUT_TEMPLATES = ['classic', 'left', 'three'];

    public const KINDS = ['project' => 'Działanie (bezpłatny lub z formami udziału)', 'paid_offer' => 'Usługa wyłącznie odpłatna', 'foundation_activity' => 'Działanie Fundacji (bez uczestników, z relacją)', 'publishing' => 'Działalność wydawnicza (z listą publikacji)', 'product' => 'Produkt lub narzędzie (bez informacji o udziale)'];

    /** Forma realizacji w „W skrócie". */
    public const MODES = ['onsite' => 'Stacjonarnie', 'online' => 'Online', 'hybrid' => 'Stacjonarnie i online'];

    /** Uproszczona forma: Fundacja coś robi (np. wyjazd na wydarzenie) i publikuje relację — bez uczestników, udziału i odpłatności. */
    public function isFoundationActivity(): bool
    {
        return $this->kind === 'foundation_activity';
    }

    /** Produkt lub narzędzie (np. SektorCMS): układ zwykłego działania, bez „Udziału” i odpłatności. */
    public function isProduct(): bool
    {
        return $this->kind === 'product';
    }

    /** Działalność wydawnicza: układ zwykłego działania plus lista publikacji (wpisy typu „Publikacja” z tym działaniem). */
    public function isPublishing(): bool
    {
        return $this->kind === 'publishing';
    }

    public function isPaidOffer(): bool
    {
        return $this->kind === 'paid_offer';
    }

    /** Statusy realizacji projektu. */
    public const STATUSES = ['planned' => 'Planowany', 'active' => 'W trakcie', 'completed' => 'Zakończony'];

    /** Stany etapu harmonogramu. */
    public const STAGE_STATES = ['done' => 'Zrealizowany', 'current' => 'W trakcie', 'upcoming' => 'Zaplanowany'];

    public function partners(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Partner::class, 'project_partner')->withoutGlobalScopes();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'parent_id')->withoutGlobalScopes();
    }

    public function children(): HasMany
    {
        return $this->hasMany(Project::class, 'parent_id')->orderBy('order')->orderBy('title');
    }

    public function publishedChildren(): HasMany
    {
        return $this->children()->where('is_published', true);
    }

    /** Czy pole/grupa jest dziedziczona z działania nadrzędnego. */
    public function inherits(string $group): bool
    {
        return $this->parent_id && in_array($group, (array) $this->inherit, true);
    }

    /**
     * Nakłada wartości działania nadrzędnego na dziedziczone pola — tylko w odczycie publicznym (nie w panelu,
     * aby zapis formularza nie utrwalał cudzych wartości). Obraz dziedziczy accessor `image_url`.
     */
    /** Publiczny adres działania w jego witrynie (własna domena albo witryna główna). */
    public function publicUrl(): string
    {
        return $this->siteAwareRoute('projects.show', ['project' => $this->slug]);
    }

    protected static function booted(): void
    {
        static::retrieved(function (Project $project) {
            // Panel pokazuje i zapisuje własne wartości działania — podstawienia tylko w odczycie publicznym.
            if (app()->bound('request') && request()->routeIs('admin.*')) {
                return;
            }
            $raw = $project->getAttributes();
            $changed = false;

            // Dziedziczenie z działania nadrzędnego; koordynator — także bez zaznaczenia, gdy działanie nie ma własnego.
            $groups = (array) $project->inherit;
            if ($project->parent_id && blank($raw['coordinator_id'] ?? null) && blank($raw['coordinator_name'] ?? null) && blank($raw['coordinator_email'] ?? null)) {
                $groups[] = 'coordinator';
            }
            $groups = array_values(array_unique($groups));
            if ($project->parent_id && $groups !== []) {
                $parent = Project::withoutGlobalScopes()->find($project->parent_id);
                if ($parent && $parent->id !== $project->id) {
                    $parentRaw = $parent->getAttributes();
                    foreach ($groups as $group) {
                        foreach (self::INHERITABLE[$group][1] ?? [] as $field) {
                            if (array_key_exists($field, $parentRaw)) {
                                $raw[$field] = $parentRaw[$field];
                                $changed = true;
                            }
                        }
                    }
                }
            }

            // Koordynator z modułu „Koordynatorzy”: jego dane zastępują pola wpisane w działaniu.
            if (! empty($raw['coordinator_id'])) {
                $coordinator = once(fn () => Coordinator::withoutGlobalScopes()->get()->keyBy('id'))->get((int) $raw['coordinator_id']);
                if ($coordinator) {
                    $raw['coordinator_name'] = $coordinator->name;
                    $raw['coordinator_email'] = $coordinator->email;
                    $raw['coordinator_phone'] = $coordinator->phone;
                    $raw['coordinator_phone_hours'] = $coordinator->phone_hours;
                    $changed = true;
                }
            }

            if ($changed) {
                $project->setRawAttributes($raw, true);
            }
        });

        // Bloki edytora blokowego są aktualne tylko razem z `content` — zmiana treści gdzie indziej je unieważnia.
        static::saving(function (Project $project) {
            if ($project->blocksAreStale()) {
                $project->blocks = null;
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    public function attachments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('order');
    }

    /**
     * Published subpages attached to this project, linked from the project page.
     */
    public function publishedPages(): HasMany
    {
        return $this->pages()->where('is_published', true)->orderBy('order')->orderBy('title');
    }

    /** Tryb nawigacji sekcji na stronie działania: własny wybór działania, inaczej ustawienie serwisu ('tabs' | 'sidebar'). */
    public function sectionsNavMode(): string
    {
        // Szablony z menu po boku („Panel po lewej”, „Trzy kolumny”) zawsze używają menu bocznego.
        if (in_array($this->layout_template ?? null, ['left', 'three'], true)) {
            return 'sidebar';
        }

        $mode = $this->sections_nav ?: SiteSetting::current()->project_sections_nav;

        return $mode === 'sidebar' ? 'sidebar' : 'tabs';
    }

    /**
     * Drzewo podstron działania (dowolna głębokość): korzenie to strony powiązane z działaniem,
     * które nie leżą pod inną stroną działania; potomków dobieramy po parent_id.
     * Każdy węzeł dostaje relację `tree_children`. Dla widoku publicznego tylko opublikowane.
     */
    public function pageTree(bool $publishedOnly = false): \Illuminate\Support\Collection
    {
        $scope = fn ($q) => $publishedOnly ? $q->where('is_published', true) : $q;

        $all = $scope(Page::query())->where('project_id', $this->id)->get()->keyBy('id');
        $frontier = $all->keys()->all();
        for ($guard = 0; $frontier !== [] && $guard < 20; $guard++) {
            $found = $scope(Page::query())->whereIn('parent_id', $frontier)->whereNotIn('id', $all->keys())
                ->where('type', '!=', 'about_person')->get();
            $found->each(fn ($pg) => $all->put($pg->id, $pg));
            $frontier = $found->pluck('id')->all();
        }

        $byParent = $all->sortBy([['order', 'asc'], ['title', 'asc']])->groupBy(fn ($pg) => $all->has($pg->parent_id) ? $pg->parent_id : 0);
        $all->each(fn ($pg) => $pg->setRelation('tree_children', $byParent->get($pg->id, collect())->values()));

        return $byParent->get(0, collect())->values();
    }

    /**
     * Published news pinned to this project, newest first — shown as the
     * "Aktualności" section on the project page.
     */
    public function publishedNews(): HasMany
    {
        return $this->hasMany(News::class)
            ->where('is_published', true)
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    public function registerMediaConversions(?\Spatie\MediaLibrary\MediaCollections\Models\Media $media = null): void
    {
        $this->addMediaConversion('webp')->format('webp')->quality(85)->nonQueued();
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMedia('image')?->getAvailableUrl(['webp'])
                ?: ($this->inherits('image') ? $this->parent?->image_url : null),
        );
    }

    /**
     * The e-mail to show for this project: its coordinator's if one is set,
     * otherwise the site's general contact address.
     */
    public function contactEmail(): string
    {
        return $this->coordinator_email ?: SiteSetting::current()->contact_email;
    }

    /**
     * Whether the coordinator block should be shown for this project: it needs
     * the per-project toggle on AND the site-wide master switch on.
     */
    public function showsCoordinator(): bool
    {
        return $this->show_coordinator && SiteSetting::current()->show_coordinators;
    }

    /** Publiczny adres — cel przekierowania 301 ze starego adresu po zmianie sluga (RedirectsOldSlug). */
    public function redirectTargetUrl(): ?string
    {
        return route('projects.show', $this);
    }
}
