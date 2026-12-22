<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsPostTypesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
    }

    private function news(array $attrs): News
    {
        return News::create($attrs + [
            'title' => 'Wpis', 'slug' => 'wpis-'.uniqid(), 'content' => '<p>Treść wpisu.</p>',
            'is_published' => true, 'published_at' => now()->subDay(),
        ]);
    }

    public function test_komunikat_znika_z_listy_po_dacie_waznosci_i_trafia_do_archiwum(): void
    {
        $active = $this->news(['title' => 'Biuro nieczynne w piątek', 'slug' => 'biuro', 'post_type' => 'announcement',
            'expires_at' => now()->addDays(2), 'type_data' => ['important' => true, 'cta_label' => 'Kontakt', 'cta_url' => '/kontakt']]);
        $expired = $this->news(['title' => 'Nabór zakończony', 'slug' => 'nabor', 'post_type' => 'announcement', 'expires_at' => now()->subHour()]);

        $this->assertTrue(News::published()->whereKey($active->id)->exists());
        $this->assertFalse(News::published()->whereKey($expired->id)->exists(), 'Po dacie ważności komunikat od razu znika z list.');

        $this->get(route('news.show', $active))->assertOk()
            ->assertSee('Ważny komunikat')->assertSee('Ważny do')->assertSee('href="/kontakt"', false);
        $this->get(route('news.show', $expired))->assertOk()
            ->assertSee('Komunikat nieaktualny')->assertSee('Był ważny do');

        $this->artisan('news:archiwizuj-komunikaty')->assertSuccessful();
        $this->assertTrue($expired->fresh()->is_archived);
        $this->assertFalse($active->fresh()->is_archived);
    }

    public function test_test_narzedzia_pokazuje_ocene_audyt_plusy_i_minusy(): void
    {
        $review = $this->news(['title' => 'Testujemy Canvę', 'slug' => 'canva', 'post_type' => 'review', 'type_data' => [
            'tool_name' => 'Canva', 'tool_url' => 'https://www.canva.com', 'score' => 3, 'compliance' => 'partial',
            'tested_with' => 'NVDA + Firefox', 'tested_at' => '2026-10-01', 'verdict' => 'Dobre do prostych grafik.',
            'pros' => ['Obsługa klawiaturą', ''], 'cons' => ['Brak alt w szablonach'], 'audit_summary' => 'Kontrast w porządku.',
        ]]);

        $this->get(route('news.show', $review))->assertOk()
            ->assertSee('Test narzędzia:')
            ->assertSee('href="https://www.canva.com"', false)
            ->assertSee('3 z 5')
            ->assertSee('Częściowo zgodne z WCAG 2.2 AA')
            ->assertSee('NVDA + Firefox')
            ->assertSee('Dobre do prostych grafik.')
            ->assertSee('Obsługa klawiaturą')
            ->assertSee('Brak alt w szablonach')
            ->assertSee('Podsumowanie audytu dostępności')
            ->assertSee('"@type":"Review"', false);
    }

    public function test_panel_zapisuje_typy_i_waliduje_wymagane_pola(): void
    {
        $this->useClassicNewsForm();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $base = ['title' => 'Komunikat', 'published_at' => now()->format('Y-m-d H:i'), 'is_published' => '1', 'content' => '<p>x</p>'];

        $this->actingAs($admin)->get(route('admin.newsy.create'))->assertOk()
            ->assertSee('name="post_type" value="announcement"', false)
            ->assertSee('name="type_data[score]"', false);

        $this->actingAs($admin)->post(route('admin.newsy.store'), $base + ['post_type' => 'announcement'])
            ->assertSessionHasErrors('expires_at');

        $this->actingAs($admin)->post(route('admin.newsy.store'), $base + ['post_type' => 'review', 'title' => 'Test'])
            ->assertSessionHasErrors(['type_data.tool_name', 'type_data.score']);

        $this->actingAs($admin)->post(route('admin.newsy.store'), $base + [
            'post_type' => 'announcement', 'expires_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'type_data' => ['important' => '1', 'cta_label' => 'Zapisz się', 'cta_url' => '/zapisy', 'tool_name' => 'śmieć'],
        ])->assertSessionHasNoErrors();

        $n = News::where('title', 'Komunikat')->latest('id')->firstOrFail();
        $this->assertSame('announcement', $n->post_type);
        $this->assertNotNull($n->expires_at);
        $this->assertTrue($n->type_data['important']);
        $this->assertArrayNotHasKey('tool_name', $n->type_data, 'Pola innego typu nie są zapisywane.');
    }

    public function test_publikacja_pokazuje_okladke_dane_i_pobieranie(): void
    {
        $pub = $this->news(['title' => 'Jak studiować z ADHD i nie zwariować?', 'slug' => 'adhd', 'post_type' => 'publication', 'type_data' => [
            'pub_authors' => 'Alicja Bazan', 'pub_publisher' => 'Fundacja FEER', 'pub_year' => 2026, 'pub_pages' => 76,
            'pub_isbn' => '978-83-985159-0-0', 'pub_format' => 'PDF, 2,7 MB', 'pub_free' => true,
            'pub_file_url' => 'https://marketing.feer.org.pl/asset/6:ksiazka-jak-studiowac-z-adhd',
            'pub_cover' => '/storage/okladka.png', 'pub_cover_alt' => 'Okładka poradnika',
            'pub_etr_url' => '/etr/adhd',
        ]]);

        $this->get(route('news.show', $pub))->assertOk()
            ->assertSee('O publikacji')
            ->assertSee('src="/storage/okladka.png"', false)
            ->assertSee('alt="Okładka poradnika"', false)
            ->assertSee('Alicja Bazan')
            ->assertSee('978-83-985159-0-0')
            ->assertSee('Publikacja bezpłatna')
            ->assertSee('href="https://marketing.feer.org.pl/asset/6:ksiazka-jak-studiowac-z-adhd"', false)
            ->assertSee('Pobierz publikację')
            ->assertSee('href="/etr/adhd"', false)
            ->assertSee('Wersja łatwa do czytania')
            ->assertSee('"@type":"Book"', false)
            ->assertSee('"isbn":"978-83-985159-0-0"', false);
    }

    public function test_panel_zapisuje_publikacje_i_wymaga_autorstwa_i_pliku(): void
    {
        $this->useClassicNewsForm();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $base = ['title' => 'Poradnik', 'published_at' => now()->format('Y-m-d H:i'), 'is_published' => '1', 'content' => '<p>x</p>', 'post_type' => 'publication'];

        $this->actingAs($admin)->get(route('admin.newsy.create'))->assertOk()
            ->assertSee('name="post_type" value="publication"', false)
            ->assertSee('name="type_data[pub_file_url]"', false);

        $this->actingAs($admin)->post(route('admin.newsy.store'), $base)
            ->assertSessionHasErrors(['type_data.pub_authors', 'type_data.pub_file_url']);

        $this->actingAs($admin)->post(route('admin.newsy.store'), $base + ['type_data' => [
            'pub_authors' => 'Alicja Bazan', 'pub_file_url' => 'javascript:alert(1)', 'pub_lubimyczytac_url' => 'https://example.com/ksiazka/1',
        ]])->assertSessionHasErrors(['type_data.pub_file_url', 'type_data.pub_lubimyczytac_url']);

        $this->actingAs($admin)->post(route('admin.newsy.store'), $base + ['type_data' => [
            'pub_authors' => ' Alicja Bazan ', 'pub_file_url' => '/storage/poradnik.pdf', 'pub_year' => '2026',
            'pub_lubimyczytac_url' => 'https://lubimyczytac.pl/ksiazka/1/poradnik',
            'pub_isbn' => '978-83-985159-0-0', 'pub_free' => '1', 'tool_name' => 'śmieć',
        ]])->assertSessionHasNoErrors();

        $n = News::where('title', 'Poradnik')->latest('id')->firstOrFail();
        $this->assertSame('publication', $n->post_type);
        $this->assertSame('Alicja Bazan', $n->type_data['pub_authors']);
        $this->assertSame(2026, $n->type_data['pub_year']);
        $this->assertTrue($n->type_data['pub_free']);
        $this->assertSame('https://lubimyczytac.pl/ksiazka/1/poradnik', $n->type_data['pub_lubimyczytac_url']);
        $this->assertArrayNotHasKey('tool_name', $n->type_data);
    }

    public function test_edytor_blokowy_zapisuje_pola_publikacji(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $news = $this->news(['title' => 'Poradnik', 'slug' => 'poradnik', 'type_data' => ['pub_material_id' => 5]]);
        $news->update(['type_data' => ['pub_material_id' => 5]]);

        $url = route('admin.edytor-blokowy.update', ['news', $news->id]);
        $this->actingAs($admin)->putJson($url, ['title' => 'Poradnik', 'blocks' => [], 'settings' => ['is_published' => true, 'post_type' => 'publication']])
            ->assertStatus(422);

        $this->actingAs($admin)->putJson($url, ['title' => 'Poradnik', 'blocks' => [['type' => 'paragraph', 'attrs' => ['text' => 'x']]], 'settings' => [
            'is_published' => true, 'post_type' => 'publication', 'pub_authors' => 'Alicja Bazan',
            'pub_file_url' => '/storage/poradnik.pdf', 'pub_year' => 2026, 'pub_isbn' => '978-83-985159-0-0', 'pub_free' => true,
            'pub_lubimyczytac_url' => 'https://lubimyczytac.pl/ksiazka/1/poradnik',
        ]])->assertOk();

        $td = $news->refresh()->type_data;
        $this->assertSame('publication', $news->post_type);
        $this->assertSame('https://lubimyczytac.pl/ksiazka/1/poradnik', $td['pub_lubimyczytac_url']);
        $this->assertSame(['Alicja Bazan', '/storage/poradnik.pdf', 2026, true, 5], [$td['pub_authors'], $td['pub_file_url'], $td['pub_year'], $td['pub_free'], $td['pub_material_id']]);
    }

    public function test_edytor_blokowy_wgrywa_zmienia_nazwe_i_usuwa_pliki(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $news = $this->news(['title' => 'Poradnik', 'slug' => 'poradnik']);
        $other = $this->news(['title' => 'Inny', 'slug' => 'inny']);
        $this->actingAs($admin);

        $file = $this->postJson(route('admin.newsy.pliki.store', $news), [
            'label' => 'plan', 'file' => \Illuminate\Http\UploadedFile::fake()->create('plan.pdf', 20, 'application/pdf'),
        ])->assertCreated()->assertJsonPath('file.label', 'plan')->json('file');
        $this->assertStringContainsString('PDF', $file['meta']);

        $this->postJson(route('admin.newsy.pliki.store', $news), [
            'label' => 'duży', 'file' => \Illuminate\Http\UploadedFile::fake()->create('duzy.pdf', 10241, 'application/pdf'),
        ])->assertStatus(422);

        $this->get(route('admin.edytor-blokowy.edit', ['news', $news->id]))->assertOk()->assertSee('newsFiles', false)->assertSee('plan.pdf', false);

        $this->patchJson(route('admin.newsy.pliki.update', [$other, $file['id']]), ['label' => 'x'])->assertNotFound();
        $this->patchJson(route('admin.newsy.pliki.update', [$news, $file['id']]), ['label' => 'Karta pracy: plan'])->assertOk()->assertJsonPath('file.label', 'Karta pracy: plan');
        $this->deleteJson(route('admin.pliki.destroy', $file['id']))->assertOk();
        $this->assertSame(0, $news->attachments()->count());
    }

    public function test_publikacje_mozna_przeniesc_do_materialow_edukacyjnych(): void
    {
        $this->useClassicNewsForm();
        $dir = public_path('test-publikacje');
        @mkdir($dir);
        file_put_contents($dir.'/poradnik.pdf', "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF");

        try {
            $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
            $news = $this->news(['title' => 'Jak studiować z ADHD', 'slug' => 'adhd', 'excerpt' => 'Poradnik dla studentów.', 'post_type' => 'publication',
                'type_data' => ['pub_authors' => 'Alicja Bazan', 'pub_file_url' => '/test-publikacje/poradnik.pdf']]);

            $this->actingAs($admin)->get(route('admin.newsy.edit', $news))->assertOk()
                ->assertSee('Przenieś do materiałów edukacyjnych');

            $response = $this->actingAs($admin)->post(route('admin.newsy.do-materialow', $news));
            $material = \App\Models\EducationalMaterial::latest('id')->firstOrFail();
            $response->assertRedirect(route('admin.materialy-edukacyjne.edit', $material));

            $this->assertSame(['Jak studiować z ADHD', 'Poradnik dla studentów.', 'pdf', false], [$material->title, $material->description, $material->type, $material->is_published]);
            $this->assertNotNull($material->getFirstMedia('file'), 'Plik PDF trafia do materiału.');
            $this->assertSame($material->id, $news->refresh()->type_data['pub_material_id']);

            // Drugi raz nie tworzy kopii, tylko otwiera istniejący materiał.
            $this->actingAs($admin)->post(route('admin.newsy.do-materialow', $news))->assertRedirect(route('admin.materialy-edukacyjne.edit', $material));
            $this->assertSame(1, \App\Models\EducationalMaterial::count());
            $this->actingAs($admin)->get(route('admin.newsy.edit', $news))->assertOk()->assertSee('Otwórz w materiałach edukacyjnych');
        } finally {
            @unlink($dir.'/poradnik.pdf');
            @rmdir($dir);
        }
    }

    public function test_seeder_ustawia_wpis_o_adhd_jako_publikacje(): void
    {
        $news = $this->news(['title' => 'Jak studiować z ADHD i nie zwariować? Bezpłatny poradnik Alicji Bazan', 'slug' => 'adhd-poradnik']);

        $this->seed(\Database\Seeders\NewsAdhdPublicationSeeder::class);

        $news->refresh();
        $this->assertSame('publication', $news->post_type);
        $this->assertSame('none', $news->article_layout);
        $this->assertSame('https://marketing.feer.org.pl/asset/6:ksiazka-jak-studiowac-z-adhd', $news->type_data['pub_file_url']);
        $this->get(route('news.show', $news))->assertOk()->assertSee('Pobierz poradnik')->assertSee('978-83-985159-0-0');
    }
}
