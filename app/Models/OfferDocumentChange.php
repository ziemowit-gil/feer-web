<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSite;
use App\Support\BlockRenderer;
use App\Support\Performance\FragmentCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Pozycja modułu „Nowości i zmiany na 2027 rok”: zmiana w ofercie szkoleniowej (z porównaniem 2026 → 2027) albo
 * w dokumencie (z plikiem do pobrania). Na stronie pokazuje je blok „changes2027” (App\Support\Blocks\Types\ChangesBlock).
 * Zapis i usunięcie czyszczą cache stron i danych witryny przez CacheInvalidator (config/performance.php → invalidate_on).
 */
class OfferDocumentChange extends Model
{
    use BelongsToSite;

    public const SCOPES = ['offer' => 'Oferta szkoleniowa 2027', 'document' => 'Zmiany w dokumentach'];

    public const TYPES = [
        'new' => ['label' => 'Nowość', 'icon' => 'fa-star'],
        'upgrade' => ['label' => 'Rozszerzenie', 'icon' => 'fa-arrow-trend-up'],
        'update' => ['label' => 'Aktualizacja', 'icon' => 'fa-rotate'],
        'retired' => ['label' => 'Wycofane', 'icon' => 'fa-box-archive'],
    ];

    /** Kogo dotyczy zmiana; „all” pokazuje się przy obu filtrach odbiorców. */
    public const AUDIENCES = ['all' => 'Wszystkich', 'institutions' => 'Instytucje i firmy', 'individuals' => 'Osoby prywatne'];

    public const QUARTERS = [1 => 'I kwartał 2027', 2 => 'II kwartał 2027', 3 => 'III kwartał 2027', 4 => 'IV kwartał 2027'];

    protected $fillable = [
        'site_id', 'scope', 'change_type', 'audience', 'title', 'what_changed', 'state_2026', 'state_2027', 'why_changed',
        'effective_from', 'quarter', 'document_url', 'media_id', 'related_page_id', 'is_highlighted', 'sort_order', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'quarter' => 'integer',
            'is_highlighted' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function relatedPage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'related_page_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Opublikowane pozycje bieżącej witryny jako tablice gotowe do widoku (cache danych w grupie witryny).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function forDisplay(): Collection
    {
        return collect(FragmentCache::data('offer-document-changes', 3600, fn () => static::query()->forCurrentSite()
            ->published()->ordered()->with(['media', 'relatedPage'])->get()
            ->map(fn (self $c) => $c->toDisplay())->all()));
    }

    /** @return array<string, mixed> */
    public function toDisplay(): array
    {
        $page = $this->relatedPage;

        return [
            'id' => $this->id,
            'scope' => $this->scope,
            'type' => array_key_exists($this->change_type, self::TYPES) ? $this->change_type : 'update',
            'audience' => array_key_exists((string) $this->audience, self::AUDIENCES) ? $this->audience : 'all',
            'title' => $this->title,
            'what' => (string) $this->what_changed,
            'before' => (string) $this->state_2026,
            'after' => (string) $this->state_2027,
            'why' => (string) $this->why_changed,
            'date' => $this->effective_from?->toDateString(),
            'date_label' => $this->effective_from ? CarbonImmutable::parse($this->effective_from)->locale('pl')->isoFormat('D MMMM YYYY') : null,
            'quarter' => $this->quarter && isset(self::QUARTERS[$this->quarter]) ? $this->quarter : $this->quarterFromDate(),
            'highlighted' => $this->is_highlighted,
            'doc_url' => $this->scope === 'document' ? $this->documentHref() : null,
            'doc_format' => $this->scope === 'document' ? $this->documentFormat() : null,
            'doc_size' => $this->scope === 'document' ? $this->documentSize() : null,
            'page_url' => $page && $page->is_published ? $page->publicUrl() : null,
            'page_title' => $page?->title,
        ];
    }

    /** Kwartał z daty „obowiązuje od”, gdy redakcja go nie wybrała (tylko daty w 2027 r.). */
    public function quarterFromDate(): ?int
    {
        if (! $this->effective_from || (int) $this->effective_from->format('Y') !== 2027) {
            return null;
        }

        return (int) ceil(((int) $this->effective_from->format('n')) / 3);
    }

    /** Adres dokumentu: plik z biblioteki mediów ma pierwszeństwo przed wpisanym adresem. */
    public function documentHref(): ?string
    {
        if ($this->media_id && $this->media) {
            return $this->media->getUrl();
        }

        return filled($this->document_url) ? $this->document_url : null;
    }

    /** Format pliku wielkimi literami (PDF, DOCX…), z nazwy pliku albo adresu. */
    public function documentFormat(): ?string
    {
        $name = $this->media_id && $this->media ? $this->media->file_name : (string) parse_url((string) $this->document_url, PHP_URL_PATH);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return preg_match('/^[a-z0-9]{2,5}$/', $ext) ? strtoupper($ext) : null;
    }

    /** Rozmiar pliku („340 KB”): z biblioteki mediów albo z dysku dla lokalnego adresu. */
    public function documentSize(): ?string
    {
        if ($this->media_id && $this->media) {
            return BlockRenderer::localFileSize($this->media->getUrl()) ?? self::humanSize((int) $this->media->size);
        }

        return filled($this->document_url) ? BlockRenderer::localFileSize((string) $this->document_url) : null;
    }

    private static function humanSize(int $bytes): ?string
    {
        if ($bytes <= 0) {
            return null;
        }
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        $units = ['KB', 'MB', 'GB'];
        $value = $bytes / 1024;
        $i = 0;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }

        return str_replace('.', ',', (string) round($value, 1)).' '.$units[$i];
    }
}
