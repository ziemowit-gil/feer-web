<?php

namespace Tests\Feature\Donations;

use App\Support\BlockPatterns;
use App\Support\ShortcodeParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Donations\Services\ContentPages;
use Modules\Donations\Services\Layouts;
use Modules\Donations\Services\Settings;
use Tests\TestCase;

/** Bloki modułu w edytorze blokowym, układ „Cała strona z bloków” i pasek zbiórki na stronie głównej. */
class DonationBlocksAndBarTest extends TestCase
{
    use RefreshDatabase, InteractsWithDonationsModule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootDonationsModule('pro');
        Settings::set('test_mode', true);
    }

    public function test_module_patterns_are_in_block_editor(): void
    {
        $this->campaign();
        $editor = BlockPatterns::forEditor();
        $this->assertSame('Zbiórki online', $editor['categories']['zbiorki']);
        $codes = collect($editor['items'])->where('cat', 'zbiorki')->pluck('blocks.0.attrs.code')->filter()->all();
        $this->assertContains('[zbiorka]', $codes);
        $this->assertContains('[zbiorka-pasek]', $codes);
        $this->assertContains('[zbiorka:pomoc]', $codes);
    }

    public function test_shortcodes_render_form_progress_and_button_anywhere(): void
    {
        $c = $this->campaign();
        $html = ShortcodeParser::render('<p>[zbiorka-pasek:pomoc]</p><p>[zbiorka-przycisk]</p><p>[zbiorka]</p>');
        $this->assertStringContainsString('<progress', $html);
        $this->assertStringContainsString(route('donations.show', $c), $html);
        $this->assertStringContainsString(route('donations.store', $c), $html);
        $this->assertStringContainsString('Wesprzyj zbiórkę', $html);
        $this->assertTrue(ShortcodeParser::has('[zbiorka-wplaty]'));
        $this->assertSame('', ShortcodeParser::render('[zbiorka:nie-ma-takiej]'));
    }

    public function test_blocks_layout_builds_whole_page_from_blocks(): void
    {
        $c = $this->campaign(['layout_config' => Layouts::PRESETS['blocks']]);
        ContentPages::ensure('campaign:' . $c->id, 'pl')->forceFill(['content' => '<h2>Nasza historia</h2><p>[zbiorka-pasek]</p><p>[zbiorka]</p>'])->save();

        $html = $this->get(route('donations.show', $c))->assertOk()->getContent();
        $this->assertStringContainsString('Nasza historia', $html);
        $this->assertSame(1, substr_count($html, 'action="' . route('donations.store', $c) . '"'));
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_campaign_bar_on_homepage_in_chosen_place(): void
    {
        $c = $this->campaign();
        $this->get('/')->assertDontSee('dn-bar__inner', false);

        Settings::setMany(['bar_enabled' => true, 'bar_position' => 'sticky', 'bar_scope' => 'home']);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('dn-bar--sticky', $html);
        $this->assertStringContainsString(route('donations.show', $c), $html);
        $this->assertLessThan(strpos($html, '</body>'), strpos($html, 'dn-bar--sticky'));

        Settings::set('bar_position', 'top');
        $html = $this->get('/')->getContent();
        $main = strpos($html, '<main');
        $bar = strpos($html, 'dn-bar--top');
        $this->assertNotFalse($bar);
        $this->assertLessThan($bar, $main);
        // Między początkiem <main> a paskiem są tylko style paska, bez treści strony.
        $this->assertStringNotContainsString('<section', substr($html, $main, $bar - $main));

        // Tylko strona główna — nie na innych stronach i nie na stronie zbiórki.
        $this->get(route('donations.manage.request'))->assertDontSee('dn-bar__inner', false);
        Settings::set('bar_scope', 'all');
        $this->get(route('donations.show', $c))->assertDontSee('dn-bar__inner', false);
    }
}
