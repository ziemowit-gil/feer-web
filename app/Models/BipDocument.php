<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Dokument Biuletynu Informacji Publicznej.
 *
 * Wymogi ustawowe BIP: autor wprowadzenia, data dodania i ostatniej zmiany
 * przechowywane są w polach `created_by`, `created_at`, `updated_by`,
 * `updated_at`. Historia wersji (HasRevisions) umożliwia podgląd zmian
 * i ich cofanie. SoftDeletes zapewnia archiwizację usuniętych treści.
 */
class BipDocument extends Model implements HasMedia
{
    use SoftDeletes;
    use InteractsWithMedia;
    use \App\Models\Concerns\HasRevisions;
    use \App\Models\Concerns\LogsActivity;
    use \App\Models\Concerns\BelongsToSite;

    /**
     * Kategorie dokumentów BIP zgodne z art. 6 ustawy o dostępie do informacji
     * publicznej (Dz.U. 2001 nr 112 poz. 1198 z późn. zm.).
     *
     * Kolejność odpowiada strukturze art. 6 ust. 1 pkt 1–5.
     */
    public const CATEGORIES = [
        // pkt 1 — Informacje o podmiocie
        'subject_status'    => 'Status prawny i forma prawna',
        'subject_scope'     => 'Przedmiot działania i kompetencje',
        'subject_persons'   => 'Organy i osoby funkcyjne',
        'subject_structure' => 'Struktura organizacyjna',
        // pkt 2 — Majątek publiczny
        'property'          => 'Majątek i nieruchomości',
        'public_projects'   => 'Działania ze środków publicznych',
        // pkt 3 — Informacje o działaniu
        'operations'        => 'Tryb działania i obsługa spraw',
        'registers'         => 'Rejestry i ewidencje',
        // pkt 4 — Dokumenty urzędowe
        'official_docs'     => 'Dokumenty urzędowe',
        // pkt 5 — Zamówienia i finanse
        'procurement'       => 'Zamówienia publiczne',
        'finance'           => 'Sprawozdania finansowe i budżet',
        // Pozostałe
        'other'             => 'Inne',
    ];

    /**
     * Kategorie wymagane przepisami (art. 6 ust. 1 ustawy).
     * Użyte w panelu do oznaczania brakujących sekcji.
     */
    public const REQUIRED_CATEGORIES = [
        'subject_status', 'subject_scope', 'subject_persons', 'subject_structure',
        'property', 'operations', 'official_docs', 'finance',
    ];

    protected $fillable = [
        'title', 'slug', 'category', 'content', 'summary',
        'is_published', 'published_at', 'order', 'created_by', 'updated_by',
        // Moduł BIP (modules/Bip) — kolumny z migracji 2026_12_03_6…; bez nich pomijane (BipSchema).
        'author_name', 'produced_at', 'bip_category_id', 'archived_at', 'archive_reason',
        'pending_approval', 'submitted_by_id',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'produced_at'  => 'datetime',
        'archived_at'  => 'datetime',
        'approved_at'  => 'datetime',
        'pending_approval' => 'boolean',
        'order'        => 'integer',
    ];

    /** Powód zmiany podany przez redaktora — zapisywany w wersji (HasRevisions) i w rejestrze zmian. */
    public ?string $revisionReason = null;

    public function revisionFields(): array
    {
        return ['title', 'slug', 'category', 'content', 'summary'];
    }

    /** Metryczka zapisywana w każdej wersji (bez porównywania w historii). */
    public function revisionExtraFields(): array
    {
        return array_values(array_filter(['author_name', 'produced_at'], fn ($c) => \Modules\Bip\Support\BipSchema::document($c)));
    }

    /** W BIP nic się nie kasuje — także starsze wersje treści. */
    public function revisionLimit(): ?int
    {
        return null;
    }

    /** Kto wytworzył informację: osoba lub komórka z metryczki, a bez niej — wprowadzający. */
    public function producerName(): string
    {
        return trim((string) ($this->author_name ?? '')) ?: ($this->creator?->name ?? 'redakcja');
    }

    /** Data i godzina wytworzenia informacji (bez osobnej daty — data wprowadzenia). */
    public function producedAt(): \Illuminate\Support\Carbon
    {
        return $this->produced_at ?? $this->created_at ?? now();
    }

