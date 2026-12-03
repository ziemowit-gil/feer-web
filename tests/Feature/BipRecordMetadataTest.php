<?php

namespace Tests\Feature;

use App\Models\BipDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Metryczka informacji BIP i publiczny rejestr wersji z powodem zmiany. */
class BipRecordMetadataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Anna Redaktor']);
    }

    private function storeDocument(): BipDocument
    {
        $this->actingAs($this->admin)->post(route('admin.bip-dokumenty.store'), [
            'title' => 'Statut fundacji', 'category' => 'subject_status', 'content' => '<p>Wersja pierwsza</p>',
            'is_published' => '1', 'author_name' => 'Zarząd Fundacji', 'produced_at' => '2026-11-20T10:15',
        ])->assertRedirect(route('admin.bip-dokumenty.index'));

        return BipDocument::where('title', 'Statut fundacji')->firstOrFail();
    }

    public function test_metryczka_shows_producer_entering_person_and_times(): void
    {
        $doc = $this->storeDocument();
        $this->assertSame('Zarząd Fundacji', $doc->author_name);
        $this->assertSame('2026-11-20 10:15', $doc->produced_at->format('Y-m-d H:i'));

        auth()->logout();
        $this->get('/bip/'.$doc->slug)->assertOk()
            ->assertSee('Metryczka informacji')
            ->assertSee('Podmiot udostępniający')
            ->assertSee('Zarząd Fundacji')
            ->assertSee('Anna Redaktor')
            ->assertSee('20 listopada 2026, godz. 10:15')
            ->assertSee('rejestr wersji z powodami zmian');
    }

    public function test_update_requires_reason_and_keeps_versions_publicly(): void
    {
        $doc = $this->storeDocument();

        $this->put(route('admin.bip-dokumenty.update', $doc), [
            'title' => 'Statut fundacji', 'category' => 'subject_status', 'content' => '<p>Wersja druga</p>', 'is_published' => '1',
        ])->assertSessionHasErrors('change_reason');

        $this->put(route('admin.bip-dokumenty.update', $doc), [
            'title' => 'Statut fundacji', 'category' => 'subject_status', 'content' => '<p>Wersja druga</p>', 'is_published' => '1',
            'change_reason' => 'Zmiana statutu uchwałą nr 5/2026',
        ])->assertRedirect();

        $this->assertSame(2, $doc->revisions()->count());
        $first = $doc->revisions()->reorder()->orderBy('id')->first();

        auth()->logout();
        $this->get('/bip/'.$doc->slug.'/wersje')->assertOk()
            ->assertSee('Wersja 2')->assertSee('Wersja 1')
            ->assertSee('Zmiana statutu uchwałą nr 5/2026')
            ->assertSee('Pierwsza wersja informacji')
            ->assertSee('Anna Redaktor');

        $this->get('/bip/'.$doc->slug.'/wersje/'.$first->id)->assertOk()
            ->assertSee('Wersja archiwalna 1')
            ->assertSee('Wersja pierwsza')
            ->assertDontSee('Wersja druga');

        $this->get('/bip/rejestr-zmian')->assertOk()->assertSee('Zmiana statutu uchwałą nr 5/2026');
    }

    public function test_bip_versions_are_never_trimmed(): void
    {
        $doc = BipDocument::create(['title' => 'Rejestr', 'slug' => 'rejestr', 'category' => 'registers', 'content' => '<p>0</p>', 'is_published' => true]);
        for ($i = 1; $i <= 32; $i++) {
            $doc->update(['content' => "<p>{$i}</p>"]);
        }
        $this->assertSame(33, $doc->revisions()->count());
    }

    public function test_versions_of_unpublished_document_are_hidden(): void
    {
        $doc = BipDocument::create(['title' => 'Szkic', 'slug' => 'szkic', 'category' => 'other', 'content' => '<p>x</p>', 'is_published' => false]);
        $this->get('/bip/szkic/wersje')->assertNotFound();
    }
}
