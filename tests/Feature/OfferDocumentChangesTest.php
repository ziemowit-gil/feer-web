<?php

namespace Tests\Feature;

use App\Models\OfferDocumentChange;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\BlockRenderer;
use App\Support\Blocks\BlockTypeRegistry;
use App\Support\Blocks\Types\ChangesBlock;
use App\Support\ShortcodeParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Moduł „Nowości i zmiany na 2027 rok”: panel, kolejność, blok-landing i czyszczenie cache. */
class OfferDocumentChangesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function change(array $attrs = []): OfferDocumentChange
    {
        return OfferDocumentChange::create($attrs + [
            'scope' => 'offer', 'change_type' => 'new', 'title' => 'Kurs Power Automate', 'what_changed' => 'Nowy kurs.',
            'is_published' => true,
        ]);
    }

    public function test_admin_tworzy_zmiane_i_pola_spoza_zakresu_sa_czyszczone(): void
    {
        $this->actingAs($this->admin())->get(route('admin.zmiany-2027.index'))->assertOk()->assertSee('Dodaj zmianę w ofercie');
        $this->get(route('admin.zmiany-2027.create', ['zakres' => 'document']))->assertOk()->assertSee('Dokument do pobrania');

        $this->post(route('admin.zmiany-2027.store'), [
            'scope' => 'document', 'change_type' => 'update', 'audience' => 'institutions', 'title' => 'Regulamin szkoleń',
            'what_changed' => 'Krótszy termin rezygnacji.', 'why_changed' => 'Tak prosili uczestnicy.',
            'state_2026' => 'nie powinno zostać', 'document_url' => '/storage/regulamin.pdf',
            'effective_from' => '2027-02-01', 'is_published' => '1',
        ])->assertRedirect(route('admin.zmiany-2027.index'));

        $change = OfferDocumentChange::firstOrFail();
        $this->assertSame('document', $change->scope);
        $this->assertSame('institutions', $change->audience);
        $this->assertNull($change->state_2026);
        $this->assertSame('/storage/regulamin.pdf', $change->document_url);
        $this->assertSame(1, $change->sort_order);
        $this->assertSame(1, $change->quarterFromDate());

        $this->put(route('admin.zmiany-2027.update', $change), [
            'scope' => 'offer', 'change_type' => 'upgrade', 'audience' => 'individuals', 'title' => 'Kurs Excel', 'what_changed' => 'Dłuższy kurs.',
            'state_2026' => '2 dni', 'state_2027' => '3 dni', 'document_url' => '/storage/x.pdf',
        ])->assertRedirect();
        $change->refresh();
        $this->assertSame('3 dni', $change->state_2027);
        $this->assertNull($change->document_url);
        $this->assertFalse($change->is_published);

        $this->delete(route('admin.zmiany-2027.destroy', $change))->assertRedirect();
        $this->assertDatabaseCount('offer_document_changes', 0);
    }

    public function test_walidacja_odrzuca_zly_zakres_i_adres(): void
    {
        $this->actingAs($this->admin())->post(route('admin.zmiany-2027.store'), [
            'scope' => 'inne', 'change_type' => 'new', 'audience' => 'wszyscy', 'title' => '', 'what_changed' => 'x', 'document_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['scope', 'audience', 'title', 'document_url']);
    }

    public function test_osoba_bez_uprawnienia_nie_wchodzi_a_wylaczony_modul_blokuje_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_BIP_EDITOR]))
            ->get(route('admin.zmiany-2027.index'))->assertForbidden();

        $this->assertTrue(User::factory()->make(['role' => User::ROLE_COORDINATOR])->canAccessModule('changes2027'));
        $this->assertArrayHasKey('changes2027', SiteSetting::MODULES);
    }

    public function test_kolejnosc_strzalkami_i_po_przeciagnieciu(): void
    {
        $a = $this->change(['title' => 'A', 'sort_order' => 1]);
        $b = $this->change(['title' => 'B', 'sort_order' => 2]);
        $c = $this->change(['title' => 'C', 'sort_order' => 3]);

        $this->actingAs($this->admin())->post(route('admin.zmiany-2027.przesun', $c), ['direction' => 'up'])->assertRedirect();
        $this->assertSame(['A', 'C', 'B'], OfferDocumentChange::ordered()->pluck('title')->all());

        $this->postJson(route('admin.zmiany-2027.kolejnosc'), ['ids' => [$b->id, $a->id]])->assertOk();
        $this->assertSame(['B', 'A', 'C'], OfferDocumentChange::ordered()->pluck('title')->all());
    }

    public function test_blok_zapisuje_shortcode_a_strona_pokazuje_landing(): void
    {
        $this->assertArrayHasKey('changes2027', BlockTypeRegistry::forEditor());

        File::ensureDirectoryExists(public_path('storage-test'));
        file_put_contents(public_path('storage-test/regulamin-2027.pdf'), str_repeat('x', 340 * 1024));

        $this->change(['title' => 'Kurs Power Automate', 'state_2026' => '2 dni', 'state_2027' => '3 dni, w tym 1 online',
            'why_changed' => 'Więcej czasu na ćwiczenia.', 'effective_from' => '2027-03-01', 'is_highlighted' => true]);
        $this->change(['scope' => 'document', 'change_type' => 'update', 'audience' => 'institutions', 'title' => 'Regulamin szkoleń',
            'what_changed' => 'Nowe zasady rezygnacji.', 'document_url' => '/storage-test/regulamin-2027.pdf', 'quarter' => 2]);
        $this->change(['title' => 'Szkic', 'is_published' => false]);

        $saved = BlockRenderer::render([['type' => 'changes2027', 'attrs' => (new ChangesBlock)->defaults()]]);
        $this->assertMatchesRegularExpression('/\[zmiany-2027:[A-Za-z0-9_-]+\]/', $saved);

        $html = ShortcodeParser::render($saved);
        File::deleteDirectory(public_path('storage-test'));

        $this->assertStringContainsString('Co nowego wprowadzamy w 2027 r.?', $html);
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString('Pokazujemy 2 pozycje.', $html);
        $this->assertStringContainsString('Oferta szkoleniowa (1)', $html);
        $this->assertStringContainsString('Dokumenty (1)', $html);
        $this->assertStringContainsString('W 2027 roku: <strong>1 zmiana</strong> w ofercie szkoleniowej', preg_replace('/\s+/', ' ', $html));
        $this->assertStringContainsString('Ważne.', $html);
        $this->assertStringNotContainsString('content-changes-tile', $html);
        $this->assertStringContainsString('Było w 2026:', $html);
        $this->assertStringContainsString('3 dni, w tym 1 online', $html);
        $this->assertStringContainsString('Obowiązuje od <time datetime="2027-03-01">1 marca 2027</time>', $html);
        $this->assertStringContainsString('Pobierz Regulamin szkoleń (PDF, 340 KB)', preg_replace('/\s+/', ' ', $html));
        $this->assertStringContainsString('II kwartał 2027', $html);
        $this->assertStringContainsString('Kogo dotyczy', $html);
        $this->assertStringContainsString('>Instytucje i firmy</button>', $html);
        $this->assertStringContainsString('Dotyczy: instytucje i firmy', $html);
        $this->assertStringContainsString('Dotyczy: instytucje, firmy i osoby prywatne', $html);
        $this->assertStringContainsString('role="status" aria-live="polite"', $html);
        $this->assertStringNotContainsString('Szkic', $html);
        $this->assertStringNotContainsString('[zmiany-2027', $html);
        $this->assertDoesNotMatchRegularExpression('/<i class="[^"]*fa-[^"]*"(?![^>]*aria-hidden)/', $html);
    }

    public function test_pusty_modul_pokazuje_komunikat_a_zly_shortcode_nie_psuje_strony(): void
    {
        $html = ShortcodeParser::render('<p>[zmiany-2027:@@@]</p><p>[zmiany-2027:bad]</p>');

        $this->assertStringContainsString('Listę zmian na 2027 rok opublikujemy wkrótce.', $html);
        $this->assertStringContainsString('Co nowego wprowadzamy w 2027 r.?', $html);
    }

    public function test_zapis_zmiany_czysci_cache_danych(): void
    {
        $this->change(['title' => 'Pierwsza']);
        $this->assertSame(['Pierwsza'], OfferDocumentChange::forDisplay()->pluck('title')->all());

        $this->change(['title' => 'Druga', 'sort_order' => 5]);
        $this->assertSame(['Pierwsza', 'Druga'], OfferDocumentChange::forDisplay()->pluck('title')->all());

        OfferDocumentChange::where('title', 'Pierwsza')->first()->delete();
        $this->assertSame(['Druga'], OfferDocumentChange::forDisplay()->pluck('title')->all());
    }
}
