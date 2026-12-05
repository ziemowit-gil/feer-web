<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class EducationalMaterial extends Model implements HasMedia
{
    use InteractsWithMedia;
    use \App\Models\Concerns\LogsActivity;

    public const TYPES = [
        'video' => 'Nagranie wideo',
        'pdf' => 'Plik PDF',
        'scenariusz' => 'Scenariusz',
    ];

    public const CATEGORIES = [
        'wcag' => 'WCAG i standardy dostępności',
        'dokumenty' => 'Dokumenty i treści',
        'projektowanie' => 'Projektowanie i UX',
        'programowanie' => 'Programowanie i kod',
        'edukacja' => 'Scenariusze i materiały szkolne',
        'prawo' => 'Prawo i regulacje',
    ];

    public const TARGET_GROUPS = [
        'nauczyciele' => 'Nauczyciele',
        'webmasterzy' => 'Webmasterzy i redaktorzy CMS',
        'graficy' => 'Graficy i projektanci UI',
        'programisci' => 'Programiści',
        'pracownicy_biurowi' => 'Pracownicy biurowi',
        'ogolny' => 'Dla wszystkich',
    ];

    protected $fillable = [
        'title', 'description', 'target_group', 'category', 'type', 'video_url', 'order', 'is_published', 'is_archival', 'is_premium',
        'price_grosze', 'currency',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_archival' => 'boolean',
        'is_premium' => 'boolean',
        'price_grosze' => 'integer',
    ];

    /**
     * Czy materiał jest sprzedawany w sklepie (ma ustaloną cenę i jest widoczny publicznie).
     */
    public function isPurchasable(): bool
    {
        return $this->price_grosze !== null && $this->is_published && ! $this->is_archival;
    }

    protected function priceFormatted(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->price_grosze === null
                ? null
                : number_format($this->price_grosze / 100, 2, ',', ' ').' '.$this->currency,
        );
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('file')->singleFile();
        $this->addMediaCollection('thumbnail')->singleFile();
    }

    /** Zapisana miniaturka pierwszej strony PDF albo null (wtedy karta rysuje ją w przeglądarce). */
    public function thumbnailUrl(): ?string
    {
        return $this->hasFile() ? ($this->getFirstMediaUrl('thumbnail') ?: null) : null;
    }

    /**
     * Tworzy od nowa miniaturkę z bieżącego pliku PDF: na serwerze (pdftoppm/Imagick),
     * a gdy się nie da — z obrazu przysłanego przez przeglądarkę. Zwraca true, gdy miniaturka jest zapisana.
     */
    public function refreshPdfThumbnail(?string $browserDataUrl = null): bool
    {
        $media = $this->hasFile() ? $this->getFirstMedia('file') : null;
        if (! $media) {
            $this->clearMediaCollection('thumbnail');

            return false;
        }

        $path = \App\Support\PdfThumbnail::generate($media->getPath())
            ?? \App\Support\PdfThumbnail::fromDataUrl($browserDataUrl);

        if (! $path) {
            return false;
        }

        $this->addMedia($path)
            ->usingFileName(\Illuminate\Support\Str::slug(pathinfo($media->file_name, PATHINFO_FILENAME) ?: 'material').'-miniatura.'.pathinfo($path, PATHINFO_EXTENSION))
            ->toMediaCollection('thumbnail');

        return true;
    }

    protected function fileUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('file') ?: null,
        );
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    /**
     * Whether this material is backed by an uploaded file (PDF or scenario)
     * rather than a video link.
     */
    public function hasFile(): bool
    {
        return in_array($this->type, ['pdf', 'scenariusz'], true);
    }

    /**
     * Font Awesome icon class representing this material's type.
     */
    public function typeIcon(): string
    {
        return match ($this->type) {
            'video' => 'fa-video',
            'scenariusz' => 'fa-chalkboard-user',
            default => 'fa-file-pdf',
        };
    }

    /**
     * The YouTube video id embedded in the video URL, if it is a YouTube link.
     */
    public function youtubeId(): ?string
    {
        if (! $this->video_url) {
            return null;
        }

        preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})~', $this->video_url, $matches);

        return $matches[1] ?? null;
    }

    /**
     * A poster image for the video card — YouTube's thumbnail when available,
     * otherwise null so the card falls back to a play-button placeholder.
     */
    public function videoThumbnailUrl(): ?string
    {
        $id = $this->youtubeId();

        return $id ? "https://img.youtube.com/vi/{$id}/hqdefault.jpg" : null;
    }
}
