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
        // Napis na przycisku-linku nie może dostać koloru zwykłego linku (tekst w kolorze tła).
        $this->assertMatchesRegularExpression('/\.dn a\.dn-btn[^{]*\{\s*color:\s*#fff/', $html);
        $this->assertStringContainsString('Zbieramy na wózek.', $html);
        // Między początkiem <main> a paskiem są tylko style paska, bez treści strony.
        $this->assertStringNotContainsString('<section', substr($html, $main, $bar - $main));

        // Tylko strona główna — nie na innych stronach i nie na stronie zbiórki.
        $this->get(route('donations.manage.request'))->assertDontSee('dn-bar__inner', false);
        Settings::set('bar_scope', 'all');
        $this->get(route('donations.show', $c))->assertDontSee('dn-bar__inner', false);
    }

    public function test_bar_under_hero_goes_after_first_section(): void
    {
        $this->campaign(['type' => 'ongoing', 'raised_amount' => 13000, 'show_donors_count' => false]);
        Settings::setMany(['bar_enabled' => true, 'bar_position' => 'hero', 'bar_scope' => 'home']);

        \Illuminate\Support\Facades\Route::middleware('web')->get('/', fn () => response('<html><body><main><section id="a"><section>x</section></section><section id="b"></section></main></body></html>'))->name('home');
        $html = $this->get('/')->assertOk()->assertDontSee('Zebraliśmy już')->getContent();

        $this->assertStringContainsString('dn-bar--hero dn-bar--big', $html);
        $this->assertGreaterThan(strpos($html, '</section></section>'), strpos($html, '<aside'));
        $this->assertLessThan(strpos($html, '<section id="b"'), strpos($html, '<aside'));
    }

    public function test_admin_sets_bar_options_right_on_homepage(): void
    {
        $c = $this->campaign();
        $admin = $this->admin();

        // Gość nie widzi panelu, administrator widzi go nawet przy wyłączonym pasku.
        $this->get('/')->assertDontSee('Pasek zbiórki:');
        $this->actingAs($admin)->get('/')->assertSee('Edytuj pasek darowizn')->assertSee('Pasek zbiórki: wyłączony')->assertDontSee('dn-bar__inner', false);

        $this->actingAs($admin)->from('/')->put(route('admin.donations_module.settings.bar'), [
            'bar_enabled' => 1, 'bar_position' => 'bottom', 'bar_scope' => 'all', 'bar_campaign_id' => $c->id,
        ])->assertRedirect('/');
        $this->assertTrue((bool) Settings::get('bar_enabled'));
        $this->assertSame('bottom', Settings::get('bar_position'));

        $html = $this->actingAs($admin)->get('/')->assertSee('Ustawienia paska zbiórki zapisane.')->getContent();
        $this->assertLessThan(strpos($html, '</main>'), strpos($html, 'dn-bar--bottom'));
        $this->assertLessThan(strpos($html, 'dn-bar--bottom'), strpos($html, 'dn-bar-admin'));
        // Na dole strony to pełna sekcja: nagłówek i duży przycisk.
        $this->assertMatchesRegularExpression('/<h2 class="dn-bar__title">/', $html);
        $this->assertStringContainsString('class="dn-btn dn-bar__cta"', $html);

        // Rola bez ustawień modułu (Księgowość) nie widzi panelu i nie zapisze ustawień.
        $acc = \App\Models\User::factory()->create(['role' => \App\Models\User::ROLE_COORDINATOR]);
        \Modules\Donations\Services\ModuleAccess::sync([$acc->id => 'accounting'], $admin);
        $this->actingAs($acc)->get('/')->assertDontSee('Pasek zbiórki:');
        $this->actingAs($acc)->put(route('admin.donations_module.settings.bar'), ['bar_position' => 'top', 'bar_scope' => 'home'])->assertForbidden();
    }

    public function test_front_edit_links_follow_role(): void
    {
        $c = $this->campaign();
        // Odnośniki edytora są w konfiguracji skryptu (Js::from: ukośniki jako \\\/).
        $js = fn (string $url) => str_replace('/', '\\\\\\/', $url);
        $this->get(route('donations.show', $c))->assertDontSee('Edytuj stronę');

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('donations.show', $c))->assertSee('Edytuj stronę')
            ->assertSee($js(route('admin.donations_module.gateways.index')), false)
            ->assertSee($js(route('admin.donations_module.content.edit', ['campaign:' . $c->id, 'pl'])), false);

        $ed = \App\Models\User::factory()->create(['role' => \App\Models\User::ROLE_PR_EDITOR]);
        \Modules\Donations\Services\ModuleAccess::sync([$ed->id => 'editor'], $admin);
        $this->actingAs($ed)->get(route('donations.show', $c))->assertSee('Edytuj stronę')
            ->assertDontSee($js(route('admin.donations_module.gateways.index')), false)
            ->assertDontSee($js(route('admin.donations_module.rachunki.index')), false);
    }

    public function test_payment_page_elements_are_blocks(): void
    {
        $c = $this->campaign();
        $codes = collect(BlockPatterns::forEditor()['items'])->where('cat', 'zbiorki')->pluck('blocks.0.attrs.code')->filter()->implode(' ');
        foreach (['[zbiorka-status]', '[zbiorka-metody]', '[zbiorka-moje-wplaty]'] as $code) {
            $this->assertStringContainsString($code, $codes);
        }

        // Status wpłaty jako blok: przestawiony pod nagłówek z treści, bez domyślnego komunikatu na górze.
        $p = \Modules\Donations\Models\Payment::query()->create(['campaign_id' => $c->id, 'gateway' => 'p24', 'amount' => 5000, 'status' => 'completed', 'donor_snapshot' => ['email' => 'a@b.pl']]);
        ContentPages::ensure('thanks', 'pl')->forceFill(['content' => '<h2>Co dalej</h2><p>[zbiorka-status]</p><p>[zbiorka-metody]</p><p>[zbiorka-moje-wplaty]</p>'])->save();
        $html = $this->get(route('donations.return', $p->uuid))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'class="dn-alert dn-alert--ok"'));
        $this->assertLessThan(strpos($html, 'class="dn-alert dn-alert--ok"'), strpos($html, 'Co dalej'));
        $this->assertStringContainsString('dn-block--metody', $html);
        $this->assertStringContainsString('Płatność testowa', $html);
        $this->assertStringContainsString(route('donations.manage.send'), $html);

        // Poza stroną po płatności blok statusu nic nie pokazuje.
        \Modules\Donations\Support\ModuleBlocks::$payment = null;
        $this->assertSame('', trim(ShortcodeParser::render('[zbiorka-status]')));
    }

    public function test_one_edit_button_per_page(): void
    {
        $c = $this->campaign();
        $admin = $this->admin();
        // Strona zbiórki z blokiem modułu w treści: tylko przycisk edytora na żywo, bez pasków przy blokach.
        $html = $this->actingAs($admin)->get(route('donations.show', $c))->getContent();
        $this->assertSame(1, substr_count($html, '</span> Edytuj stronę'));
        $this->assertStringNotContainsString('class="dn-edit"', $html);

        $p = \Modules\Donations\Models\Payment::query()->create(['campaign_id' => $c->id, 'gateway' => 'p24', 'amount' => 5000, 'status' => 'completed', 'donor_snapshot' => ['email' => 'a@b.pl']]);
        ContentPages::ensure('thanks', 'pl')->forceFill(['content' => '<p>[zbiorka-pasek]</p><p>[zbiorka-przycisk]</p>'])->save();
        $html = $this->actingAs($admin)->get(route('donations.return', $p->uuid))->getContent();
        $this->assertSame(1, substr_count($html, 'class="dn-editfab"'));
        $this->assertStringContainsString(route('admin.donations_module.content.edit', ['thanks', 'pl']), $html);
        $this->get(route('donations.manage.request'))->assertSee('dn-editfab', false);
    }

    public function test_editor_has_dedicated_donation_blocks_on_module_pages(): void
    {
        $c = $this->campaign();
        $admin = $this->admin();
        $thanks = ContentPages::ensure('thanks', 'pl');
        $cfg = \App\Support\EditorBlocks::forEditor($thanks);
        $this->assertSame('Zbiórki online', $cfg['categories']['mod_zbiorki']);
        $this->assertTrue($cfg['first']);
        $this->assertSame('[zbiorka-status]', $cfg['items'][0]['code']); // po płatności status na początku
        $this->assertSame('mod_zbiorki', $cfg['items'][0]['cat']);
        // Zwykła strona: ta sama grupa, ale nie na górze.
        $this->assertFalse(\App\Support\EditorBlocks::forEditor(null)['first']);

        $this->actingAs($admin)->get(route('admin.podstrony.bloki.edit', $thanks))->assertOk()
            ->assertSee('moduleBlocks', false)->assertSee('zbiorki_status', false);

        // Podgląd w edytorze: status pokazuje przykładową udaną wpłatę, pasek na stronie treści kampanii — tę kampanię.
        $html = $this->actingAs($admin)->postJson(route('admin.edytor-blokowy.shortcode'), ['code' => '[zbiorka-status]', 'page_id' => $thanks->id])->assertOk()->json('html');
        $this->assertStringContainsString('dn-alert--ok', $html);
        $other = \Modules\Donations\Models\Campaign::query()->create(['slug' => 'inna', 'status' => 'active', 'title' => ['pl' => 'Inna zbiórka'], 'currency' => 'PLN']);
        $own = ContentPages::ensure('campaign:' . $c->id, 'pl');
        $html = $this->actingAs($admin)->postJson(route('admin.edytor-blokowy.shortcode'), ['code' => '[zbiorka-przycisk]', 'page_id' => $own->id])->assertOk()->json('html');
        $this->assertStringContainsString(route('donations.show', $c), $html);
    }

    public function test_module_pages_are_grouped_as_technical_pages_in_pages_tree(): void
    {
        $c = $this->campaign();
        $admin = $this->admin();
        $normal = \App\Models\Page::query()->create(['title' => 'O fundacji', 'slug' => 'o-fundacji', 'is_published' => true, 'content' => '<p>x</p>']);
        $thanks = ContentPages::ensure('thanks', 'pl');
        ContentPages::ensure('campaign:' . $c->id, 'pl');

        $groups = \App\Support\TechnicalPages::groups();
        $this->assertSame('Zbiórki online', $groups[0]['label']);
        $this->assertContains($thanks->id, $groups[0]['ids']);
        $this->assertNotContains($normal->id, \App\Support\TechnicalPages::ids());

        $html = $this->actingAs($admin)->get(route('admin.podstrony.index', ['wybrana' => $normal->id]))->assertOk()->getContent();
        $tech = strpos($html, 'data-tree-technical');
        $this->assertNotFalse($tech);
        $this->assertStringContainsString('Strony techniczne', $html);
        // Strona modułu jest tylko w grupie technicznej, strona serwisu — w drzewie nad nią.
        $this->assertGreaterThan($tech, strpos($html, e($thanks->title)));
        $this->assertLessThan($tech, strpos($html, 'O fundacji'));

        // Wybrana strona techniczna: grupa rozwinięta, kolejność liczona wśród stron technicznych.
        $this->actingAs($admin)->get(route('admin.podstrony.index', ['wybrana' => $thanks->id]))->assertOk()->assertSee('wśród stron technicznych', false);
    }

    public function test_technical_pages_are_protected_from_publishing_and_settings_changes(): void
    {
        $c = $this->campaign();
        $admin = $this->admin();
        $page = ContentPages::ensure('thanks', 'pl');
        $title = $page->title;

        // Treść w edytorze blokowym — tak (to jedyny sposób edycji); bez panelu publikacji i ustawień.
        $this->actingAs($admin)->get(route('admin.podstrony.bloki.edit', $page))->assertOk()->assertSee('"settings":null', false);
        $this->actingAs($admin)->putJson(route('admin.podstrony.bloki.update', $page), ['title' => $title, 'blocks' => [['type' => 'paragraph', 'attrs' => ['text' => 'Dziękujemy!']]]])
            ->assertOk()->assertJson(['ok' => true]);
        $this->assertStringContainsString('Dziękujemy!', $page->fresh()->content);

        // Zmiana tytułu z edytora — odrzucona.
        $this->actingAs($admin)->putJson(route('admin.podstrony.bloki.update', $page), ['title' => 'Inny tytuł', 'blocks' => []])->assertStatus(422);
        $this->assertSame($title, $page->fresh()->title);

        // Publikacja z karty w drzewie i operacją zbiorczą — odrzucona.
        $this->actingAs($admin)->patch(route('admin.podstrony.widocznosc', $page))->assertRedirect()->assertSessionHas('error');
        $this->assertFalse((bool) $page->fresh()->is_published);
        $this->actingAs($admin)->post(route('admin.podstrony.bulk'), ['action' => 'publish', 'ids' => [$page->id]]);
        $this->assertFalse((bool) $page->fresh()->is_published);

        // Formularz ustawień przekierowuje do edytora blokowego; usunięcie — odrzucone.
        $this->actingAs($admin)->get(route('admin.podstrony.edit', $page))->assertRedirect(route('admin.podstrony.bloki.edit', $page));
        $this->actingAs($admin)->delete(route('admin.podstrony.destroy', $page))->assertRedirect();
        $this->assertNotNull(\App\Models\Page::query()->find($page->id));

        // Zakładka „Strony techniczne” i lista bez nich.
        $this->actingAs($admin)->get(route('admin.podstrony.index', ['grupa' => 'techniczne']))->assertOk()->assertSee($title)->assertSee('Strony techniczne');
        $this->actingAs($admin)->get(route('admin.podstrony.index', ['widok' => 'lista']))->assertOk()->assertDontSee($title)->assertSee('Strony techniczne');

        // Moduł sam usuwa strony kampanii (razem z kampanią).
        $own = ContentPages::ensure('campaign:' . $c->id, 'pl');
        ContentPages::forgetCampaign($c);
        $this->assertNull(\App\Models\Page::query()->find($own->id));
    }

    public function test_encouragement_patterns_wesprzyj_nas_and_pomoz_nam_dzialac(): void
    {
        $this->campaign();
        $items = collect(BlockPatterns::forEditor()['items'])->where('cat', 'zbiorki');
        foreach (['Wesprzyj nas', 'Pomóż nam działać'] as $title) {
            $p = $items->firstWhere('title', $title);
            $this->assertNotNull($p, $title);
            // Wzorzec przechodzi przez renderer bloków bez utraty bloków (wszystkie typy są znane).
            $blocks = \App\Support\BlockRenderer::normalize($p['blocks']);
            $this->assertCount(count($p['blocks']), $blocks, $title);
            $html = ShortcodeParser::render(\App\Support\BlockRenderer::render($blocks));
            $this->assertStringContainsString($title, $html);
            $this->assertStringContainsString(route('donations.show', 'pomoc'), $html);
        }
    }
}
