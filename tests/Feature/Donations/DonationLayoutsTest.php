<?php

namespace Tests\Feature\Donations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Donations\Services\Layouts;
use Modules\Donations\Services\Settings;
use Tests\TestCase;

/** Kreator układów (PRO), układy stron zbiórki i nadpisania widoków w szablonie witryny. */
class DonationLayoutsTest extends TestCase
{
    use RefreshDatabase, InteractsWithDonationsModule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootDonationsModule('pro');
        Settings::set('test_mode', true);
    }

    public function test_normalize_keeps_each_section_once_and_never_hides_form(): void
    {
        $l = Layouts::normalize(['type' => 'single', 'main' => ['form', 'form', 'nope'], 'side' => ['offline'], 'hidden' => ['form', 'ticker']]);
        $this->assertSame('single', $l['type']);
        $this->assertSame([], $l['side']);
        $this->assertNotContains('form', $l['hidden']);
        $this->assertContains('ticker', $l['hidden']);
        $this->assertSame(1, count(array_keys(array_merge($l['main'], $l['side']), 'form')));
        $this->assertEqualsCanonicalizing(array_keys(Layouts::SECTIONS), array_unique(array_merge($l['main'], $l['side'])));
    }

    public function test_campaign_layout_from_builder_changes_page(): void
    {
        $c = $this->campaign(['body' => ['pl' => 'Opis do schowania']]);
        $this->actingAs($this->admin())->put(route('admin.donations_module.campaigns.update', $c), [
            'title' => ['pl' => 'Pomoc dla Ani'], 'status' => 'active', 'type' => 'goal', 'layout' => 'single', 'payment_mode' => 'online', 'currency' => 'PLN',
            'goal_amount' => '10000', 'min_amount' => '5', 'max_amount' => '10000', 'default_frequency' => 'one_time', 'allow_one_time' => 1,
            'layout_config' => json_encode(Layouts::PRESETS['quick']),
        ])->assertRedirect();
        $c->refresh();
        $this->assertSame('single', $c->layout_config['type']);

        $html = $this->get(route('donations.show', $c))->assertOk()->assertSee('class="dn-single"', false)->getContent();
        $this->assertStringNotContainsString('Opis do schowania', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_hero_and_left_column_layouts_render(): void
    {
        $c = $this->campaign();
        $c->update(['layout_config' => Layouts::PRESETS['hero']]);
        $this->get(route('donations.show', $c))->assertSee('class="dn-hero"', false);
        $c->update(['layout_config' => Layouts::PRESETS['form_first']]);
        $html = $this->get(route('donations.show', $c))->assertSee('dn-grid dn-grid--left', false)->getContent();
        $this->assertLessThan(strpos($html, 'dn-sec--intro'), strpos($html, 'dn-sec--form'));
    }

    public function test_default_layout_from_settings_and_basic_plan_falls_back_to_standard(): void
    {
        Settings::set('layout_default', Layouts::PRESETS['story']);
        $c = $this->campaign();
        $this->get(route('donations.show', $c))->assertSee('class="dn-single"', false);

        $this->bootDonationsModule('basic');
        Settings::set('license_last_plan', 'basic');
        $this->get(route('donations.show', $c))->assertDontSee('class="dn-single"', false)->assertSee('class="dn-grid', false);
    }

    public function test_site_template_can_override_a_section(): void
    {
        $tpl = \Modules\Donations\Services\Themes::siteTemplate();
        $dir = resource_path('views/templates/' . $tpl . '/donations/sections');
        @mkdir($dir, 0777, true);
        file_put_contents($dir . '/ticker.blade.php', '<p>Własna lista wpłat szablonu</p>');
        try {
            $c = $this->campaign();
            $this->get(route('donations.show', $c))->assertSee('Własna lista wpłat szablonu');
        } finally {
            @unlink($dir . '/ticker.blade.php');
            @rmdir($dir);
            @rmdir(dirname($dir));
        }
    }
}
