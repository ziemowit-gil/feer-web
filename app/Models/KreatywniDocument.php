<?php

namespace App\Models;

use App\Support\KreatywniTexts;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Dokument z mikro modułu „Dokumenty – Kreatywni” (panel: Treści → Strona główna → Dokumenty – Kreatywni).
 * Lista w sekcji #dokumenty na stronie „O nas” szablonu „kreatywni”. Dokument prowadzi do pliku (kolekcja mediów
 * „file”), a bez pliku — do wskazanej strony serwisu (gdy jest opublikowana) albo do podanego adresu. Dokument
 * bez żadnego z nich (np. szkic strony) jest na liście jako sam tytuł z dopiskiem „w przygotowaniu”, bez linku,
 * dopóki redakcja go nie uzupełni. Ukryty w panelu dokument nie pokazuje się wcale.
 */
class KreatywniDocument extends Model implements HasMedia
{
    use InteractsWithMedia;
    use Concerns\BelongsToSite;
    use Concerns\LogsActivity;

    protected $table = 'kreatywni_documents';

    protected $fillable = ['site_id', 'title', 'description', 'page_id', 'url', 'order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
        'page_id' => 'integer',
    ];

    /** Typy plików przyjmowane w panelu (rozszerzenia) i limit w KB. */
    public const FILE_MIMES = ['pdf', 'doc', 'docx', 'odt', 'rtf', 'xls', 'xlsx', 'ods', 'txt'];

