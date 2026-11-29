<?php

namespace Tests\Feature\Donations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Donations\Mail\DonationMail;
use Modules\Donations\Models\Payment;
use Modules\Donations\Services\MailTemplates;
use Modules\Donations\Services\Notifier;
use Modules\Donations\Services\Settings;
use Modules\Donations\Services\Texts;
use Tests\TestCase;

/** Wizualny edytor maili: zapis HTML z białej listy, bezpieczne zmienne, wygląd, podgląd i mail testowy. */
class DonationMailEditorTest extends TestCase
{
    use RefreshDatabase, InteractsWithDonationsModule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootDonationsModule('pro');
    }

    public function test_editor_page_shows_messages_and_legacy_text_as_paragraphs(): void
    {
        $this->actingAs($this->admin())->get(route('admin.donations_module.mails.edit'))->assertOk()
            ->assertSee('Podziękowanie za wpłatę')->assertSee('Kolejna wpłata cykliczna')->assertSee('Wygląd maili')
            ->assertSee('role="toolbar"', false)->assertSee('contenteditable="true"', false)
            ->assertSee('<p>Dzień dobry :name,</p>', false);
    }

    public function test_saving_cleans_html_and_variables_are_escaped(): void
    {
        $admin = $this->admin();
        $html = '<h2>Dziękujemy, :name!</h2><p>Wpłata <strong>:amount</strong>.</p><script>alert(1)</script>'
            . '<p><a href=":manage_url" data-button="1" onclick="x()">Zarządzaj wpłatami</a></p><p><a href="javascript:alert(1)">zły</a></p>';
        $this->actingAs($admin)->put(route('admin.donations_module.mails.update'), ['key' => 'email.thanks', 'locale' => 'pl', 'subject' => 'Dzięki, :name', 'body' => $html])
            ->assertRedirect()->assertSessionHas('status');

        $saved = Texts::get('email.thanks_body', [], 'pl');
        $this->assertStringNotContainsString('script', $saved);
        $this->assertStringNotContainsString('onclick', $saved);
        $this->assertStringNotContainsString('javascript:', $saved);
        $this->assertStringContainsString('data-button="1"', $saved);

        // Imię z kodem HTML nie wstrzyknie znaczników; przycisk ma kolor z wyglądu maili.
        Settings::set('mail_accent', '#0B5E2A');
        $mail = MailTemplates::make('email.thanks', ['name' => '<b>Ola</b>', 'amount' => '50,00 zł', 'manage_url' => 'https://example.org/m?a=1&b=2'], 'pl');
        $this->assertSame('Dzięki, <b>Ola</b>', $mail->subjectLine); // temat to zwykły tekst (klient poczty go nie renderuje)
        $out = $mail->render();
        $this->assertStringContainsString('Dziękujemy, &lt;b&gt;Ola&lt;/b&gt;!', $out);
        $this->assertStringContainsString('href="https://example.org/m?a=1&amp;b=2"', $out);
        $this->assertStringContainsString('background:#0B5E2A;color:#FFFFFF', $out);
        $this->assertStringContainsString('Zarządzaj wpłatami (https://example.org/m?a=1&b=2)', $mail->bodyText);
    }

    public function test_reset_restores_default_and_legacy_plain_text_still_works(): void
    {
        $admin = $this->admin();
        Texts::saveOne('email.thanks_body', 'pl', '<p>Własna treść</p>');
        $this->actingAs($admin)->put(route('admin.donations_module.mails.update'), ['key' => 'email.thanks', 'locale' => 'pl', 'reset' => 1])->assertRedirect();
        $this->assertSame(Texts::default('email.thanks_body', 'pl'), Texts::get('email.thanks_body', [], 'pl'));

        $mail = MailTemplates::make('email.thanks', MailTemplates::sampleVars('pl'), 'pl');
        // Domyślny tekst to zwykły tekst: akapity z nl2br, bez znaczników z edytora.
        $this->assertStringContainsString('<br', (string) $mail->bodyHtml);
        $this->assertStringContainsString('Anna', $mail->render());
    }

    public function test_preview_and_test_mail_use_unsaved_editor_content_and_layout(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $payload = ['key' => 'email.renewal', 'locale' => 'pl', 'subject' => 'Test :amount', 'body' => '<p>Cześć :name</p>', 'mail_accent' => '#123456', 'mail_logo' => 'https://example.org/logo.png', 'mail_footer' => 'Fundacja, KRS 123'];
        $j = $this->actingAs($admin)->postJson(route('admin.donations_module.mails.preview'), $payload)->assertOk()->json();
        $this->assertStringContainsString('Cześć Anna', $j['html']);
        $this->assertStringContainsString('https://example.org/logo.png', $j['html']);
        $this->assertStringContainsString('KRS 123', $j['html']);
        $this->assertStringContainsString('background:#123456', $j['html']);
        $this->assertStringStartsWith('Test 50', $j['subject']);

        $this->actingAs($admin)->postJson(route('admin.donations_module.mails.test'), $payload)->assertOk()->assertJson(['ok' => true]);
        Mail::assertSent(DonationMail::class, fn ($m) => $m->hasTo($admin->email) && str_contains($m->bodyHtml, 'Cześć Anna'));
        // Podgląd i test niczego nie zapisują.
        $this->assertSame(Texts::default('email.renewal_body', 'pl'), Texts::get('email.renewal_body', [], 'pl'));
    }

    public function test_layout_is_admin_only_and_notifier_sends_html_template(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.donations_module.mails.layout'), ['mail_logo' => 'javascript:x', 'mail_accent' => '#FFDD00'])->assertSessionHasErrors('mail_logo');
        $this->actingAs($admin)->put(route('admin.donations_module.mails.layout'), ['mail_logo' => '/storage/logo.png', 'mail_accent' => '#FFDD00', 'mail_footer' => 'Stopka'])->assertSessionHas('status');
        $this->assertSame('#1D1D1A', MailTemplates::layout()['accent_text']); // jasny kolor → ciemny tekst przycisku

        $editor = \App\Models\User::factory()->create(['role' => \App\Models\User::ROLE_PR_EDITOR]);
        \Modules\Donations\Services\ModuleAccess::sync([$editor->id => 'editor'], $admin);
        $this->actingAs($editor)->get(route('admin.donations_module.mails.edit'))->assertOk()->assertDontSee('Wygląd maili');
        $this->actingAs($editor)->put(route('admin.donations_module.mails.layout'), ['mail_accent' => '#000000'])->assertForbidden();

        Texts::saveOne('email.thanks_body', 'pl', '<p>Dziękujemy, :name.</p><p><a href=":manage_url" data-button="1">Moje wpłaty</a></p>');
        $c = $this->campaign();
        $p = Payment::query()->create(['campaign_id' => $c->id, 'gateway' => 'p24', 'amount' => 5000, 'currency' => 'PLN', 'status' => 'completed', 'paid_at' => now(), 'locale' => 'pl', 'donor_snapshot' => ['email' => 'ola@example.com', 'first_name' => 'Ola']]);
        app(Notifier::class)->thankYou($p);
        Mail::assertSent(DonationMail::class, fn ($m) => $m->hasTo('ola@example.com') && str_contains($m->bodyHtml, 'Dziękujemy, Ola.') && str_contains($m->bodyHtml, 'Moje wpłaty'));
    }
}
