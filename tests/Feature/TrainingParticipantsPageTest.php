<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingParticipantsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    private function page(array $typeData): Page
    {
        return Page::create([
            'title' => 'Dla uczestników szkoleń',
            'slug' => 'dla-kursantow',
            'type' => 'training_participants',
            'is_published' => true,
            'type_data' => $typeData,
        ]);
    }

    public function test_page_shows_links_news_from_category_documents_and_contact(): void
    {
        $cat = NewsCategory::create(['name' => 'Dla kursantów', 'slug' => 'dla-kursantow', 'order' => 1]);
        News::create(['title' => 'Zmiana sali w czwartek', 'slug' => 'zmiana-sali', 'news_category_id' => $cat->id, 'is_published' => true, 'published_at' => now()->subDay(), 'excerpt' => 'Zajęcia w sali 12.']);
        News::create(['title' => 'Inna aktualność fundacji', 'slug' => 'inna', 'is_published' => true, 'published_at' => now()->subDay()]);

        $this->page([
            'lead' => 'Wszystko, czego potrzebujesz w czasie szkolenia.',
            'links' => [
                ['title' => 'Panel kursanta', 'url' => 'https://edziennik.example.org', 'note' => 'Plan zajęć i obecności', 'icon' => 'laptop'],
                ['title' => '', 'url' => ''],
            ],
            'news_category_id' => $cat->id,
            'news_limit' => 3,
            'docs' => [['group' => 'Regulaminy', 'title' => 'Regulamin szkoleń', 'url' => '/storage/regulamin.pdf']],
            'contact_email' => 'szkolenia@example.org',
        ]);

        $this->get('/dla-kursantow')->assertOk()
            ->assertSee('data-page-type="training_participants"', false)
            ->assertSee('Wszystko, czego potrzebujesz w czasie szkolenia.')
            ->assertSee('Najważniejsze linki')
            ->assertSee('href="https://edziennik.example.org"', false)
            ->assertSee('fa-laptop', false)
            ->assertSee('otwiera się w nowej karcie')
            ->assertSee('Aktualności dla uczestników')
            ->assertSee('Zmiana sali w czwartek')
            ->assertDontSee('Inna aktualność fundacji')
            ->assertSee('?kategoria=dla-kursantow', false)
            ->assertSee('Regulamin szkoleń')
            ->assertSee('Regulaminy')
            ->assertSee('mailto:szkolenia@example.org', false);
    }

    public function test_page_has_no_side_section_menu(): void
    {
        $parent = $this->page([]);
        Page::create(['title' => 'Plany zajęć dla grup', 'slug' => 'plany-zajec', 'type' => 'standard', 'is_published' => true, 'parent_id' => $parent->id]);

        $this->get('/dla-kursantow')->assertOk()
            ->assertDontSee('Plany zajęć dla grup')
            ->assertDontSee('<aside', false);
    }

    public function test_news_section_can_be_hidden_and_empty_lists_render_nothing(): void
    {
        News::create(['title' => 'Jakaś aktualność', 'slug' => 'jakas', 'is_published' => true, 'published_at' => now()->subDay()]);

        $this->page(['news_limit' => 0])
            ->refresh();

        $this->get('/dla-kursantow')->assertOk()
            ->assertDontSee('Najważniejsze linki')
            ->assertDontSee('Aktualności dla uczestników')
            ->assertDontSee('Jakaś aktualność')
            ->assertDontSee('id="tp-docs"', false);
    }

    public function test_type_is_offered_in_admin_with_its_fields(): void
    {
        $this->assertTrue(\App\PageTypes\PageTypeRegistry::has('training_participants'));
        $html = view('admin.pages.partials.type-data.training-participants', [
            'td' => [], 'currentType' => 'training_participants',
            'tdRows' => fn () => [], 'inp' => '', 'lbl' => '', 'box' => '', 'addBtn' => '', 'rmBtn' => '',
            'recRow' => fn () => '<div data-td-row></div>',
        ])->render();

        $this->assertStringContainsString('name="type_data[news_category_id]"', $html);
        $this->assertStringContainsString('name="type_data[news_limit]"', $html);
        $this->assertStringContainsString('Dodaj link', $html);
        $this->assertStringContainsString('Dodaj dokument', $html);
    }
}
