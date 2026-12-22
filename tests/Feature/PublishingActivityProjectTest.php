<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\PublishingActivitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rodzaj działania „Działalność wydawnicza”: układ działania plus lista publikacji. */
class PublishingActivityProjectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
    }

    private function news(array $attrs): News
    {
        return News::create($attrs + ['content' => '<p>x</p>', 'is_published' => true, 'published_at' => now()->subDay()]);
    }

    private function seeded(): Project
    {
        $this->news(['title' => 'Jak studiować z ADHD i nie zwariować? Bezpłatny poradnik Alicji Bazan', 'slug' => 'adhd-poradnik']);
        $this->seed(PublishingActivitySeeder::class);

        return Project::where('slug', 'dzialalnosc-wydawnicza')->firstOrFail();
    }

    public function test_strona_ma_uklad_dzialania_i_liste_publikacji(): void
    {
        $project = $this->seeded();
        $this->news(['title' => 'Spotkanie autorskie', 'slug' => 'spotkanie', 'project_id' => $project->id]);

        $html = $this->get(route('projects.show', $project))->assertOk()
            ->assertSeeInOrder(['Opis działania', 'Nasze publikacje', 'Autorstwo', 'Alicja Bazan', 'Wydawca', 'Liczba stron', '978-83-985159-0-0', 'Publikacja bezpłatna', 'Pobierz poradnik', 'Aktualności działania', 'Spotkanie autorskie'])
            ->assertSee('Masz pytania? Chętnie odpowiemy')
            ->assertDontSee('>Udział</dt>', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'href="'.route('news.show', 'adhd-poradnik').'"'), 'Publikacja nie powtarza się w aktualnościach.');
        $this->get(route('projects.index'))->assertOk()->assertSee('Działalność wydawnicza')->assertSee('Publikacje</span>', false);
    }

    public function test_wpis_zachowuje_adres_i_karte_o_publikacji(): void
    {
        $this->seeded();

        $this->get('/aktualnosci/adhd-poradnik')->assertOk()
            ->assertSee('id="publication-heading"', false)
            ->assertSeeInOrder(['O publikacji', 'Autorstwo', 'Pobierz poradnik'])
            ->assertSee('"@type":"Book"', false);
    }

    public function test_karta_pokazuje_powiazane_materialy_i_lubimyczytac(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $project = $this->seeded();
        $news = News::where('slug', 'adhd-poradnik')->firstOrFail();

        $this->get(route('projects.show', $project))->assertOk()
            ->assertDontSee('Karty pracy i powiązane materiały')->assertDontSee('Zobacz w Lubimyczytać');

        $news->update(['type_data' => $news->type_data + ['pub_lubimyczytac_url' => 'https://lubimyczytac.pl/ksiazka/1/poradnik']]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->post(route('admin.newsy.pliki.store', $news), [
            'label' => 'Karta pracy: plan tygodnia',
            'file' => \Illuminate\Http\UploadedFile::fake()->create('plan.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $this->assertContains(\App\Models\Attachment::class, config('performance.invalidate_on'));

        foreach ([route('projects.show', $project), route('news.show', 'adhd-poradnik')] as $url) {
            $html = $this->get($url)->assertOk()
                ->assertSee('href="https://lubimyczytac.pl/ksiazka/1/poradnik"', false)
                ->assertSeeInOrder(['Zobacz w Lubimyczytać', 'Karty pracy i powiązane materiały', 'Karta pracy: plan tygodnia'])
                ->getContent();
            $this->assertSame(1, substr_count($html, 'Karta pracy: plan tygodnia'), $url);
        }
    }

    public function test_seeder_ponownie_nie_nadpisuje_zmian_z_panelu(): void
    {
        $project = $this->seeded();
        $project->update(['excerpt' => 'Tekst z panelu']);
        $this->seed(PublishingActivitySeeder::class);

        $this->assertSame(1, Project::where('slug', 'dzialalnosc-wydawnicza')->count());
        $this->assertSame('Tekst z panelu', $project->fresh()->excerpt);
    }

    public function test_panel_zapisuje_rodzaj_bez_odplatnosci(): void
    {
        $project = $this->seeded();
        $project->update(['kind' => 'project']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('admin.projekty.edit', $project))->assertOk()->assertSee('value="publishing"', false);
        $this->actingAs($admin)->put(route('admin.projekty.update', $project), [
            'title' => $project->title, 'slug' => $project->slug, 'category_id' => $project->category_id,
            'kind' => 'publishing', 'is_paid' => '1', 'is_published' => '1', 'layout_template' => 'classic',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($project->fresh()->isPublishing());
        $this->assertFalse((bool) $project->fresh()->is_paid);
        $this->actingAs($admin)->get(route('admin.projekty.index', ['wybrana' => $project->id]))->assertOk()->assertSee('Działalność wydawnicza');
    }
}
