<?php

namespace Tests\Feature;

use App\Models\EducationalMaterial;
use App\Models\User;
use App\Support\ShortcodeParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Okienka materiałów [okienka:seria]: przed dniem odsłonięcia (Europe/Warsaw) brak tytułu, opisu i linku,
 * plik daje 404, a materiał nie pojawia się na /materialy; od tego dnia wszystko jest dostępne.
 */
class MaterialWindowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        // 12 grudnia, 0:30 w Warszawie (w UTC jeszcze 11 grudnia).
        Carbon::setTestNow(Carbon::parse('2026-12-11 23:30:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function window(int $day, string $title): EducationalMaterial
    {
        $m = EducationalMaterial::create([
            'title' => 'Kalendarz adwentowy: '.$title,
            'description' => 'Opis karty '.$title,
            'target_group' => 'nauczyciele',
            'type' => 'pdf',
            'is_published' => true,
            'visible_from' => sprintf('2026-12-%02d', $day),
            'window_series' => 'adwent-2026',
        ]);
        $m->addMedia(UploadedFile::fake()->createWithContent("karta-{$day}.pdf", '%PDF-1.4 test'))->toMediaCollection('file');
        $m->refresh()->syncFileDisk();

        return $m->refresh();
    }

    public function test_windows_open_by_warsaw_date_and_lock_files_server_side(): void
    {
        $open = $this->window(6, 'Podstawowe zasady');
        $today = $this->window(12, 'Zespół Tourette');
        $locked = $this->window(13, 'Odmienny wygląd');

        $this->assertSame('local', $locked->getFirstMedia('file')->disk);

        $html = ShortcodeParser::render('<p>[okienka:adwent-2026]</p>');

        $this->assertStringContainsString('Podstawowe zasady', $html);
        $this->assertStringNotContainsString('Kalendarz adwentowy: Podstawowe', $html);
        $this->assertStringContainsString('aria-current="date"', $html);
        $this->assertStringContainsString(route('materials.file', $today), $html);
        $this->assertStringNotContainsString('Odmienny wygląd', $html);
        $this->assertStringNotContainsString('Opis karty Odmienny', $html);
        $this->assertStringNotContainsString(route('materials.file', $locked), $html);
        $this->assertStringContainsString('Okienko otworzy się 13 grudnia.', $html);

        $this->get(route('materials.file', $open))->assertOk();
        $this->get(route('materials.file', $locked))->assertNotFound();

        $this->get(route('materials.index'))->assertOk()->assertDontSee('Odmienny wygląd');

        Carbon::setTestNow(Carbon::parse('2026-12-13 08:00:00', 'Europe/Warsaw'));
        $this->get(route('materials.file', $locked))->assertOk();
        $this->assertStringContainsString('Odmienny wygląd', ShortcodeParser::render('[okienka:adwent-2026]'));
    }

    public function test_admin_saves_reveal_date_and_clearing_it_moves_file_to_public_disk(): void
    {
        $m = $this->window(20, 'Trudności w uczeniu się');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->put(route('admin.materialy-edukacyjne.update', $m), [
            'title' => $m->title, 'description' => $m->description, 'target_group' => 'nauczyciele', 'type' => 'pdf',
            'is_published' => '1', 'visible_from' => '', 'window_series' => 'Zła Seria',
        ])->assertSessionHasErrors('window_series');

        $this->actingAs($admin)->put(route('admin.materialy-edukacyjne.update', $m), [
            'title' => $m->title, 'description' => $m->description, 'target_group' => 'nauczyciele', 'type' => 'pdf',
            'is_published' => '1', 'visible_from' => '', 'window_series' => '',
        ])->assertRedirect();

        $m->refresh();
        $this->assertNull($m->visible_from);
        $this->assertSame('public', $m->getFirstMedia('file')->disk);
        $this->assertTrue($m->isVisible());
    }
}
