<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Project;
use App\Services\TextQualityScanner;
use Database\Seeders\FeerTextsRevisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeerTextsRevisionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_podmienia_tylko_tekst_w_poprzednim_brzmieniu(): void
    {
        $category = Category::firstOrCreate(['slug' => 'testowa'], ['name' => 'Testowa']);
        $project = new Project(['title' => 'Materiały', 'slug' => 'materialy-edukacyjne', 'category_id' => $category->id, 'content' => '<p>Poprawione w panelu</p>',
            'why' => 'Tekst redakcji', 'pricing' => [['item' => 'Szkolenie stc - godzina zegarowa', 'price' => '85', 'note' => '']]]);
        $project->id = 11;
        $project->save();
        Page::withoutGlobalScopes()->whereKey(5)->delete();
        $page = new Page(['title' => 'O nas', 'slug' => 'o-nas-test', 'type' => 'about', 'about_intro' => 'Własny wstęp',
            'about_timeline' => [['year' => 'lipiec 2026', 'text' => 'Uruchamiamy nową stronę internetową', 'url' => 'https://feer.org.pl']]]);
        $page->id = 5;
        $page->save();

        $this->seed(FeerTextsRevisionSeeder::class);
        $this->seed(FeerTextsRevisionSeeder::class);

        $this->assertSame('<p>Poprawione w panelu</p>', $project->fresh()->content);
        $this->assertSame('Tekst redakcji', $project->fresh()->why);
        $this->assertSame(['item' => 'Szkolenie stacjonarne, godzina zegarowa', 'price' => '85', 'note' => ''], $project->fresh()->pricing[0]);
        $this->assertSame('Własny wstęp', $page->fresh()->about_intro);
        $this->assertSame('Uruchamiamy nową stronę internetową.', $page->fresh()->about_timeline[0]['text']);
        $this->assertSame('https://feer.org.pl', $page->fresh()->about_timeline[0]['url']);
    }

    public function test_nowe_teksty_przechodza_skaner_jakosci(): void
    {
        $scanner = app(TextQualityScanner::class);
        foreach (require database_path('seeders/content/feer-dzialania-o-nas.php') as $record => $texts) {
            foreach ($texts as $text) {
                $found = array_filter($scanner->matches($scanner->plain($text)), fn ($m) => ! str_contains($m['before'].$m['match'].$m['after'], 'ADHD u dzieci'));
                $this->assertSame([], array_values($found), $record);
            }
        }
    }
}
