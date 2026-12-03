<?php

namespace Tests\Feature;

use App\Models\BipDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Bip\Models\BipCategory;
use Modules\Bip\Support\AttachmentText;
use Modules\Bip\Support\SubjectMenu;
use Tests\TestCase;
use ZipArchive;

/** Załączniki BIP z metadanymi i wyszukiwarka pełnotekstowa (także w PDF i DOCX) z filtrami. */
class BipAttachmentsSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function search(array $params): string
    {
        return '/bip/szukaj?'.http_build_query($params);
    }

    private function docx(string $text): string
    {
        $path = tempnam(sys_get_temp_dir(), 'bipdocx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.htmlspecialchars($text).'</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        return (string) file_get_contents($path);
    }

    private function pdf(string $text): string
    {
        $stream = "BT /F1 12 Tf 72 720 Td ({$text}) Tj ET";
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            "<< /Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $i => $obj) {
            $offsets[] = strlen($out);
            $out .= ($i + 1)." 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }

        return $out."trailer\n<< /Size ".(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    public function test_text_is_extracted_from_pdf_and_docx(): void
    {
        $pdf = tempnam(sys_get_temp_dir(), 'bippdf');
        file_put_contents($pdf, $this->pdf('Sprawozdanie zawiera kangura'));
        $this->assertStringContainsString('kangura', AttachmentText::extract($pdf, 'pdf'));

        config(['bip-module.pdftotext' => false]); // bez poppler-utils: odczyt w PHP
        $this->assertStringContainsString('kangura', AttachmentText::extract($pdf, 'pdf'));

        $docx = tempnam(sys_get_temp_dir(), 'bipdocx');
        file_put_contents($docx, $this->docx('Regulamin naboru wolontariuszy'));
        $this->assertStringContainsString('naboru wolontariuszy', AttachmentText::extract($docx, 'docx'));
    }

    public function test_upload_stores_metadata_and_search_finds_attachment_text(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        SubjectMenu::ensureDefaults();
        $finance = BipCategory::where('key', 'finance')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.bip-dokumenty.store'), [
            'title' => 'Sprawozdanie 2025', 'bip_category_id' => $finance->id, 'content' => '<p>Sprawozdanie roczne.</p>', 'is_published' => '1',
            'file_author' => 'Biuro rachunkowe', 'file_produced_at' => '2026-03-31',
            'files' => [
                UploadedFile::fake()->createWithContent('bilans.docx', $this->docx('Bilans wykazuje nadwyżkę budżetową')),
                UploadedFile::fake()->createWithContent('skan.pdf', "%PDF-1.4\n%%EOF"),
            ],
        ])->assertRedirect();

        $doc = BipDocument::where('title', 'Sprawozdanie 2025')->firstOrFail();
        $docx = $doc->getMedia('files')->firstWhere('file_name', 'bilans.docx');
        $this->assertSame('Biuro rachunkowe', $docx->getCustomProperty('author'));
        $this->assertSame('2026-03-31', $docx->getCustomProperty('produced_at'));
        $this->assertTrue((bool) $doc->getMedia('files')->firstWhere('file_name', 'skan.pdf')->getCustomProperty('scan'));
        $this->assertStringContainsString('nadwyżkę', $doc->fresh()->attachments_text);

        auth()->logout();
        $this->get('/bip/'.$doc->slug)->assertOk()
            ->assertSee('Format: Word (DOCX)')
            ->assertSee('Autor: Biuro rachunkowe')
            ->assertSee('31 marca 2026')
            ->assertSee('skanem bez warstwy tekstowej');

        $this->get($this->search(['q' => 'nadwyżkę budżetową']))->assertOk()
            ->assertSee('Wyniki: 1')->assertSee('Sprawozdanie 2025')
            ->assertSee('Znaleziono w: załącznik')
            ->assertSee('<mark>nadwyżkę</mark>', false);

        // Filtry: dział i data.
        $this->get($this->search(['q' => 'nadwyżkę', 'dzial' => $finance->id]))->assertSee('Wyniki: 1');
        $other = BipCategory::where('key', 'registers')->firstOrFail();
        $this->get($this->search(['q' => 'nadwyżkę', 'dzial' => $other->id]))->assertSee('Brak wyników');
        $this->get($this->search(['q' => 'nadwyżkę', 'od' => now()->addDay()->toDateString()]))->assertSee('Brak wyników');
        $this->get($this->search(['q' => 'nadwyżkę', 'do' => now()->toDateString()]))->assertSee('Wyniki: 1');

        // Szybkie wyszukiwanie na stronie głównej BIP też widzi tekst załączników.
        $this->get('/bip?'.http_build_query(['q' => 'nadwyżkę']))->assertOk()->assertSee('Sprawozdanie 2025');
    }

    public function test_search_skips_archive_unless_asked(): void
    {
        BipDocument::create(['title' => 'Stary regulamin', 'slug' => 'stary', 'category' => 'other', 'content' => '<p>regulamin wycieczek</p>', 'is_published' => true, 'archived_at' => now()->subDay()]);

        $this->get('/bip/szukaj?q=wycieczek')->assertSee('Brak wyników');
        $this->get('/bip/szukaj?q=wycieczek&archiwum=1')->assertSee('Wyniki: 1')->assertSee('archiwalne');
    }
}