    public const FILE_MAX_KB = 20480;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('file')->singleFile();
    }

    /** Czy tabela modułu istnieje (push wdraża kod przed migracją). */
    public static function supported(): bool
    {
        return once(fn () => Schema::hasTable('kreatywni_documents'));
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class)->withoutGlobalScopes();
    }

    public function fileUrl(): ?string
    {
        return $this->getFirstMediaUrl('file') ?: null;
    }

    /** „PDF, 240 KB” — typ i rozmiar pliku do opisu linku (null, gdy dokument nie ma pliku). */
    public function fileMeta(): ?string
    {
        $media = $this->getFirstMedia('file');
        if (! $media) {
            return null;
        }
        $ext = strtoupper(pathinfo((string) $media->file_name, PATHINFO_EXTENSION));

        return trim($ext.', '.str_replace('.', ',', (string) $media->human_readable_size), ', ');
    }

    /** Opublikowana strona, do której prowadzi dokument bez pliku (null, gdy brak albo to szkic). */
    public function livePage(): ?Page
    {
        $page = $this->page_id ? $this->page : null;

        return $page && ! $page->trashed() && $page->isLiveNow() ? $page : null;
    }

    /**
     * Dokąd prowadzi dokument: plik → opublikowana strona → adres. null = dokument nie pokazuje się na stronie.
     *
     * @return array{url: string, kind: string, meta: ?string}|null
     */
    public function target(): ?array
    {
        if ($url = $this->fileUrl()) {
            return ['url' => $url, 'kind' => 'file', 'meta' => $this->fileMeta()];
        }
        if ($page = $this->livePage()) {
            // Strona z jednym plikiem (link w treści albo załącznik) — od razu ten plik, bez strony pośredniej.
            if ($single = self::singleFileOf($page)) {
                return ['url' => $single['url'], 'kind' => 'file', 'meta' => $single['meta']];
            }

            return ['url' => $page->publicUrl(), 'kind' => 'page', 'meta' => null];
        }
        if ($href = KreatywniTexts::href((string) $this->url)) {
            return ['url' => $href, 'kind' => 'link', 'meta' => null];
        }

        return null;
    }

    /** Rozszerzenia plików-dokumentów rozpoznawane w linkach w treści strony. */
    private const FILE_EXTENSIONS = 'pdf|docx?|odt|rtf|xlsx?|ods|pptx?|odp|txt|zip';

    /**
     * Jedyny plik strony dokumentu: linki do plików w treści i załączniki strony; gdy jest dokładnie jeden, zwraca jego
     * adres i opis („PDF, 1,2 MB”; rozmiar tylko dla plików z tego serwisu). Inaczej null — dokument prowadzi do strony.
     *
     * @return array{url: string, meta: ?string}|null
     */
    public static function singleFileOf(Page $page): ?array
    {
        $urls = [];
        preg_match_all('#href\s*=\s*["\']([^"\']+\.(?:'.self::FILE_EXTENSIONS.'))(?:[?\#][^"\']*)?["\']#i', (string) $page->content, $m);
        foreach ($m[1] as $href) {
            $urls[html_entity_decode($href)] = null;
        }
        if (method_exists($page, 'attachments')) {
            try {
                foreach ($page->attachments()->with('media')->get() as $att) {
                    $media = $att->getFirstMedia('file');
                    if ($media) {
                        $urls[$media->getUrl()] = trim(strtoupper(pathinfo((string) $media->file_name, PATHINFO_EXTENSION)).', '.str_replace('.', ',', (string) $media->human_readable_size), ', ');
                    }
                }
            } catch (\Throwable) {
                // Bez tabeli załączników — tylko linki z treści.
            }
        }
        if (count($urls) !== 1) {
            return null;
        }
        $url = (string) array_key_first($urls);

        return ['url' => $url, 'meta' => $urls[$url] ?? self::localFileMeta($url)];
    }

    /** „PDF, 1,2 MB” dla pliku z dysku publicznego tego serwisu (/storage/…), inaczej sam typ. */
    private static function localFileMeta(string $url): ?string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $ext = strtoupper(pathinfo($path, PATHINFO_EXTENSION));
        $host = parse_url($url, PHP_URL_HOST);
        if (str_starts_with($path, '/storage/') && (! $host || $host === request()->getHost() || $host === parse_url((string) config('app.url'), PHP_URL_HOST))) {
            $file = storage_path('app/public/'.rawurldecode(substr($path, strlen('/storage/'))));
            if (is_file($file)) {
                $bytes = (int) filesize($file);
                $size = $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '').' MB' : max(1, (int) round($bytes / 1024)).' KB';

                return $ext.', '.$size;
            }
        }

        return $ext !== '' ? $ext : null;
    }

    /**
     * Dokumenty do sekcji na stronie „O nas” i bloku „Dokumenty” w menu: widoczne dokumenty bieżącej witryny w kolejności
     * z panelu. Dokument z plikiem, opublikowaną stroną albo adresem ma `url`; bez nich — `url` null i rodzaj `pending`
     * („w przygotowaniu”).
     *
     * @return list<array{title: string, description: string, url: ?string, kind: string, meta: ?string}>
     */
    public static function forDisplay(): array
    {
        if (! self::supported()) {
            return [];
        }

        return self::forCurrentSite()->where('is_active', true)->orderBy('order')->orderBy('id')->with('media', 'page')->get()
            ->map(fn (self $d) => ['title' => $d->title, 'description' => (string) $d->description]
                + ($d->target() ?? ['url' => null, 'kind' => 'pending', 'meta' => null]))
            ->values()->all();
    }

    /**
     * Strony dokumentów do przeniesienia: podstrony strony „Fundacja” witryny (tak zakłada je KreatywniSiteSeeder).
     *
     * @return \Illuminate\Support\Collection<int, Page>
     */
    public static function sourcePages(SiteSetting $site): \Illuminate\Support\Collection
    {
        $foundation = Page::withoutGlobalScopes()->where('site_id', $site->getKey())->whereNull('parent_id')
            ->where(fn ($q) => $q->where('title', 'Fundacja')->orWhere('slug', 'fundacja'))->orderBy('id')->first();
        if (! $foundation) {
            return collect();
        }

        return Page::withoutGlobalScopes()->where('site_id', $site->getKey())->where('parent_id', $foundation->getKey())
            ->whereNull('deleted_at')->orderBy('order')->orderBy('id')->get();
    }

    /**
     * Przenosi dokumenty ze stron (podstron „Fundacji”) do pustego modułu witryny: tytuł, powiązanie ze stroną i pierwszy
     * załączony plik. Zwraca liczbę dodanych dokumentów (0, gdy moduł ma już dokumenty).
     */
    public static function importFromPages(SiteSetting $site): int
    {
        if (! self::supported() || self::withoutGlobalScopes()->where('site_id', $site->getKey())->exists()) {
            return 0;
        }

        $count = 0;
        foreach (self::sourcePages($site) as $i => $page) {
            $document = self::withoutGlobalScopes()->create([
                'site_id' => $site->getKey(), 'title' => $page->title, 'page_id' => $page->getKey(),
                'order' => $i + 1, 'is_active' => true,
            ]);
            $attachment = $page->attachments()->get()->first(fn ($a) => $a->getFirstMedia('file') !== null);
            if ($attachment) {
                $attachment->getFirstMedia('file')->copy($document, 'file');
            }
            $count++;
        }

        return $count;
    }
}
