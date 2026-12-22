<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FormDefinition;
use App\Models\Page;
use App\Models\Project;
use App\Services\TextQualityScanner;
use Database\Seeders\SektorCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SektorCmsSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_przenosi_dzialanie_wecms_w_miejscu_i_zostawia_szkic(): void
    {
        $category = Category::firstOrCreate(['slug' => 'wsparcie-dla-organizacji'], ['name' => 'Wsparcie dla organizacji']);
        $old = Project::create(['slug' => 'wecms', 'title' => 'weCMS', 'content' => '<p>weCMS</p>', 'category_id' => $category->id, 'is_published' => false]);
        $requirements = Page::create(['slug' => 'wecms-wymagania', 'title' => 'Wymagania', 'type' => 'standard', 'content' => '<p>weCMS</p>', 'project_id' => $old->id, 'is_published' => true]);
        $form = FormDefinition::create(['slug' => 'zamowienie-wecms', 'title' => 'Zamówienie weCMS', 'fields' => [], 'is_active' => true, 'settings' => ['notification_email' => 'inny@example.org']]);

        $this->seed(SektorCmsSeeder::class);
        $this->seed(SektorCmsSeeder::class);

        $project = Project::where('slug', 'sektorcms')->sole();
        $this->assertSame($old->id, $project->id);
        $this->assertSame(['hero-sektorcms.png'], $project->getMedia('image')->pluck('file_name')->all());
        $this->assertFalse((bool) $project->is_published, 'publikuje człowiek w panelu');
        $this->assertSame('sektorcms-wdrozenie', $requirements->fresh()->slug);
        $this->assertSame('zamowienie-sektorcms', $form->fresh()->slug);
        $this->assertSame('inny@example.org', $form->fresh()->settings['notification_email']);
        $this->assertSame(14, Page::where('slug', 'like', 'sektorcms-%')->count());
        $this->assertSame(0, Page::where('slug', 'like', 'wecms%')->count());
        $this->assertSame(array_values(SektorCmsSeeder::TABS), $project->pageTree(true)->pluck('title')->all());

        $this->get('/dzialania/wecms')->assertRedirectContains('/dzialania/sektorcms');
        $this->get('/wecms-wymagania')->assertRedirectContains('/sektorcms-wdrozenie');
    }

    public function test_nowe_teksty_bez_starej_nazwy_wzorcow_ai_i_martwych_odnosnikow(): void
    {
        $this->seed(SektorCmsSeeder::class);
        $project = Project::where('slug', 'sektorcms')->sole();
        $project->update(['is_published' => true]);

        $html = $this->get(route('projects.show', $project))->assertOk()->getContent();
        foreach (['odpowiedź na WordPressa', 'od maja 2026', 'powstał dla organizacji pozarządowych', 'Na co odpowiada', 'pilotażowy projekt', 'To pilotaż produktu.', '<h2>Pilotaż produktu</h2>', 'typowa usługa SaaS', 'Na waszym serwerze', 'data-scmp-need', 'subskrypcji', SektorCmsSeeder::DEMO_URL] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsStringIgnoringCase('wecms-', $html);
        $this->assertStringNotContainsString('>Udział</dt>', $html);
        $this->assertStringNotContainsString('>Bezpłatny<', $html);

        $about = Page::where('slug', 'sektorcms-o-cms')->sole();
        $this->assertSame(2, $about->images()->count());
        $this->assertSame(1, substr_count($about->content, '<h2>Jak to wygląda</h2>'));

        $scanner = app(TextQualityScanner::class);
        $slugs = Page::where('slug', 'like', 'sektorcms-%')->pluck('slug');
        $texts = Page::where('slug', 'like', 'sektorcms-%')->pluck('content', 'slug')->put('dzialanie', Project::where('slug', 'sektorcms')->sole()->content);

        foreach ($texts as $slug => $content) {
            $this->assertStringNotContainsStringIgnoringCase('wecms', $content, $slug);
            $this->assertStringNotContainsString('SZO', $content, $slug.': rozwiązania tylko dla FEER nie są w ofercie');
            $this->assertSame([], $scanner->matches(preg_replace('~\[formularz:[^\]]+\]~', '', $scanner->plain($content))), $slug);
            preg_match_all('~href="/(sektorcms-[^"]+)"~', $content, $links);
            $this->assertSame([], array_diff($links[1], $slugs->all()), $slug);
        }
    }
}
