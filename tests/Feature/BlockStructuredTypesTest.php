<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\BlockRenderer;
use App\Support\Blocks\BlockTypeRegistry;
use App\Support\BlockSummary;
use App\Support\EditorPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bloki strukturalne z rejestru (App\Support\Blocks): „Cytat z autorem” i „Tabela porównawcza” — schemat pól,
 * sanityzacja, walidacja przy zapisie z edytora, podgląd z serwera i opis w karcie strony.
 */
class BlockStructuredTypesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    private function comparison(array $attrs = []): array
    {
        return ['type' => 'comparison', 'attrs' => $attrs + [
            'title' => 'Pakiety szkoleń',
            'level' => '3',
            'caption' => 'Porównanie pakietów szkoleń',
            'columns' => [['name' => 'Podstawowy', 'highlight' => false], ['name' => 'Pełny', 'highlight' => true]],
            'rows' => [
                ['feature' => 'Materiały PDF', 'cells' => ['tak', 'Tak']],
                ['feature' => 'Konsultacje', 'cells' => ['nie', '2 godziny', 'nadmiarowa komórka']],
                ['feature' => '', 'cells' => ['', '']],
            ],
        ]];
    }

    public function test_cytat_z_autorem_renderuje_akapity_autora_i_zdjecie(): void
    {
        $html = BlockRenderer::render([['type' => 'testimonial', 'attrs' => [
            'quote' => "Pierwszy akapit <b>z HTML</b>.\nDruga linia.\n\n\n\nDrugi akapit <script>alert(1)</script>",
            'author' => '<em>Anna</em> Kowalska',
            'role' => 'uczestniczka',
            'organization' => 'Fundacja X',
            'photo' => '/storage/anna.jpg',
            'source' => 'javascript:alert(1)',
        ]]]);

        $this->assertStringContainsString('<figure class="content-testimonial">', $html);
        $this->assertStringContainsString('<p>Pierwszy akapit z HTML.<br>'."\n".'Druga linia.</p>', $html);
        $this->assertStringContainsString('<p>Drugi akapit alert(1)</p>', $html);
        $this->assertStringContainsString('<span class="content-testimonial-name">Anna Kowalska</span>', $html);
        $this->assertStringContainsString('<span class="content-testimonial-role">uczestniczka, Fundacja X</span>', $html);
        $this->assertStringContainsString('src="/storage/anna.jpg" alt=""', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('content-testimonial-source', $html);
    }

    public function test_cytat_bez_autora_nie_trafia_na_strone(): void
    {
        $this->assertSame('', BlockRenderer::render([['type' => 'testimonial', 'attrs' => ['quote' => 'Bez autora']]]));
    }

    public function test_tabela_porownawcza_z_naglowkami_znacznikami_i_wyroznieniem(): void
    {
        $html = BlockRenderer::render([$this->comparison()]);

        $this->assertStringContainsString('<h3 class="content-comparison-title">Pakiety szkoleń</h3>', $html);
        $this->assertStringContainsString('<caption class="sr-only">Porównanie pakietów szkoleń</caption>', $html);
        $this->assertStringContainsString('<th scope="col">Podstawowy</th>', $html);
        $this->assertStringContainsString('<th scope="col" class="is-highlight">Pełny<span class="sr-only"> (polecany wariant)</span></th>', $html);
        $this->assertStringContainsString('<th scope="row">Materiały PDF</th>', $html);
        $this->assertSame(2, substr_count($html, '<span class="sr-only">Tak</span>'));
        $this->assertSame(1, substr_count($html, '<span class="sr-only">Nie</span>'));
        $this->assertStringContainsString('2 godziny', $html);
        // Komórki dopasowane do liczby kolumn, pusty wiersz pominięty.
        $this->assertStringNotContainsString('nadmiarowa', $html);
        $this->assertSame(2, substr_count($html, '<th scope="row">'));

        $normalized = BlockRenderer::normalize([$this->comparison()])[0]['attrs'];
        $this->assertSame(['nie', '2 godziny'], $normalized['rows'][1]['cells']);
    }

    public function test_walidacja_rejestru(): void
    {
        $errors = BlockTypeRegistry::validate([
            ['type' => 'paragraph', 'attrs' => ['text' => 'ok']],
            ['type' => 'columns', 'inner' => [['type' => 'column', 'inner' => [
                ['type' => 'testimonial', 'attrs' => ['quote' => 'Bez autora']],
            ]]]],
            $this->comparison(['columns' => [['name' => 'Jedna', 'highlight' => true]]]),
        ]);

        $this->assertSame('blocks.1.inner.0.inner.0', $errors[0]['path']);
        $this->assertSame('Cytat z autorem: uzupełnij pole „Imię i nazwisko autora”.', $errors[0]['message']);
        $this->assertSame('blocks.2', $errors[1]['path']);
        $this->assertStringContainsString('Tabela porównawcza: dodaj co najmniej 2 kolumny', $errors[1]['message']);
        $this->assertSame([], BlockTypeRegistry::validate([$this->comparison()]));
    }

    public function test_zapis_z_edytora_odrzuca_bledny_blok_i_przyjmuje_poprawny(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $page = Page::create(['title' => 'Strona', 'slug' => 'strona', 'content' => '<p>Stara</p>', 'is_published' => true]);

        $this->actingAs($admin)->putJson(route('admin.podstrony.bloki.update', $page), [
            'title' => 'Strona',
            'blocks' => [['type' => 'testimonial', 'attrs' => ['quote' => 'Świetne szkolenie', 'author' => '']]],
        ])->assertStatus(422)
            ->assertJsonPath('blockErrors.0.path', 'blocks.0')
            ->assertJsonPath('message', 'Cytat z autorem: uzupełnij pole „Imię i nazwisko autora”.');
        $this->assertSame('<p>Stara</p>', $page->fresh()->content);

        $this->actingAs($admin)->putJson(route('admin.podstrony.bloki.update', $page), [
            'title' => 'Strona',
            'blocks' => [['type' => 'testimonial', 'attrs' => ['quote' => 'Świetne szkolenie', 'author' => 'Jan Nowak']], $this->comparison()],
        ])->assertOk();

        $page->refresh();
        $this->assertStringContainsString('content-testimonial-name">Jan Nowak', $page->content);
        $this->assertStringContainsString('content-comparison-table', $page->content);
        $this->assertSame('testimonial', $page->blocks[0]['type']);
    }

    public function test_podglad_bloku_i_konfiguracja_edytora(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->postJson(route('admin.edytor-blokowy.shortcode'), [
            'block' => ['type' => 'testimonial', 'attrs' => ['quote' => 'Dobre', 'author' => 'Ola']],
        ])->assertOk()->assertJsonPath('errors', [])
            ->assertJson(fn ($json) => $json->where('html', fn ($h) => str_contains($h, 'Ola'))->etc());

        $this->actingAs($admin)->postJson(route('admin.edytor-blokowy.shortcode'), [
            'block' => ['type' => 'testimonial', 'attrs' => []],
        ])->assertOk()->assertJsonPath('html', '')->assertJsonCount(2, 'errors');

        $editor = BlockTypeRegistry::forEditor();
        $this->assertSame('Cytat z autorem', $editor['testimonial']['title']);
        $this->assertSame('cells', $editor['comparison']['fields'][4]['fields'][1]['type']);
        $this->assertSame(['feature' => '', 'cells' => []], $editor['comparison']['blank']['rows']);
    }

    public function test_opis_w_karcie_i_uprawnienia_grup(): void
    {
        $sum = BlockSummary::describe(['type' => 'testimonial', 'attrs' => ['quote' => 'Świetne', 'author' => 'Jan']]);
        $this->assertSame('Cytat z autorem', $sum['label']);
        $this->assertSame('fa-comment-dots', $sum['icon']);
        $this->assertSame('Świetne — Jan', $sum['text']);

        $this->assertArrayHasKey('comparison', EditorPermissions::blockTypeOptions());
    }
}
