<?php

namespace Tests\Feature;

use App\Models\BipDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Bip\Models\BipCategory;
use Modules\Bip\Support\BipRoles;
use Modules\Bip\Support\SubjectMenu;
use Tests\TestCase;

/** Role BIP, redaktorzy przypisani do działów i obieg akceptacji przed publikacją. */
class BipWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $editor;

    private User $approver;

    protected function setUp(): void
    {
        parent::setUp();
        SubjectMenu::ensureDefaults();
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Admin']);
        $this->editor = User::factory()->create(['role' => User::ROLE_BIP_EDITOR, 'name' => 'Ewa Wprowadzająca']);
        $this->approver = User::factory()->create(['role' => User::ROLE_BIP_EDITOR_PLUS, 'name' => 'Jan Zatwierdzający']);
    }

    private function cat(string $key): BipCategory
    {
        return BipCategory::where('key', $key)->firstOrFail();
    }

    public function test_roles(): void
    {
        $this->assertSame(BipRoles::ADMIN, BipRoles::role($this->admin));
        $this->assertSame(BipRoles::APPROVER, BipRoles::role($this->approver));
        $this->assertSame(BipRoles::EDITOR, BipRoles::role($this->editor));
    }

    public function test_editor_submits_and_approver_publishes(): void
    {
        $this->actingAs($this->editor)->post(route('admin.bip-dokumenty.store'), [
            'title' => 'Regulamin', 'bip_category_id' => $this->cat('operations')->id, 'content' => '<p>v1</p>', 'is_published' => '1',
        ])->assertRedirect()->assertSessionHas('status', fn ($s) => str_contains($s, 'Czeka na zatwierdzenie'));

        $doc = BipDocument::where('title', 'Regulamin')->firstOrFail();
        $this->assertFalse($doc->is_published);
        $this->assertTrue($doc->pending_approval);
        $this->get('/bip/'.$doc->slug)->assertNotFound();

        // Wprowadzający nie publikuje przełącznikiem ani nie zatwierdza.
        $this->patch(route('admin.bip-dokumenty.widocznosc', $doc))->assertForbidden();
        $this->get(route('admin.bip-akceptacja.index'))->assertForbidden();

        $this->actingAs($this->approver)->get(route('admin.bip-akceptacja.index'))->assertOk()->assertSee('Regulamin')->assertSee('Ewa Wprowadzająca');
        $this->post(route('admin.bip-akceptacja.approve', $doc))->assertRedirect();

        $doc->refresh();
        $this->assertTrue($doc->is_published);
        $this->assertSame($this->approver->id, $doc->approved_by);
        auth()->logout();
        $this->get('/bip/'.$doc->slug)->assertOk()->assertSee('Zatwierdził(a)')->assertSee('Jan Zatwierdzający');
    }

    public function test_change_of_published_document_waits_for_approval(): void
    {
        $doc = BipDocument::create(['title' => 'Statut', 'slug' => 'statut', 'category' => 'subject_status', 'bip_category_id' => $this->cat('subject_status')->id, 'content' => '<p>Stara treść</p>', 'is_published' => true]);

        $this->actingAs($this->editor)->put(route('admin.bip-dokumenty.update', $doc), [
            'title' => 'Statut', 'bip_category_id' => $this->cat('subject_status')->id, 'content' => '<p>Nowa treść</p>', 'is_published' => '1', 'change_reason' => 'Nowy statut',
        ])->assertRedirect()->assertSessionHas('status', fn ($s) => str_contains($s, 'zgłoszono do zatwierdzenia'));

        auth()->logout();
        $this->get('/bip/statut')->assertOk()->assertSee('Stara treść')->assertDontSee('Nowa treść');
        $this->get('/bip/rejestr-zmian')->assertDontSee('Zgłoszenie zmiany');

        $this->actingAs($this->approver)->post(route('admin.bip-akceptacja.approve', $doc))->assertRedirect();
        auth()->logout();
        $this->get('/bip/statut')->assertOk()->assertSee('Nowa treść');
        $this->get('/bip/statut/wersje')->assertSee('Nowy statut — zatwierdził(a) Jan Zatwierdzający');
    }

    public function test_reject_with_reason(): void
    {
        $this->actingAs($this->editor)->post(route('admin.bip-dokumenty.store'), [
            'title' => 'Projekt', 'bip_category_id' => $this->cat('other')->id, 'content' => '<p>x</p>', 'is_published' => '1',
        ]);
        $doc = BipDocument::where('title', 'Projekt')->firstOrFail();

        $this->actingAs($this->approver)->post(route('admin.bip-akceptacja.reject', $doc), ['reason' => 'Brak podpisu'])->assertRedirect();
        $doc->refresh();
        $this->assertFalse($doc->pending_approval);
        $this->assertFalse($doc->is_published);

        $this->actingAs($this->editor)->get(route('admin.bip-dokumenty.edit', $doc))->assertSee('Brak podpisu');
    }

    public function test_editor_assigned_to_department_works_only_there(): void
    {
        $this->actingAs($this->admin)->get(route('admin.bip-redaktorzy.index'))->assertOk()->assertSee('Ewa Wprowadzająca')->assertSee('Redaktor wprowadzający');
        $this->put(route('admin.bip-redaktorzy.update', $this->editor), ['categories' => [$this->cat('procurement')->id]])->assertRedirect();
        $this->assertDatabaseHas('activity_log', ['log_name' => 'permissions', 'event' => 'bip_categories', 'subject_id' => $this->editor->id]);

        $own = BipDocument::create(['title' => 'Przetarg', 'slug' => 'przetarg', 'category' => 'procurement', 'bip_category_id' => $this->cat('procurement')->id, 'content' => '<p>x</p>', 'is_published' => false]);
        $other = BipDocument::create(['title' => 'Statut', 'slug' => 'statut', 'category' => 'subject_status', 'bip_category_id' => $this->cat('subject_status')->id, 'content' => '<p>x</p>', 'is_published' => false]);

        $this->actingAs($this->editor)->get(route('admin.bip-dokumenty.index'))->assertSee('Przetarg')->assertDontSee('>Statut<', false);
        $this->get(route('admin.bip-dokumenty.edit', $own))->assertOk();
        $this->get(route('admin.bip-dokumenty.edit', $other))->assertForbidden();

        $this->post(route('admin.bip-dokumenty.store'), ['title' => 'Nie tu', 'bip_category_id' => $this->cat('finance')->id, 'content' => '<p>x</p>'])
            ->assertSessionHasErrors('bip_category_id');
    }
}
