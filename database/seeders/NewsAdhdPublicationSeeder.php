<?php

namespace Database\Seeders;

use App\Models\News;
use Illuminate\Database\Seeder;

/**
 * Wpis „Jak studiować z ADHD i nie zwariować?” jako typ „Publikacja”: karta z okładką (zdjęcie wpisu),
 * danymi książeczki i przyciskiem pobierania PDF z Mautica. Zdjęcie nad tytułem jest ukrywane (układ „none”),
 * bo okładka stoi w karcie; na liście aktualności zdjęcie zostaje. Uruchomienie ponowne niczego nie dubluje.
 * Cofnięcie: w panelu typ wpisu „Zwykły wpis” i układ zdjęcia „Banner”.
 *
 *   php artisan db:seed --class=NewsAdhdPublicationSeeder --force
 */
class NewsAdhdPublicationSeeder extends Seeder
{
    public function run(): void
    {
        $news = News::withoutGlobalScopes()
            ->where('title', 'like', 'Jak studiować z ADHD i nie zwariować%')
            ->orderByDesc('id')
            ->first();

        if (! $news) {
            $this->command?->warn('Pominięto: brak wpisu „Jak studiować z ADHD i nie zwariować?”.');

            return;
        }

        $td = (array) ($news->type_data ?? []);
        $cover = $news->getFirstMedia('image')?->getUrl() ?: null;

        $news->post_type = 'publication';
        $news->type_data = array_filter([
            'pub_authors' => 'Alicja Bazan',
            'pub_publisher' => 'Fundacja Edukacji Empatii Rozwoju „FEER”',
            'pub_year' => 2026,
            'pub_pages' => 77,
            'pub_isbn' => '978-83-985159-0-0',
            'pub_format' => 'PDF, 6,8 MB',
            'pub_file_url' => 'https://marketing.feer.org.pl/asset/6:ksiazka-jak-studiowac-z-adhd',
            'pub_file_label' => 'Pobierz poradnik',
            'pub_cover' => $cover ? parse_url($cover, PHP_URL_PATH) : null,
            'pub_cover_alt' => $news->image_alt ?: 'Okładka poradnika „Jak studiować z ADHD i nie zwariować?”: rysunek głowy, z której wylatują kolorowe myśli, karteczki i słuchawki',
            'pub_free' => true,
            'pub_material_id' => $td['pub_material_id'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
        $news->article_layout = 'none';
        $news->save();

        $this->command?->info("Wpis #{$news->id} „{$news->title}” ustawiony jako publikacja.".($cover ? '' : ' Brak zdjęcia wpisu, więc karta jest bez okładki.'));
    }
}
