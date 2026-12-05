<?php

namespace Tests\Feature;

use App\Models\EducationalMaterial;
use App\Models\User;
use App\Support\PdfThumbnail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Miniaturka PDF materiału: powstaje przy wgraniu pliku (serwer albo obraz z przeglądarki),
 * odświeża się na żądanie i przy zmianie pliku, znika po zmianie na nagranie, a karta na /materialy ją pokazuje.
 */
class MaterialPdfThumbnailTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_1PX = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function pdf(string $name = 'plik.pdf'): UploadedFile
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 280] /Contents 4 0 R >>',
            "<< /Length 31 >>\nstream\n0 0 1 rg 20 20 160 240 re f\nendstream",
        ];
        $body = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $obj) {
            $offsets[] = strlen($body);
            $body .= ($i + 1)." 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($body);
        $body .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $body .= sprintf("%010d 00000 n \n", $o);
        }
        $body .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($name, $body);
    }

    private function serverCanRender(): bool
    {
        $file = $this->pdf();
        $path = PdfThumbnail::generate($file->getRealPath());

        return $path !== null && @unlink($path);
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'title' => 'Poradnik', 'description' => 'Opis', 'target_group' => 'ogolny', 'type' => 'pdf', 'is_published' => '1',
        ], $extra);
    }

    public function test_upload_uses_browser_thumbnail_when_server_cannot_render(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->post(route('admin.materialy-edukacyjne.store'), $this->payload([
                'file' => UploadedFile::fake()->createWithContent('zly.pdf', "%PDF-1.4\nuszkodzony"),
                'thumbnail_data' => self::PNG_1PX,
            ]))->assertRedirect();

        $material = EducationalMaterial::first();
        $this->assertNotNull($material->thumbnailUrl());

        $this->get(route('materials.index'))->assertOk()->assertSee($material->thumbnailUrl(), false);
    }

    public function test_server_renders_thumbnail_on_upload_and_refreshes_it(): void
    {
        if (! $this->serverCanRender()) {
            $this->markTestSkipped('Brak pdftoppm i Imagick z PDF.');
        }

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->post(route('admin.materialy-edukacyjne.store'), $this->payload(['file' => $this->pdf()]));

        $material = EducationalMaterial::first();
        $first = $material->getFirstMedia('thumbnail');
        $this->assertNotNull($first);
        $this->assertSame('image/jpeg', $first->mime_type);

        $this->put(route('admin.materialy-edukacyjne.update', $material), $this->payload(['refresh_thumbnail' => '1']));
        $second = $material->fresh()->getFirstMedia('thumbnail');
        $this->assertNotSame($first->id, $second->id);

        $this->put(route('admin.materialy-edukacyjne.update', $material), $this->payload(['file' => $this->pdf('nowy.pdf')]));
        $this->assertNotSame($second->id, $material->fresh()->getFirstMedia('thumbnail')->id);

        $this->put(route('admin.materialy-edukacyjne.update', $material), $this->payload(['type' => 'video', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']));
        $this->assertNull($material->fresh()->getFirstMedia('thumbnail'));
    }

    public function test_command_creates_missing_thumbnails(): void
    {
        if (! $this->serverCanRender()) {
            $this->markTestSkipped('Brak pdftoppm i Imagick z PDF.');
        }

        $material = EducationalMaterial::create($this->payload(['is_published' => true]));
        $material->addMedia($this->pdf())->toMediaCollection('file');

        $this->artisan('materials:pdf-thumbnails')->assertSuccessful();
        $this->assertNotNull($material->fresh()->getFirstMedia('thumbnail'));
    }

    public function test_rejects_non_image_data_url(): void
    {
        $this->assertNull(PdfThumbnail::fromDataUrl('data:image/png;base64,'.base64_encode('<?php echo 1;')));
        $this->assertNull(PdfThumbnail::fromDataUrl('javascript:alert(1)'));
    }
}
