<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\News;
use App\Models\Project;
use Illuminate\Database\Seeder;

/**
 * Działanie „Działalność wydawnicza” (rodzaj `publishing`) z podpiętym poradnikiem Alicji Bazan o studiowaniu z ADHD.
 * Istniejącego działania o tym adresie nie nadpisuje (ustawia tylko rodzaj), więc zmiany z panelu zostają.
 * Cofnięcie: w panelu zdjąć działanie z publikacji i wyczyścić pole „Działanie” we wpisie.
 *
 *   php artisan db:seed --class=PublishingActivitySeeder --force
 */
class PublishingActivitySeeder extends Seeder
{
    public function run(): void
    {
        $news = News::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('title', 'like', 'Jak studiować z ADHD i nie zwariować%')
            ->orderByDesc('id')
            ->first();

        if (! $news) {
            $this->command?->warn('Pominięto: brak wpisu „Jak studiować z ADHD i nie zwariować?”.');

            return;
        }

        if (! $news->isPublication()) {
            $this->call(NewsAdhdPublicationSeeder::class);
            $news = News::withoutGlobalScopes()->findOrFail($news->id);
        }

        $category = Category::firstOrCreate(
            ['slug' => 'edukacja-i-materialy'],
            ['name' => 'Edukacja i materiały', 'order' => (int) Category::max('order') + 1],
        );

        $project = Project::withoutGlobalScopes()->firstOrCreate(
            ['slug' => 'dzialalnosc-wydawnicza', 'site_id' => $news->site_id],
            [
                'title' => 'Działalność wydawnicza',
                'category_id' => $category->id,
                'kind' => 'publishing',
                'excerpt' => 'Wydajemy poradniki i udostępniamy je w internecie. Pobierzesz je z tej strony.',
                'content' => '<p>Fundacja FEER jest wydawcą publikacji, które znajdziesz poniżej. Przy każdej podajemy autorstwo, rok wydania i format pliku. Tytuł prowadzi do strony z opisem publikacji i informacją o osobie, która ją napisała.</p>',
                'is_paid' => false,
                'is_published' => true,
                'order' => (int) Project::withoutGlobalScopes()->where('category_id', $category->id)->max('order') + 1,
            ],
        );

        if (! $project->isPublishing()) {
            $project->update(['kind' => 'publishing']);
        }

        $news->update(['project_id' => $project->id]);

        $this->command?->info("Wpis #{$news->id} podpięty do działania #{$project->id} „{$project->title}”.");
    }
}
