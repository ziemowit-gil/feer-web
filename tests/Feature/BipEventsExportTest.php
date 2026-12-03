<?php

namespace Tests\Feature;

use App\Models\BipDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use ZipArchive;

/** Dziennik zdarzeń BIP, eksport całego BIP (XML/HTML) i kanał RSS. */
class BipEventsExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_log_shows_logins_failures_edits_and_permission_changes(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'email' => 'admin@example.test']);
        event(new \Illuminate\Auth\Events\Failed('web', null, ['email' => 'intruz@example.test']));
        event(new \Illuminate\Auth\Events\Login('web', $admin, false));
        $this->actingAs($admin);
        BipDocument::create(['title' => 'Statut', 'slug' => 'statut', 'category' => 'subject_status', 'content' => '<p>x</p>', 'is_published' => true]);
        $editor = User::factory()->create(['role' => User::ROLE_BIP_EDITOR]);
        $editor->update(['role' => User::ROLE_BIP_EDITOR_PLUS]);

        $this->get(route('admin.bip-dziennik.index'))->assertOk()
            ->assertSee('Nieudane logowanie')->assertSee('intruz@example.test')
            ->assertSee('Logowanie')
            ->assertSee('Dokument BIP: Statut')
            ->assertSee('bip_editor_plus');

        $this->get(route('admin.bip-dziennik.index', ['typ' => 'nieudane']))->assertOk()
            ->assertSee('intruz@example.test')->assertDontSee('Dokument BIP: Statut');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_BIP_EDITOR_PLUS]))
            ->get(route('admin.bip-dziennik.index'))->assertForbidden();
    }

    public function test_export_zip_contains_xml_html_versions_and_archive(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Anna']);
        $this->actingAs($admin);
        $doc = BipDocument::create(['title' => 'Statut', 'slug' => 'statut', 'category' => 'subject_status', 'content' => '<p>v1</p>', 'is_published' => true]);
        $doc->revisionReason = 'Nowelizacja';
        $doc->update(['content' => '<p>v2</p>']);
        BipDocument::create(['title' => 'Stary regulamin', 'slug' => 'stary', 'category' => 'other', 'content' => '<p>a</p>', 'is_published' => true, 'archived_at' => now()->subDay()]);

        $path = sys_get_temp_dir().'/bip-test-'.uniqid().'.zip';
        $this->artisan('bip:export', ['path' => $path])->assertSuccessful();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $xml = $zip->getFromName('bip.xml');
        $this->assertNotFalse($zip->getFromName('html/index.html'));
        $this->assertStringContainsString('Nowelizacja', (string) $zip->getFromName('html/statut.html'));
        $zip->close();
        @unlink($path);

        $parsed = simplexml_load_string($xml);
        $this->assertNotFalse($parsed);
        $statut = $parsed->xpath('//dokument[tytul="Statut"]')[0];
        $this->assertSame('opublikowany', (string) $statut['status']);
        $this->assertCount(2, $statut->wersje->wersja);
        $this->assertSame('Nowelizacja', (string) $statut->wersje->wersja[1]['powod']);
        $this->assertSame('Anna', (string) $statut->metryczka->wprowadzil);
        $this->assertSame('archiwalny', (string) $parsed->xpath('//dokument[tytul="Stary regulamin"]')[0]['status']);

        $this->get(route('admin.bip-eksport.index'))->assertOk()->assertSee('Pobierz eksport BIP');
        $this->post(route('admin.bip-eksport.download'))->assertOk()->assertDownload('bip-'.now()->format('Y-m-d').'.zip');
    }

    public function test_rss_feed_lists_published_documents(): void
    {
        BipDocument::create(['title' => 'Statut', 'slug' => 'statut', 'category' => 'subject_status', 'content' => '<p>x</p>', 'is_published' => true]);
        BipDocument::create(['title' => 'Ukryty', 'slug' => 'ukryty', 'category' => 'other', 'content' => '<p>x</p>', 'is_published' => false]);

        $this->get('/bip/rss.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->assertSee('<title>Statut</title>', false)
            ->assertDontSee('Ukryty');
    }
}
