<?php

namespace Tests\Feature\Donations;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\Subscription;
use Modules\Donations\Services\ContentPages;
use Modules\Donations\Services\Settings;
use Modules\Donations\Services\SubscriptionService;
use Tests\TestCase;

/** Strony modułu w edytorze blokowym, /wsparcie z kampanią i testowy dostawca płatności. */
class DonationPagesAndTestModeTest extends TestCase
{
    use RefreshDatabase, InteractsWithDonationsModule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootDonationsModule('pro');
        Mail::fake();
    }

    public function test_edit_button_creates_hidden_page_and_opens_block_editor(): void
    {
        $c = $this->campaign();
        $admin = $this->admin();

        $res = $this->actingAs($admin)->get(route('admin.donations_module.content.edit', ['campaign:' . $c->id, 'pl']));

        $page = ContentPages::page('campaign:' . $c->id, 'pl');
        $this->assertNotNull($page);
        $res->assertRedirect(route('admin.podstrony.bloki.edit', $page));
        $this->assertFalse($page->is_published);
        $this->assertTrue((bool) $page->is_system);
        // Drugie wejście — ta sama strona.
        $this->actingAs($admin)->get(route('admin.donations_module.content.edit', ['campaign:' . $c->id, 'pl']));
        $this->assertSame(1, Page::query()->withoutGlobalScopes()->where('title', 'like', '[Zbiórki online]%')->count());
        $this->actingAs($admin)->get(route('admin.donations_module.content.edit', ['campaign:999', 'pl']))->assertNotFound();
    }

    public function test_block_content_replaces_body_per_language_with_polish_fallback(): void
    {
        $c = $this->campaign(['body' => ['pl' => 'Stary opis tekstowy']]);
        ContentPages::ensure('campaign:' . $c->id, 'pl')->forceFill(['content' => '<h2>Bloki po polsku</h2><p>Treść z edytora</p>'])->save();

        $this->get(route('donations.show', $c))->assertOk()->assertSee('Bloki po polsku')->assertDontSee('Stary opis tekstowy');
        $this->get(route('donations.show', $c) . '?lang=en')->assertSee('Bloki po polsku');

        ContentPages::ensure('campaign:' . $c->id, 'en')->forceFill(['content' => '<p>English blocks</p>'])->save();
        $this->get(route('donations.show', $c) . '?lang=en')->assertSee('English blocks')->assertDontSee('Bloki po polsku');
    }

    public function test_thanks_and_manage_pages_show_blocks(): void
    {
        ContentPages::ensure('manage', 'pl')->forceFill(['content' => '<p>Pytania o wpłaty cykliczne</p>'])->save();
        $this->get(route('donations.manage.request'))->assertSee('Pytania o wpłaty cykliczne');

        $c = $this->campaign();
        $p = Payment::query()->create(['campaign_id' => $c->id, 'gateway' => 'p24', 'amount' => 5000, 'status' => 'completed', 'donor_snapshot' => ['email' => 'a@b.pl']]);
        ContentPages::ensure('thanks', 'pl')->forceFill(['content' => '<p>Udostępnij zbiórkę znajomym</p>'])->save();
        $this->get(route('donations.return', $p->uuid))->assertSee('Udostępnij zbiórkę znajomym');
    }

    public function test_support_page_shows_selected_campaign(): void
    {
        $c = $this->campaign();
        app(\App\Modules\ModuleManager::class)->install(app(\App\Modules\ModuleManager::class)->get('donations_module'));
        app(\App\Modules\ModuleManager::class)->activate('donations_module');
        $site = \App\Models\SiteSetting::current();
        if (method_exists($site, 'isModuleEnabled') && ! $site->isModuleEnabled('support')) {
            $this->markTestSkipped('Moduł „support” wyłączony w ustawieniach testowych.');
        }

        Settings::set('support_campaign_id', $c->id);
        Settings::set('test_mode', true);
        $this->get('/wsparcie')->assertOk()->assertSee('Pomoc dla Ani')->assertSee(route('donations.store', $c), false);

        // Bez wybranej kampanii: automatycznie najnowsza aktywna.
        Settings::set('support_campaign_id', null);
        $this->get('/wsparcie')->assertOk()->assertSee(route('donations.store', $c), false);

        // „Nie zastępuj” — dotychczasowa strona i stary formularz.
        Settings::set('support_campaign_id', 'off');
        $this->get('/wsparcie')->assertOk()->assertDontSee(route('donations.store', $c), false);
        $this->assertFalse(\Modules\Donations\Support\SupportPage::replacesCore());

        // Stary formularz /wsparcie/darowizna przekierowuje do zbiórki modułu.
        Settings::set('support_campaign_id', null);
        $res = $this->get('/wsparcie/darowizna');
        if ($res->status() !== 404) {
            $res->assertRedirect(route('donations.show', $c));
        }
    }

    public function test_test_provider_simulates_payment_without_touching_totals(): void
    {
        $c = $this->campaign();
        Settings::set('test_mode', true);

        $this->get(route('donations.show', $c))->assertSee('Płatność testowa')->assertSee('Tryb testowy.');
        $res = $this->post(route('donations.store', $c), ['amount' => 5000, 'frequency' => 'one_time', 'gateway' => 'test', 'email' => 'test@example.com', 'consent_terms' => 1]);
        $p = Payment::query()->firstOrFail();
        $res->assertRedirect(route('donations.test.show', $p->uuid));
        $this->assertTrue($p->is_test);

        $this->get(route('donations.test.show', $p->uuid))->assertOk()->assertSee('Zapłać (sukces)');
        $this->post(route('donations.test.decide', $p->uuid), ['outcome' => 'success'])->assertRedirect(route('donations.return', $p->uuid));

        $this->assertSame('completed', $p->fresh()->status);
        $this->assertSame(0, $c->fresh()->raised_amount);
        Mail::assertSent(\Modules\Donations\Mail\DonationMail::class);
        // Ponowny wynik po zakończeniu — nie da się.
        $this->post(route('donations.test.decide', $p->uuid), ['outcome' => 'failure'])->assertStatus(410);
    }

    public function test_test_provider_blik_and_recurring(): void
    {
        $c = $this->campaign();
        Settings::set('test_mode', true);

        $this->postJson(route('donations.store', $c), ['amount' => 2000, 'frequency' => 'one_time', 'gateway' => 'test', 'use_blik' => 1, 'blik_code' => '777123', 'email' => 'b@example.com', 'consent_terms' => 1])
            ->assertOk()->assertJson(['status' => 'completed']);
        $this->postJson(route('donations.store', $c), ['amount' => 2000, 'frequency' => 'one_time', 'gateway' => 'test', 'use_blik' => 1, 'blik_code' => '111111', 'email' => 'b@example.com', 'consent_terms' => 1])
            ->assertStatus(422);

        $this->post(route('donations.store', $c), ['amount' => 3000, 'frequency' => 'monthly', 'gateway' => 'test', 'email' => 'c@example.com', 'consent_terms' => 1]);
        $p = Payment::query()->where('frequency', 'monthly')->firstOrFail();
        $this->post(route('donations.test.decide', $p->uuid), ['outcome' => 'success']);
        $sub = Subscription::query()->firstOrFail();
        $this->assertSame('active', $sub->status);
        $this->assertSame('4242', $sub->card_last4);

        $sub->update(['next_charge_at' => now()->subMinute()]);
        app(SubscriptionService::class)->chargeDue();
        $this->assertSame(1, Payment::query()->where('kind', 'renewal')->where('status', 'completed')->where('is_test', true)->count());

        $this->actingAs($this->admin())->post(route('admin.donations_module.settings.purge_test'))->assertSessionHas('status');
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_test_provider_toggle_in_gateways_panel(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.donations_module.gateways.index'))->assertOk()->assertSee('Testowy dostawca płatności');
        $this->actingAs($admin)->put(route('admin.donations_module.gateways.test_provider'), ['enabled' => 1]);
        $this->assertTrue((bool) Settings::get('test_mode'));
        $this->actingAs($admin)->put(route('admin.donations_module.gateways.test_provider'), ['enabled' => 0]);
        $this->assertFalse((bool) Settings::get('test_mode'));
    }

    public function test_donate_url_for_template_links(): void
    {
        $mm = app(\App\Modules\ModuleManager::class);
        $mm->install($mm->get('donations_module'));
        $mm->activate('donations_module');
        $this->assertNull(\Modules\Donations\Support\SupportPage::donateUrl());

        $c = $this->campaign();
        $this->assertSame(route('donations.show', $c), \Modules\Donations\Support\SupportPage::donateUrl());

        $mm->deactivate('donations_module');
        $this->assertNull(\Modules\Donations\Support\SupportPage::donateUrl());
    }
}
