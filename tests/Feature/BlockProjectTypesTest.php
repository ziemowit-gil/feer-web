<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\BlockRenderer;
use App\Support\Blocks\BlockTypeRegistry;
use App\Support\Blocks\Types\ScheduleBlock;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bloki strukturalne „Harmonogram projektu”, „Logotypy UE” i „FAQ”. */
class BlockProjectTypesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_harmonogram_liczy_status_z_dat_i_pokazuje_daty_po_polsku(): void
    {
        CarbonImmutable::setTestNow('2027-05-10 12:00:00');

        $html = BlockRenderer::render([['type' => 'schedule', 'attrs' => [
            'title' => 'Harmonogram', 'level' => '2', 'show_status' => true,
            'items' => [
                ['task' => 'Rekrutacja', 'start' => '2027-01-01', 'end' => '2027-03-31', 'text' => '', 'owner' => 'Biuro projektu', 'status' => 'auto'],
                ['task' => 'Szkolenia', 'start' => '2027-04-01', 'end' => '2027-12-31', 'text' => "Opis <b>szkoleń</b>", 'owner' => '', 'status' => 'auto'],
                ['task' => 'Podsumowanie', 'start' => '2028-01-01', 'end' => 'zła data', 'text' => '', 'owner' => '', 'status' => 'auto'],
                ['task' => 'Ewaluacja', 'start' => '', 'end' => '', 'text' => '', 'owner' => '', 'status' => 'done'],
            ],
        ]]]);

        $this->assertStringContainsString('<h2 class="content-schedule-title">Harmonogram</h2>', $html);
        $this->assertStringContainsString('<h3 class="content-schedule-task">Rekrutacja</h3>', $html);
        $this->assertStringContainsString('<time datetime="2027-01-01">1 stycznia 2027</time> – <time datetime="2027-03-31">31 marca 2027</time>', $html);
        $this->assertSame(['done', 'progress', 'planned', 'done'], array_map(
            fn ($m) => $m, preg_match_all('/content-schedule-item is-([a-z]+)/', $html, $m) ? $m[1] : []
        ));
        $this->assertStringContainsString('<span class="sr-only">Status: </span>W toku', $html);
        $this->assertStringContainsString('od <time datetime="2028-01-01">', $html);
        $this->assertStringContainsString('Realizuje: Biuro projektu', $html);
        $this->assertStringContainsString('Opis szkoleń', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }

    public function test_harmonogram_odrzuca_koniec_przed_poczatkiem(): void
    {
        $type = BlockTypeRegistry::get('schedule');
        $attrs = $type->normalize(['items' => [['task' => 'A', 'start' => '2027-05-01', 'end' => '2027-04-01']]]);

        $this->assertContains('Harmonogram projektu: Zadanie 1: koniec nie może być przed początkiem.', $type->errors($attrs));
        $this->assertNull(ScheduleBlock::status(['start' => '', 'end' => '', 'status' => 'auto']));
    }

    public function test_logotypy_ue_z_danymi_projektu(): void
    {
        $html = BlockRenderer::render([['type' => 'eufunding', 'attrs' => [
            'logos' => '/storage/fe-rp-ue.png',
            'project' => 'Wolontariat bez barier',
            'program' => 'FERS 2021–2027',
            'value' => '100 000,00 zł',
            'goal' => "Cel pierwszy.\n\nCel drugi.",
            'link' => 'https://mapadotacji.gov.pl/projekt',
        ]]]);

        $this->assertStringContainsString('alt="Fundusze Europejskie, Rzeczpospolita Polska, Dofinansowane przez Unię Europejską"', $html);
        $this->assertStringContainsString('src="/storage/fe-rp-ue.png"', $html);
        $this->assertStringContainsString('<dt>Tytuł projektu</dt><dd>Wolontariat bez barier</dd>', $html);
        $this->assertStringContainsString('<p>Cel pierwszy.</p><p>Cel drugi.</p>', $html);
        $this->assertStringContainsString('Więcej o projekcie<span class="sr-only">: Wolontariat bez barier</span>', $html);
        $this->assertStringNotContainsString('Beneficjent', $html);

        $this->assertSame('', BlockRenderer::render([['type' => 'eufunding', 'attrs' => ['project' => 'Bez logotypów']]]));
    }

    public function test_faq_z_akapitami_linkiem_i_danymi_dla_wyszukiwarek(): void
    {
        $html = BlockRenderer::render([['type' => 'faqlist', 'attrs' => [
            'title' => 'Najczęstsze pytania', 'level' => '2', 'open_first' => true, 'schema' => true,
            'contact_label' => 'Napisz do nas', 'contact_url' => '/kontakt',
            'items' => [
                ['q' => 'Kto może się zgłosić?', 'a' => "Każdy.\n\nTakże </script><script>alert(1)</script>"],
                ['q' => 'Ile to kosztuje?', 'a' => 'Nic.'],
            ],
        ]]]);

        $this->assertStringContainsString('<details class="content-details" open >', str_replace('open>', 'open >', $html));
        $this->assertSame(1, substr_count($html, ' open'));
        $this->assertStringContainsString('<summary>Kto może się zgłosić?</summary>', $html);
        $this->assertStringContainsString('<a href="/kontakt">Napisz do nas</a>', $html);
        $this->assertSame(1, substr_count($html, '<script'));
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->assertStringContainsString('</script>', $html);

        $type = BlockTypeRegistry::get('faqlist');
        $this->assertNotEmpty($type->errors($type->normalize(['items' => [['q' => 'P', 'a' => 'O']], 'contact_label' => 'Kontakt'])));
    }

    public function test_zapis_z_edytora_i_wzorzec_karty_projektu(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $page = Page::create(['title' => 'Projekt', 'slug' => 'projekt', 'content' => '', 'is_published' => true]);

        $this->actingAs($admin)->putJson(route('admin.podstrony.bloki.update', $page), [
            'title' => 'Projekt', 'blocks' => [['type' => 'eufunding', 'attrs' => ['project' => 'Bez znaków']]],
        ])->assertStatus(422)->assertJsonPath('blockErrors.0.path', 'blocks.0');

        $this->actingAs($admin)->putJson(route('admin.podstrony.bloki.update', $page), [
            'title' => 'Projekt', 'blocks' => [['type' => 'faqlist', 'attrs' => ['items' => [['q' => 'Pytanie?', 'a' => 'Odpowiedź.']]]]],
        ])->assertOk();
        $this->assertStringContainsString('<summary>Pytanie?</summary>', $page->fresh()->content);

        $pattern = \App\Support\BlockPatterns::find('karta-projektu-unijnego');
        $html = BlockRenderer::render(BlockRenderer::normalize($pattern['blocks']));
        $this->assertStringContainsString('<h2 class="content-schedule-title">Harmonogram</h2>', $html);
        $this->assertStringContainsString('Rekrutacja', $html);
    }
}
