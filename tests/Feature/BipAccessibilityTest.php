<?php

namespace Tests\Feature;

use App\Models\BipDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Bip\Support\AccessibilityCheck;
use Tests\TestCase;

/** WCAG 2.1 AA w BIP: pasek dostępności, skip-linki, blokada publikacji, deklaracja wg wzoru. */
class BipAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    private const BAD = '<p>Zdjęcie</p><img src="/a.jpg"><table><tr><td>A</td><td>B</td></tr></table>';

    public function test_bip_pages_have_skip_links_font_size_and_yellow_black_contrast(): void
    {
        $this->get('/bip')->assertOk()
            ->assertSee('Przejdź do treści')
            ->assertSee('href="#bm-details"', false)
            ->assertSee('Przejdź do wyszukiwarki')
            ->assertSee('data-a11y-font="up"', false)
            ->assertSee('data-a11y-contrast="contrast-bw"', false)
            ->assertSee('id="main-content"', false)
            ->assertSee('id="bm-details"', false);
    }

    public function test_checker_finds_missing_alt_and_table_headers(): void
    {
        $issues = AccessibilityCheck::contentIssues(self::BAD);
        $this->assertCount(2, $issues);
        $this->assertSame([], AccessibilityCheck::contentIssues('<img src="a.jpg" alt=""><table><tr><th scope="col">A</th></tr><tr><td>1</td></tr></table>'));
        $this->assertCount(1, AccessibilityCheck::contentIssues('<img src="a.jpg" alt="IMG_1234.jpg">'));
    }

    public function test_publication_is_blocked_for_editor_and_allowed_hidden(): void
    {
        $editor = User::factory()->create(['role' => User::ROLE_BIP_EDITOR]);
        $this->actingAs($editor)->post(route('admin.bip-dokumenty.store'), [
            'title' => 'Struktura', 'category' => 'subject_structure', 'content' => self::BAD, 'is_published' => '1', 'a11y_override' => '1',
        ])->assertSessionHasErrors('content');
        $this->assertDatabaseMissing('bip_documents', ['title' => 'Struktura']);

        $this->post(route('admin.bip-dokumenty.store'), [
            'title' => 'Struktura', 'category' => 'subject_structure', 'content' => self::BAD,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bip_documents', ['title' => 'Struktura', 'is_published' => false]);

        $this->get(route('admin.bip-dokumenty.index'))->assertSee('Uwagi WCAG: 2');
    }

    public function test_admin_can_publish_with_conscious_override_logged(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->post(route('admin.bip-dokumenty.store'), [
            'title' => 'Struktura', 'category' => 'subject_structure', 'content' => self::BAD, 'is_published' => '1',
        ])->assertSessionHasErrors('content');

        $this->post(route('admin.bip-dokumenty.store'), [
            'title' => 'Struktura', 'category' => 'subject_structure', 'content' => self::BAD, 'is_published' => '1', 'a11y_override' => '1',
        ])->assertSessionHasNoErrors();

        $doc = BipDocument::where('title', 'Struktura')->firstOrFail();
        $this->assertTrue($doc->is_published);
        $this->assertStringContainsString('publikacja mimo uwag dostępności', (string) $doc->revisions()->first()->reason);
    }

    public function test_accessibility_statement_has_ministry_template_ids(): void
    {
        $response = $this->get('/deklaracja-dostepnosci')->assertOk();
        foreach (['a11y-wstep', 'a11y-podmiot', 'a11y-url', 'a11y-status', 'a11y-kontakt', 'a11y-procedura'] as $id) {
            $response->assertSee('id="'.$id.'"', false);
        }
    }
}
