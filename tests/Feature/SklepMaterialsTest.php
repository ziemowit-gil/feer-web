<?php

namespace Tests\Feature;

use App\Models\EducationalMaterial;
use App\Models\SiteSetting;
use App\Models\SklepOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Materiały jako mały sklep: płatne pliki chronione, bezpłatne bez zmian, koszyk i filtr w bibliotece. */
class SklepMaterialsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
        SiteSetting::current()->update(['site_template' => 'feer']);
        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    private function material(string $title, ?int $price): EducationalMaterial
    {
        $m = EducationalMaterial::create([
            'title' => $title, 'description' => 'Opis '.$title, 'type' => 'pdf', 'is_published' => true,
            'target_group' => 'ogolny', 'price_grosze' => $price, 'currency' => 'PLN',
        ]);
        $m->addMedia(UploadedFile::fake()->createWithContent(Str::slug($title).'.pdf', '%PDF-1.4 test'))->toMediaCollection('file');
        $m->refresh()->syncFileDisk();

        return $m->refresh();
    }

    public function test_platny_plik_jest_prywatny_a_bezplatny_publiczny(): void
    {
        $free = $this->material('Darmowa karta', null);
        $paid = $this->material('Platny poradnik', 2900);

        $this->assertSame('local', $paid->getFirstMedia('file')->disk);
        $this->assertNotSame('local', $free->getFirstMedia('file')->disk);

        $this->get(route('materials.file', $paid))->assertRedirect(route('sklep.show', $paid));
    }

    public function test_biblioteka_pokazuje_cene_bezplatne_koszyk_i_filtr(): void
    {
        $this->material('Darmowa karta', null);
        $paid = $this->material('Platny poradnik', 2900);

        $html = $this->get(route('materials.index'))->assertOk()
            ->assertSee('Bezpłatny')->assertSee('29,00 PLN')
            ->assertSee('Kup za 29,00 PLN')->assertSee(route('sklep.cart.add', $paid), false)
            ->assertSee('name="dostep"', false)->assertSee('data-access="paid"', false)
            ->getContent();
        $this->assertStringNotContainsString($paid->getFirstMedia('file')->getUrl(), $html);

        $this->get(route('materials.index', ['dostep' => 'free']))->assertOk()->assertSee('value="free" checked', false);
    }

    public function test_plik_po_zakupie_tylko_z_oplaconego_zamowienia(): void
    {
        $paid = $this->material('Platny poradnik', 2900);
        $other = $this->material('Inny platny', 1500);

        $order = SklepOrder::create([
            'buyer_email' => 'kupujacy@example.com', 'session_id' => (string) Str::uuid(), 'status' => 'paid',
            'subtotal_grosze' => 2900, 'amount_grosze' => 2900, 'currency' => 'PLN', 'access_token' => Str::random(48),
        ]);
        $order->items()->create(['educational_material_id' => $paid->id, 'title' => $paid->title, 'unit_price_grosze' => 2900]);

        $this->get(route('sklep.download', $order->access_token))->assertOk()
            ->assertSee(route('sklep.download.file', [$order->access_token, $paid]), false);
        $this->get(route('sklep.download.file', [$order->access_token, $paid]))->assertOk();
        $this->get(route('sklep.download.file', [$order->access_token, $other]))->assertNotFound();

        $order->update(['status' => 'pending']);
        $this->get(route('sklep.download.file', [$order->access_token, $paid]))->assertNotFound();
    }

    public function test_panel_sklepu_pulpit_eksport_zwrot_i_filtr_materialow(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => \App\Models\User::ROLE_ADMIN]);
        $paid = $this->material('Platny poradnik', 2900);
        $this->material('Darmowa karta', null);
        $order = SklepOrder::create([
            'buyer_email' => 'kupujacy@example.com', 'session_id' => (string) Str::uuid(), 'status' => 'paid',
            'subtotal_grosze' => 2900, 'amount_grosze' => 2900, 'currency' => 'PLN', 'access_token' => Str::random(48),
        ]);
        $order->items()->create(['educational_material_id' => $paid->id, 'title' => $paid->title, 'unit_price_grosze' => 2900]);

        $this->actingAs($admin)->get(route('admin.sklep.dashboard'))->assertOk()
            ->assertSee('Sklep z materiałami')->assertSee('Przychód w tym miesiącu')->assertSee('29,00 PLN')
            ->assertSee('Najczęściej kupowane')->assertSee('data-shop-subnav', false)->assertSee('Opłacone, dostęp niewysłany');

        $csv = $this->get(route('admin.sklep.orders.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('kupujacy@example.com', $csv);
        $this->assertStringContainsString('Platny poradnik', $csv);

        $this->get(route('admin.materialy-edukacyjne.index', ['dostep' => 'paid']))->assertOk()
            ->assertSee('Platny poradnik')->assertDontSee('Darmowa karta')->assertSee('data-shop-subnav', false);

        $this->post(route('admin.sklep.orders.refund', $order))->assertRedirect();
        $this->assertSame('refunded', $order->fresh()->status);
        $this->get(route('sklep.download.file', [$order->access_token, $paid]))->assertNotFound();
    }
}
