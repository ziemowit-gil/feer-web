<?php

namespace Tests\Feature;

use App\Models\BipDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Harmonogram publikacji BIP i archiwum zamiast usuwania. */
class BipScheduleArchiveTest extends TestCase
{
    use RefreshDatabase;

    private function doc(array $attrs = []): BipDocument
    {
        return BipDocument::create($attrs + ['title' => 'Uchwała 1/2026', 'slug' => 'uchwala-1', 'category' => 'official_docs', 'content' => '<p>Treść uchwały</p>', 'is_published' => true]);
    }

    public function test_scheduled_document_appears_only_after_its_time(): void
    {
        $this->doc(['published_at' => now()->addDay()]);

        $this->get('/bip')->assertOk()->assertDontSee('Uchwała 1/2026');
        $this->get('/bip/uchwala-1')->assertNotFound();

        $this->travel(2)->days();
        $this->get('/bip')->assertOk()->assertSee('Uchwała 1/2026');
        $this->get('/bip/uchwala-1')->assertOk();
    }

    public function test_admin_schedules_publication_in_form(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->post(route('admin.bip-dokumenty.store'), [
            'title' => 'Plan na 2027', 'category' => 'finance', 'content' => '<p>x</p>', 'is_published' => '1',
            'published_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $doc = BipDocument::where('title', 'Plan na 2027')->firstOrFail();
        $this->assertTrue($doc->isScheduled());
        $this->get(route('admin.bip-dokumenty.index'))->assertSee('Zaplanowany na');
    }

    public function test_delete_archives_instead_and_document_stays_public(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $doc = $this->doc();

        $this->actingAs($admin)->delete(route('admin.bip-dokumenty.destroy', $doc), ['archive_reason' => 'Uchwała uchylona'])->assertRedirect();
        $doc->refresh();
        $this->assertFalse($doc->trashed());
        $this->assertTrue($doc->isArchived());

        auth()->logout();
        // Na liście bieżących dokumentów już go nie ma (w „ostatnich zmianach” zostaje wpis o archiwizacji).
        $this->get('/bip')->assertOk()->assertViewHas('documents', fn ($groups) => $groups->flatten()->isEmpty());
        $this->get('/bip/archiwum')->assertOk()->assertSee('Uchwała 1/2026')->assertSee('Uchwała uchylona');
        $this->get('/bip/uchwala-1')->assertOk()->assertSee('Informacja archiwalna')->assertSee('Treść uchwały');
        $this->get('/bip/rejestr-zmian')->assertOk()->assertSee('Przeniesienie do archiwum: Uchwała uchylona');

        $this->actingAs($admin)->patch(route('admin.bip-dokumenty.z-archiwum', $doc))->assertRedirect();
        $this->assertFalse($doc->fresh()->isArchived());
    }

    public function test_planned_archiving_moves_document_later(): void
    {
        $this->doc(['archived_at' => now()->addDays(3), 'archive_reason' => 'Koniec kadencji']);
        $this->get('/bip')->assertSee('Uchwała 1/2026');

        $this->travel(4)->days();
        $this->get('/bip')->assertViewHas('documents', fn ($groups) => $groups->flatten()->isEmpty());
        $this->get('/bip/archiwum')->assertSee('Uchwała 1/2026');
    }
}
