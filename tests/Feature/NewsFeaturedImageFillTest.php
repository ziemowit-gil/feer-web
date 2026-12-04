<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Lista /aktualnosci w szablonie FEER: zdjęcie wyróżnionej aktualności wypełnia całą swoją część paska (bez szarych pasów). */
class NewsFeaturedImageFillTest extends TestCase
{
    use RefreshDatabase;

    private function feerTemplate(): void
    {
        $reset = \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class);
        $reset();
        SiteSetting::current()->update(['site_template' => 'feer']);
        $reset();
    }

    public function test_zdjecie_wyroznionej_aktualnosci_wypelnia_pasek(): void
    {
        $this->feerTemplate();
        $news = News::create(['title' => 'Wyróżniona', 'slug' => 'wyrozniona', 'is_published' => true, 'published_at' => now()->subHour(), 'excerpt' => 'Zajawka.']);
        $news->addMedia(UploadedFile::fake()->image('foto.jpg', 1200, 800))->toMediaCollection('image');
        News::create(['title' => 'Starsza', 'slug' => 'starsza', 'is_published' => true, 'published_at' => now()->subDays(2)]);

        $html = $this->get('/aktualnosci')->assertOk()->getContent();

        // ramka co najmniej 16:10, rozciągana do wysokości treści; zdjęcie przycięte do ramki zamiast pomniejszone
        $this->assertStringContainsString('style="aspect-ratio:16/10;align-self:stretch"', $html);
        $this->assertMatchesRegularExpression('#<img src="[^"]+" alt="" class="absolute inset-0 h-full w-full object-cover" style="[^"]*object-fit:cover#', $html);
        $this->assertStringContainsString('class="min-w-0" style="align-self:center"', $html);
    }
}
