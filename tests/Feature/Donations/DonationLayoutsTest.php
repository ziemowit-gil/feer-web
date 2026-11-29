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
        auth()->logout(); // widok gościa: ukryte sekcje nie trafiają do kodu strony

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

    public function test_live_editor_for_editors_only_and_saves_text_and_layout(): void
    {
        $c = $this->campaign(['layout_config' => ['type' => 'columns', 'main' => ['intro', 'progress', 'content', 'ticker'], 'side' => ['form', 'offline'], 'hidden' => ['ticker']]]);
        $guest = $this->get(route('donations.show', $c))->getContent();
        $this->assertStringNotContainsString('Edytuj stronę', $guest);
        $this->assertStringNotContainsString('data-dn-sec="ticker"', $guest);

        $admin = $this->admin();
        $html = $this->actingAs($admin)->get(route('donations.show', $c))->assertSee('Edytuj stronę')->getContent();
        $this->assertMatchesRegularExpression('~data-dn-sec="ticker"\s+hidden data-dn-hidden="1"~', $html);
        $this->assertStringContainsString('data-dn-live="title"', $html);

        $this->actingAs($admin)->patchJson(route('admin.donations_module.campaigns.live', $c), ['field' => 'lead', 'locale' => 'en', 'value' => 'New lead'])->assertOk();
        $this->assertSame('New lead', $c->fresh()->lead['en']);
        $this->actingAs($admin)->patchJson(route('admin.donations_module.campaigns.live', $c), ['field' => 'title', 'locale' => 'pl', 'value' => ''])->assertStatus(422);

        $this->actingAs($admin)->patchJson(route('admin.donations_module.campaigns.live_layout', $c), ['layout' => ['type' => 'columns', 'main' => ['content', 'intro', 'progress', 'ticker'], 'side' => ['offline', 'form'], 'hidden' => []]])
            ->assertOk()->assertJsonPath('layout.main.0', 'content');
        $this->assertSame(['offline', 'form'], $c->fresh()->layout_config['side']);

        $viewer = \App\Models\User::factory()->create(['role' => \App\Models\User::ROLE_BIP_EDITOR]);
        \Modules\Donations\Services\ModuleAccess::sync([$viewer->id => 'viewer'], $admin);
        $this->actingAs($viewer)->get(route('donations.show', $c))->assertDontSee('Edytuj stronę');
        $this->actingAs($viewer)->patchJson(route('admin.donations_module.campaigns.live', $c), ['field' => 'lead', 'locale' => 'pl', 'value' => 'x'])->assertForbidden();
    }

    public function test_only_polish_switch_hides_languages_but_keeps_translations(): void
    {
        $c = $this->campaign(['title' => ['pl' => 'Pomoc dla Ani', 'en' => 'Help for Ania']]);
        Settings::set('only_polish', true);
        $this->get(route('donations.show', $c) . '?lang=en')->assertSee('Pomoc dla Ani')->assertDontSee('hreflang="en"', false);

        $this->actingAs($this->admin())->put(route('admin.donations_module.campaigns.update', $c), [
            'title' => ['pl' => 'Pomoc dla Ani 2'], 'status' => 'active', 'type' => 'goal', 'layout' => 'single', 'payment_mode' => 'online', 'currency' => 'PLN',
            'goal_amount' => '10000', 'min_amount' => '5', 'max_amount' => '10000', 'default_frequency' => 'one_time', 'allow_one_time' => 1,
        ])->assertRedirect();
        $this->assertSame(['pl' => 'Pomoc dla Ani 2', 'en' => 'Help for Ania'], $c->fresh()->title);
    }
}
