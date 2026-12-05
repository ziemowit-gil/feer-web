<?php

namespace Tests\Feature;

use App\Models\EducationalMaterial;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Szablon „materialy” (podserwis materialy.feer.org.pl): biblioteka materiałów jako strona główna i „Kopiuj link”. */
class TemplateMaterialyTest extends TestCase
{
    use RefreshDatabase;

    private function useTemplate(string $template, array $extra = []): void
    {
        $reset = fn () => \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        $reset();
        SiteSetting::current()->forceFill(['site_template' => $template] + $extra)->save();
        $reset();
    }

    private function seedMaterials(): void
    {
        foreach (['Poradnik WCAG', 'Mini komiks Autyzm', 'Karta pracy'] as $i => $title) {
            EducationalMaterial::create(['title' => $title, 'description' => 'Opis ' . $title, 'type' => 'pdf', 'is_published' => true, 'target_group' => 'ogolny', 'order' => $i]);
        }
        EducationalMaterial::create(['title' => 'Webinar Office365', 'description' => 'Nagranie', 'type' => 'video', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'is_published' => true, 'target_group' => 'ogolny']);
        EducationalMaterial::create(['title' => 'Szkic materiału', 'description' => 'Szkic', 'type' => 'pdf', 'is_published' => false, 'target_group' => 'ogolny']);
    }

    public function test_szablon_jest_w_ustawieniach(): void
    {
        $this->assertArrayHasKey('materialy', SiteSetting::SITE_TEMPLATES);
        $this->assertArrayHasKey('materialy', SiteSetting::SITE_TEMPLATE_BRIEF);
    }

    public function test_strona_glowna_to_biblioteka_materialow(): void
    {
        $this->useTemplate('materialy', ['site_name' => 'Materiały FEER', 'tagline' => 'Biblioteka wiedzy']);
        $this->seedMaterials();

        $this->get('/')->assertOk()
            ->assertSee('class="mt mt-header"', false)->assertSee('class="mt mt-foot"', false)
            ->assertSee('mat-hero--home', false)->assertSee('<h1 id="mat-h1" class="mat-hero-title">Materiały FEER</h1>', false)
            ->assertSee('Biblioteka wiedzy')->assertSee('Najnowsze materiały')->assertSee('Znajdź materiał')
            ->assertSee('3</strong> pliki PDF', false)->assertSee('Przeglądaj wszystkie materiały')
            ->assertSee('Poradnik WCAG')->assertSee('Webinar Office365')->assertDontSee('Szkic materiału')
            ->assertSee('--color-brand: #1a5fe0', false);
    }

    public function test_filtry_dzialaja_na_stronie_glownej(): void
    {
        $this->useTemplate('materialy');
        $this->seedMaterials();

        $response = $this->get('/?q=komiks')->assertOk()->assertSee('Pasujące: 1 materiał z 4.');
        $this->assertStringContainsString('action="' . url('/') . '#lista"', $response->getContent());
    }

    public function test_karta_ma_przycisk_kopiuj_link_z_kotwica(): void
    {
        $this->useTemplate('materialy');
        $this->seedMaterials();
        $material = EducationalMaterial::where('title', 'Poradnik WCAG')->first();

        $this->get('/')->assertOk()
            ->assertSee('id="material-' . $material->id . '"', false)
            ->assertSee('data-copy-link="' . rtrim(url('/'), '/') . '#material-' . $material->id . '"', false)
            ->assertSee('Kopiuj link')->assertSee('do materiału Poradnik WCAG')
            ->assertSee('data-copy-status', false);
    }

    public function test_w_szablonie_feer_link_prowadzi_do_listy_materialow(): void
    {
        $this->useTemplate('feer');
        $this->seedMaterials();
        $material = EducationalMaterial::where('title', 'Poradnik WCAG')->first();

        $this->get(route('materials.index'))->assertOk()
            ->assertSee('data-copy-link="' . route('materials.index') . '#material-' . $material->id . '"', false)
            ->assertDontSee('Przeglądaj wszystkie materiały')->assertSee('<h1 id="mat-h1" class="mat-hero-title">Materiały edukacyjne</h1>', false);
    }

    public function test_materialy_przenosza_na_podserwis_gdy_istnieje(): void
    {
        $this->useTemplate('feer');
        $this->seedMaterials();
        $main = SiteSetting::current();
        $sub = $main->replicate(['domain', 'slug']);
        $sub->forceFill(['parent_site_id' => $main->id, 'site_template' => 'materialy', 'domain' => 'materialy.feer.test', 'slug' => 'biblioteka-materialow'])->save();

        $this->get('/materialy?q=komiks&typ=pdf')->assertStatus(301)->assertRedirect('https://materialy.feer.test/?q=komiks&typ=pdf');
        $this->get('/materialy')->assertRedirect('https://materialy.feer.test/');

        $material = EducationalMaterial::where('title', 'Poradnik WCAG')->first();
        $html = $this->get('http://materialy.feer.test/')->assertOk()->assertSee('mat-hero--home', false)->getContent();
        $this->assertStringContainsString('data-copy-link="http://materialy.feer.test#material-' . $material->id . '"', $html);
        $this->get('http://materialy.feer.test/materialy?q=x')->assertStatus(301)->assertRedirect('http://materialy.feer.test?q=x');
    }

    public function test_worker_z_kluczem_podmienia_host_a_bez_klucza_nie(): void
    {
        config(['forwarded.key' => 'tajny-klucz', 'forwarded.hosts' => ['materialy.feer.test']]);
        $this->useTemplate('feer');
        $this->seedMaterials();
        $main = SiteSetting::current();
        $main->replicate(['domain', 'slug'])->forceFill(['parent_site_id' => $main->id, 'site_template' => 'materialy', 'domain' => 'materialy.feer.test', 'slug' => 'biblioteka-materialow', 'site_name' => 'Materiały FEER'])->save();

        $this->withHeaders(['X-Forwarded-Host' => 'materialy.feer.test', 'X-Feer-Proxy-Key' => 'tajny-klucz'])
            ->get('/')->assertOk()->assertSee('<h1 id="mat-h1" class="mat-hero-title">Materiały FEER</h1>', false)
            ->assertSee('href="https://materialy.feer.test', false);

        $reset = fn () => \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        $reset();
        $this->withHeaders(['X-Forwarded-Host' => 'materialy.feer.test', 'X-Feer-Proxy-Key' => 'zly'])
            ->get('http://localhost/')->assertOk()->assertDontSee('<h1 id="mat-h1"', false);
        $reset();
        $this->withHeaders(['X-Forwarded-Host' => 'zly.example', 'X-Feer-Proxy-Key' => 'tajny-klucz'])
            ->get('http://localhost/')->assertOk()->assertDontSee('<h1 id="mat-h1"', false);
    }

    public function test_witryna_w_budowie_nie_przejmuje_materialow(): void
    {
        $this->useTemplate('feer');
        $this->seedMaterials();
        $main = SiteSetting::current();
        $main->replicate(['domain', 'slug'])->forceFill(['parent_site_id' => $main->id, 'site_template' => 'materialy', 'domain' => 'materialy.feer.test', 'slug' => 'biblioteka-materialow', 'under_construction' => true])->save();

        $this->get('/materialy')->assertOk()->assertSee('<h1 id="mat-h1" class="mat-hero-title">Materiały edukacyjne</h1>', false);
    }
}
