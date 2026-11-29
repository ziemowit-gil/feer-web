<?php

namespace Tests\Feature\Donations;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Donations\Services\Settings;
use Modules\Donations\Services\Themes;
use Tests\TestCase;

/** Motywy wyglądu stron modułu: FEER, Kreatywni, auto według szablonu, własny kolor z kontrolą kontrastu. */
class DonationThemesTest extends TestCase
{
    use RefreshDatabase, InteractsWithDonationsModule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootDonationsModule('pro');
    }

    private function setTemplate(string $template): void
    {
        SiteSetting::current()->forceFill(['site_template' => $template])->save();
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
    }

    public function test_all_built_in_themes_meet_contrast(): void
    {
        foreach (Themes::THEMES as $key => $t) {
            $v = $t['vars'];
            $this->assertGreaterThanOrEqual(4.5, Themes::contrast($v['brand'], '#FFFFFF'), "$key: biały na brand");
            $this->assertGreaterThanOrEqual(4.5, Themes::contrast($v['brand-hover'], '#FFFFFF'), "$key: biały na hover");
            $this->assertGreaterThanOrEqual(4.5, Themes::contrast($v['ink'], $v['light']), "$key: tekst na jasnym tle");
            $this->assertGreaterThanOrEqual(4.5, Themes::contrast($v['muted'], $v['card']), "$key: tekst pomocniczy");
            $this->assertGreaterThanOrEqual(4.5, Themes::contrast($v['brand'], $v['light']), "$key: link/kolor na jasnym tle");
            $this->assertGreaterThanOrEqual(3.0, Themes::contrast($v['line'], $v['card']), "$key: obramowania pól");
        }
    }

    public function test_auto_follows_site_template(): void
    {
        $this->setTemplate('kreatywni');
        $this->assertSame('kreatywni', Themes::resolve());
        $this->setTemplate('feer');
        $this->assertSame('feer', Themes::resolve());
        $this->setTemplate('ngo');
        $this->assertSame('neutral', Themes::resolve());
    }

    public function test_campaign_theme_overrides_module_setting_on_page(): void
    {
        Settings::set('theme', 'warm');
        $c = $this->campaign();
        $this->get(route('donations.show', $c))->assertSee('data-dn-theme="warm"', false)->assertSee('--dn-brand:#9A3412', false);

        $c->update(['theme' => 'kreatywni']);
        $this->get(route('donations.show', $c))->assertSee('data-dn-theme="kreatywni"', false)->assertSee('--dn-brand:#007A38', false);
        $this->get(route('donations.manage.request'))->assertSee('data-dn-theme="warm"', false);
    }

    public function test_custom_color_is_checked_for_contrast(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->from(route('admin.donations_module.settings.edit'))
            ->put(route('admin.donations_module.settings.update'), ['theme' => 'custom', 'theme_color' => '#FFD000'])
            ->assertSessionHasErrors('theme_color');

        $this->actingAs($admin)->put(route('admin.donations_module.settings.update'), ['theme' => 'custom', 'theme_color' => '#5b21b6', 'theme_radius' => '1rem'])
            ->assertSessionHasNoErrors();
        $this->assertSame('custom', Themes::resolve());
        $vars = Themes::vars('custom');
        $this->assertSame('#5B21B6', $vars['brand']);
        $this->assertSame('1rem', $vars['radius']);
        $this->get(route('donations.show', $this->campaign()))->assertSee('--dn-brand:#5B21B6', false);
    }

    public function test_theme_picker_is_in_settings_and_campaign_form(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.donations_module.settings.edit'))->assertOk()->assertSee('Wygląd stron modułu')->assertSee('Kreatywni na co dzień');
        $this->actingAs($admin)->get(route('admin.donations_module.campaigns.edit', $this->campaign()))->assertOk()->assertSee('Motyw wyglądu strony');
    }

    public function test_org_name_falls_back_to_site_name(): void
    {
        Settings::set('org_name', '');
        $this->assertSame(SiteSetting::current()->site_name ?: config('app.name'), Settings::orgName());
        Settings::set('org_name', 'Fundacja Testowa');
        $this->assertSame('Fundacja Testowa', Settings::orgName());
    }
}
