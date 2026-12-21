<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\SiteIcon;
use Database\Seeders\FeerSiteIconSeeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Ikona strony (Ustawienia → Ogólne → Ikona strony): każda witryna ma własną, witryna w sieci dziedziczy ikonę
 * witryny głównej, a instalacja bez ikony nie odsyła do żadnych plików ikon.
 */
class SiteIconTest extends TestCase
{
    use RefreshDatabase;

    private string $mediaRoot;

    protected function setUp(): void
    {
        parent::setUp();
        // Dysk mediów w katalogu tymczasowym przez konfigurację, nie Storage::fake(): ResolveCurrentSite przy witrynie
        // z własną domeną odtwarza dysk „public” z konfiguracji (forgetDisk), a podróbka by wtedy znikła.
        $this->mediaRoot = sys_get_temp_dir().'/site-icon-test-'.uniqid();
        config(['filesystems.disks.public.root' => $this->mediaRoot]);
        Storage::forgetDisk('public');
        $this->forgetCachedSite();
        Page::create(['title' => 'Start', 'slug' => 'start', 'type' => 'standard', 'is_published' => true]);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->mediaRoot);
        parent::tearDown();
    }

    private function forgetCachedSite(): void
    {
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function saveIcons(array $fields): \Illuminate\Testing\TestResponse
    {
        $response = $this->actingAs($this->admin())->put(route('admin.ustawienia.update'), [
            '_redirect_tab' => 'general',
            '_section_fields' => array_keys($fields),
        ] + $fields);
        $this->forgetCachedSite();

        return $response;
    }

    /** Kwadratowy PNG w jednym kolorze (podróbki z UploadedFile::fake()->image() są wszystkie czarne). */
    private function solidPng(string $name, int $size, int $rgb): UploadedFile
    {
        $image = imagecreatetruecolor($size, $size);
        imagefill($image, 0, 0, $rgb);
        ob_start();
        imagepng($image);

        return UploadedFile::fake()->createWithContent($name, (string) ob_get_clean());
    }

    private function icoFrames(string $ico): array
    {
        $this->assertSame("\0\0\1\0", substr($ico, 0, 4), 'nagłówek pliku .ico');
        $frames = [];
        for ($i = 0, $count = unpack('v', substr($ico, 4, 2))[1]; $i < $count; $i++) {
            $entry = unpack('Cw/Ch/Ccolors/Creserved/vplanes/vbits/Vlength/Voffset', substr($ico, 6 + 16 * $i, 16));
            $png = substr($ico, $entry['offset'], $entry['length']);
            $this->assertSame([$entry['w'], $entry['w']], array_slice(getimagesizefromstring($png), 0, 2));
            $frames[] = $entry['w'];
        }

        return $frames;
    }

    private function assertPng(string $url, int $size): string
    {
        $png = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->getContent();
        $this->assertSame([$size, $size, IMAGETYPE_PNG], array_slice(getimagesizefromstring($png), 0, 3), $url);

        return $png;
    }

    public function test_site_without_icon_points_to_no_icon_files(): void
    {
        $html = $this->get('/start')->assertOk()->getContent();
        $this->assertStringNotContainsString('rel="icon"', $html);
        $this->assertStringNotContainsString('apple-touch-icon', $html);
        $this->assertStringNotContainsString('pwa-icon', $html);

        foreach (['/img/favicon.ico', '/favicon.ico', '/apple-touch-icon.png', '/img/pwa-icon-192.png', '/img/pwa-icon-512.png'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get('/manifest.webmanifest')->assertOk()->assertJsonMissingPath('icons');
        $this->assertFileDoesNotExist(public_path('favicon.ico'), 'pusty public/favicon.ico zasłaniałby ikonę witryny');
    }

    public function test_uploaded_icon_gives_favicon_apple_touch_and_app_icons(): void
    {
        $this->saveIcons(['site_icon' => UploadedFile::fake()->image('ikona.png', 600, 600)])->assertSessionHasNoErrors();

        $icon = SiteIcon::for(SiteSetting::current());
        $this->assertNotNull($icon);
        $v = $icon->version();

        $html = $this->get('/start')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="icon" href="'.route('site-icon.favicon', ['v' => $v]).'">', $html);
        $this->assertStringContainsString('/img/favicon.ico?v='.$v.'"', $html, 'link omija /favicon.ico, który LiteSpeed obsługuje sam');
        $this->assertStringContainsString('<link rel="apple-touch-icon" href="'.route('site-icon.apple', ['v' => $v]).'">', $html);
        $this->assertStringNotContainsString('href="/img/pwa-icon-192.png"', $html);

        $ico = $this->get('/img/favicon.ico')->assertOk()->assertHeader('Content-Type', 'image/x-icon')
            ->assertHeader('Cache-Control', 'max-age=86400, public')->assertCookieMissing('laravel-session')->getContent();
        $this->assertSame([16, 32, 48], $this->icoFrames($ico));
        $this->assertSame($ico, $this->get('/favicon.ico')->assertOk()->assertHeader('Content-Type', 'image/x-icon')->getContent());
        $this->assertPng('/apple-touch-icon.png', 180);
        $this->assertPng('/img/pwa-icon-192.png', 192);
        $this->assertPng('/img/pwa-icon-512.png', 512);
        $this->get('/img/pwa-icon-64.png')->assertNotFound();

        $this->get('/manifest.webmanifest')->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('icons.0', ['src' => route('site-icon.app', ['size' => 192, 'v' => $v]), 'sizes' => '192x192', 'type' => 'image/png'])
            ->assertJsonPath('icons.1.sizes', '512x512');

        $this->actingAs($this->admin())->get(route('admin.ustawienia.edit', ['tab' => 'general']))->assertOk()
            ->assertSee('data-card="ikona"', false)
            ->assertSee('name="remove_site_icon"', false)
            ->assertSee('alt="Obecna ikona strony"', false);
    }

    public function test_icon_must_be_a_square_of_at_least_512_px(): void
    {
        $this->saveIcons(['site_icon' => UploadedFile::fake()->image('szeroka.png', 900, 300)])->assertSessionHasErrors('site_icon');
        $this->saveIcons(['site_icon' => UploadedFile::fake()->image('mala.png', 256, 256)])
            ->assertSessionHasErrors(['site_icon' => 'Ikona strony musi być kwadratem o boku co najmniej 512 px.']);
        $this->saveIcons(['site_favicon' => UploadedFile::fake()->image('favicon.png', 32, 32)])->assertSessionHasErrors('site_favicon');

        $this->assertNull(SiteIcon::for(SiteSetting::current()));
    }

    public function test_own_favicon_ico_is_served_as_uploaded_and_icon_can_be_removed(): void
    {
        $ico = file_get_contents(database_path('seeders/assets/feer/favicon.ico'));
        $this->saveIcons([
            'site_icon' => UploadedFile::fake()->image('ikona.png', 512, 512),
            'site_favicon' => UploadedFile::fake()->createWithContent('favicon.ico', $ico),
        ])->assertSessionHasNoErrors();

        $this->assertSame($ico, $this->get('/favicon.ico')->assertOk()->getContent());

        $this->saveIcons(['site_icon' => '', 'remove_site_icon' => '1'])->assertSessionHasNoErrors();
        $this->assertSame($ico, $this->get('/favicon.ico')->assertOk()->getContent());
        $this->get('/apple-touch-icon.png')->assertNotFound();
        $html = $this->get('/start')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="icon"', $html);
        $this->assertStringNotContainsString('apple-touch-icon', $html);

        $this->saveIcons(['site_favicon' => '', 'remove_site_favicon' => '1'])->assertSessionHasNoErrors();
        $this->get('/favicon.ico')->assertNotFound();
        $this->assertStringNotContainsString('rel="icon"', $this->get('/start')->getContent());
    }

    public function test_each_site_has_its_own_icon_and_a_network_site_inherits_the_main_one(): void
    {
        $main = SiteSetting::main();
        $inheriting = $main->replicate(['domain', 'slug'])->forceFill(['parent_site_id' => $main->id, 'domain' => 'osrodek.feer.test', 'slug' => 'osrodek', 'site_name' => 'Ośrodek']);
        $inheriting->save();
        $own = $main->replicate(['domain', 'slug'])->forceFill(['parent_site_id' => $main->id, 'domain' => 'inna.feer.test', 'slug' => 'inna', 'site_name' => 'Inna']);
        $own->save();

        $main->addMedia($this->solidPng('glowna.png', 512, 0x1559E0))->toMediaCollection('site_icon');
        $own->addMedia($this->solidPng('inna.png', 640, 0xC0392B))->toMediaCollection('site_icon');
        $this->forgetCachedSite();

        $mainIco = $this->get('/favicon.ico')->assertOk()->getContent();
        $ownIco = $this->get('/inna/favicon.ico')->assertOk()->getContent();
        $this->assertNotSame($mainIco, $ownIco);
        $this->assertSame($mainIco, $this->get('/osrodek/favicon.ico')->assertOk()->getContent(), 'witryna bez ikony dziedziczy ikonę głównej');
        $this->assertSame($ownIco, $this->get('/inna/img/favicon.ico')->assertOk()->getContent());

        // Własne domeny na końcu: po żądaniu na inną domenę klient testowy zostaje na niej.
        $this->assertSame($mainIco, $this->get('http://osrodek.feer.test/favicon.ico')->assertOk()->getContent());
        $this->assertSame($ownIco, $this->get('http://inna.feer.test/favicon.ico')->assertOk()->getContent());
        $this->assertSame(SiteIcon::for($main)->version(), SiteIcon::for($inheriting->fresh())->version());
        $this->assertNotSame(SiteIcon::for($main)->version(), SiteIcon::for($own->fresh())->version());
    }

    public function test_feer_seeder_sets_the_feer_icon_only_on_the_feer_site(): void
    {
        SiteSetting::main()->update(['site_name' => 'Stowarzyszenie Przykładowe']);
        $this->seed(FeerSiteIconSeeder::class);
        $this->assertNull(SiteIcon::for(SiteSetting::main()));
        $this->get('/favicon.ico')->assertNotFound();

        SiteSetting::main()->update(['site_name' => 'Fundacja Edukacji Empatii Rozwoju "FEER"']);
        $this->forgetCachedSite();
        $this->seed(FeerSiteIconSeeder::class);

        $this->assertSame(file_get_contents(database_path('seeders/assets/feer/favicon.ico')), $this->get('/favicon.ico')->assertOk()->getContent());
        $apple = $this->assertPng('/apple-touch-icon.png', 180);
        $this->assertPng('/img/pwa-icon-512.png', 512);
        $this->assertFileExists(database_path('seeders/assets/feer/ikona-strony.png'), 'seeder kopiuje plik, nie przenosi');

        $corner = imagecolorat(imagecreatefromstring($apple), 2, 2);
        $this->assertSame([0x15, 0x59, 0xE0], [($corner >> 16) & 0xFF, ($corner >> 8) & 0xFF, $corner & 0xFF], 'tło ikony FEER #1559e0');

        $this->get('/manifest.webmanifest')->assertOk()
            ->assertJsonPath('name', 'Fundacja Edukacji Empatii Rozwoju "FEER"')
            ->assertJsonPath('short_name', 'FEER')
            ->assertJsonCount(2, 'icons');
    }

    public function test_manifest_short_name_comes_from_the_site_name(): void
    {
        SiteSetting::main()->update(['site_name' => 'Kreatywni na co dzień']);
        $this->forgetCachedSite();
        $this->get('/manifest.webmanifest')->assertOk()->assertJsonPath('short_name', 'Kreatywni na co dzień');

        SiteSetting::main()->update(['site_name' => 'Stowarzyszenie „Razem”']);
        $this->forgetCachedSite();
        $this->get('/manifest.webmanifest')->assertOk()->assertJsonPath('short_name', 'Razem');
    }
}