    /**
     * Opublikowane i aktualne: z modułem BIP także bez publikacji zaplanowanej na przyszłość
     * (harmonogram) i bez dokumentów w archiwum (archived_at minęło).
     */
    public function scopePublished(Builder $query): Builder
    {
        $query->where($this->qualifyColumn('is_published'), true);
        if (\Modules\Bip\Support\BipSchema::document('archived_at')) {
            $query->where(fn ($q) => $q->whereNull($this->qualifyColumn('published_at'))->orWhere($this->qualifyColumn('published_at'), '<=', now()))
                ->where(fn ($q) => $q->whereNull($this->qualifyColumn('archived_at'))->orWhere($this->qualifyColumn('archived_at'), '>', now()));
        }

        return $query;
    }

    /** Informacje w archiwum BIP (opublikowane, z minioną datą archiwizacji). */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('is_published'), true)
            ->whereNotNull($this->qualifyColumn('archived_at'))->where($this->qualifyColumn('archived_at'), '<=', now());
    }

    /** Publikacja zaplanowana na przyszłość (harmonogram). */
    public function isScheduled(): bool
    {
        return $this->is_published && $this->published_at && $this->published_at->isFuture();
    }

    public function isArchived(): bool
    {
        return ($this->archived_at ?? null) !== null && $this->archived_at->lte(now());
    }

    /** Czy obywatel może otworzyć dokument (także archiwalny), a nie tylko zaplanowany czy ukryty. */
    public function isPubliclyVisible(): bool
    {
        return $this->is_published && ! (\Modules\Bip\Support\BipSchema::document('archived_at') && $this->isScheduled());
    }

    /** Dokument z innej witryny sieci nie jest osiągalny pod adresem tej witryny (także w panelu). */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)->forCurrentSite();
    }

    /** Publiczny adres dokumentu — na witrynie, do której należy (np. sub-witrynie BIP). */
    public function publicUrl(): string
    {
        $site = $this->site ?? SiteSetting::current();

        // Witryna BIP bez własnej domeny głównej witryny jest pokazywana pod jej /bip.
        if ($site->isBipSite() && ! $site->domain && ! $site->parentSite?->isSubsite()) {
            return route('bip.document', $this->slug);
        }

        if ($site->isSubsite()) {
            return rtrim(current_site_url($site), '/').'/'.config('bip.path', 'bip').'/'.$this->slug;
        }

        return route('bip.document', $this->slug);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files');
    }

    /** Dział menu przedmiotowego (moduł BIP). */
    public function bipCategory()
    {
        return $this->belongsTo(\Modules\Bip\Models\BipCategory::class, 'bip_category_id');
    }

    /** Redaktor zatwierdzający publikację (obieg akceptacji modułu BIP). */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function submittedBy()
    {
        return $this->belongsTo(User::class, 'submitted_by_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function categoryLabel(): string
    {
        if ($this->bip_category_id && \Modules\Bip\Support\SubjectMenu::available() && $this->bipCategory) {
            return $this->bipCategory->name;
        }

        return self::CATEGORIES[$this->category] ?? self::CATEGORIES['other'];
    }

    /** Ikona Font Awesome dla pliku wg rozszerzenia. */
    public function fileIcon(Media $media): string
    {
        return match (strtolower($media->extension)) {
            'pdf'                        => 'fa-file-pdf',
            'doc', 'docx', 'odt'         => 'fa-file-word',
            'xls', 'xlsx', 'ods', 'csv'  => 'fa-file-excel',
            'zip', '7z', 'rar'           => 'fa-file-zipper',
            'jpg', 'jpeg', 'png', 'webp', 'gif' => 'fa-file-image',
            default                      => 'fa-file-lines',
        };
    }

    /** Pliki załączone do dokumentu. */
    public function attachedFiles(): Collection
    {
        return $this->getMedia('files');
    }

    protected static function booted(): void
    {
        static::creating(function (BipDocument $doc) {
            $doc->created_by ??= auth()->id();
            $doc->updated_by = auth()->id();
            if ($doc->is_published && ! $doc->published_at) {
                $doc->published_at = now();
            }
        });

        static::updating(function (BipDocument $doc) {
            $doc->updated_by = auth()->id();
            if ($doc->is_published && ! $doc->published_at) {
                $doc->published_at = now();
            }
        });
    }
}
