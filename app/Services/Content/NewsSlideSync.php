<?php

namespace App\Services\Content;

use App\Models\HeroSlide;
use App\Models\News;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Slajdy slidera zrobione z aktualności („Przenieś na slider”) idą za aktualnością:
 * po zapisie aktualności dostają jej tytuł, lead, adres (także po zmianie sluga), opis i zdjęcie,
 * a po przeniesieniu aktualności do kosza znikają. Slajd rozpoznajemy po adresie przycisku
 * …/aktualnosci/{slug} w tej samej witrynie — bez kolumny news_id, więc bez migracji.
 */
class NewsSlideSync
{
    /** Lead: akapity oznaczone jako lead, potem zajawka, a bez niej początek treści (bez powtórzonego tytułu), do ok. 220 znaków na granicy słowa. */
    public static function lead(News $news): ?string
    {
        $plain = fn (?string $html) => self::withoutPartnerNote(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('/<\/(p|div|h[1-6]|li)\s*>|<br\s*\/?>/i', ' ', self::withoutPartnerNote((string) $html))), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
        // 1) Akapity oznaczone jako lead („Zakończ leada” w edytorze blokowym) — pokazujemy w całości (do 500 znaków).
        $marked = self::markedLead($news);
        if ($marked !== '') {
            return self::cut($plain($marked), 500);
        }

        // 2) Zajawka, 3) początek treści — do ok. 220 znaków.
        $text = $plain($news->excerpt);
        if ($text === '') {
            $text = $plain($news->content);
            if ($news->title !== '' && Str::startsWith($text, $news->title)) {
                $text = ltrim(Str::after($text, $news->title), ' .:–-');
            }
        }
        return self::cut($text, 220);
    }

    /** HTML akapitów leada: z bloków (attrs.lead), a bez bloków — akapity <p class="is-lead"> w treści. */
    public static function markedLead(News $news): string
    {
        $blocks = is_array($news->blocks) ? $news->blocks : [];
        if ($blocks) {
            return implode(' ', array_map(
                fn ($b) => '<p>'.($b['attrs']['text'] ?? '').'</p>',
                array_filter($blocks, fn ($b) => ($b['type'] ?? '') === 'paragraph' && ! empty($b['attrs']['lead']))
            ));
        }
        preg_match_all('#<p[^>]*class="[^"]*\bis-lead\b[^"]*"[^>]*>.*?</p>#isu', (string) $news->content, $m);

        return implode(' ', $m[0]);
    }

    private static function cut(string $text, int $max): ?string
    {
        if ($text === '') {
            return null;
        }
        if (mb_strlen($text) > $max) {
            $cut = mb_substr($text, 0, $max);
            $space = mb_strrpos($cut, ' ');
            $text = rtrim($space ? mb_substr($cut, 0, $space) : $cut, ' ,;:–-').'…';
        }

        return $text;
    }

    /**
     * Bez ramki „Materiał partnera – innej organizacji … Nie jesteśmy organizatorem tego wydarzenia.”
     * (blok partnerevent / wstawka „Ramka partnera”) — w leadzie slajdu nigdy jej nie pokazujemy.
     */
    public static function withoutPartnerNote(string $text): string
    {
        $text = preg_replace('#<div[^>]*\bpartner-event-box\b[^>]*>.*?</div>#isu', ' ', $text);
        $text = preg_replace('/Materiał partnera\s*[–—-]\s*innej organizacji.*?Nie jesteśmy organizatorem tego wydarzenia\.?/isu', ' ', $text);
        $text = preg_replace('/Materiał partnera\s*[–—-]\s*innej organizacji\.?/iu', ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** Wszystkie slajdy witryny (dowolny slider), których przycisk prowadzi do aktualności o danym slugu. */
    public static function slidesForSlug(?int $siteId, ?string $slug): Collection
    {
        if ($slug === null || $slug === '' || ! Schema::hasTable('hero_slides')) {
            return collect();
        }

        return HeroSlide::query()
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
            ->where('button_url', 'like', '%/aktualnosci/'.$slug.'%')
            ->get()
            ->filter(function (HeroSlide $slide) use ($slug) {
                $path = parse_url((string) $slide->button_url, PHP_URL_PATH) ?: '';

                return (bool) preg_match('#/aktualnosci/'.preg_quote($slug, '#').'/?$#', rawurldecode($path));
            })
            ->values();
    }

    /** Po zapisie aktualności: tytuł, lead, adres, opis zdjęcia i zdjęcie slajdów. */
    public static function sync(News $news): void
    {
        $oldSlug = $news->getOriginal('slug');
        $slides = self::slidesForSlug($news->site_id, $news->slug);
        if ($oldSlug && $oldSlug !== $news->slug) {
            $slides = $slides->merge(self::slidesForSlug($news->site_id, $oldSlug))->unique('id');
        }
        if ($slides->isEmpty()) {
            return;
        }

        $lead = self::lead($news);
        foreach ($slides as $slide) {
            $slide->title = Str::limit($news->title, 255, '');
            $slide->text = $lead;
            $slide->button_url = $news->publicUrl();
            if (HeroSlide::supportsImageAlt()) {
                $slide->image_alt = $news->image_alt;
            }
            if ($slide->isDirty()) {
                $slide->save();
            }
            self::syncImage($news, $slide);
        }
    }

    /** Zdjęcie slajdu = zdjęcie aktualności; kopiujemy tylko, gdy aktualność ma inne zdjęcie niż ostatnio skopiowane. */
    public static function syncImage(News $news, HeroSlide $slide): void
    {
        $media = $news->getFirstMedia('image');
        if (! $media) {
            return;
        }
        $current = $slide->getFirstMedia('image');
        if ($current && (int) $current->getCustomProperty('news_media_id') === (int) $media->id) {
            return;
        }
        $copy = $media->copy($slide, 'image');
        $copy->setCustomProperty('news_media_id', $media->id)->save();
    }

    /** Po wgraniu nowego zdjęcia aktualności (zapis zdjęcia idzie po zapisie aktualności). */
    public static function syncImagesOnly(News $news): void
    {
        foreach (self::slidesForSlug($news->site_id, $news->slug) as $slide) {
            self::syncImage($news, $slide);
        }
    }

    /** Aktualność w koszu — slajd prowadziłby do strony, której nie ma. */
    public static function removeFor(News $news): void
    {
        self::slidesForSlug($news->site_id, $news->slug)->each(fn (HeroSlide $slide) => $slide->delete());
    }
}
