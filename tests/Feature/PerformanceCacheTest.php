<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Performance\FragmentCache;
use App\Support\Performance\HtmlMediaOptimizer;
use App\Support\Performance\PageCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Full-page cache, inwalidacja po zapisie treści, fragmenty, lazy loading i CDN (config/performance.php). */
class PerformanceCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();

        config(['performance.page_cache.enabled' => true, 'performance.cdn.url' => null]);
    }

    private function news(string $title): News
    {
        return News::create([
            'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'content' => '<p>Treść</p>',
            'published_at' => now()->subDay(), 'is_published' => true,
        ]);
    }

    public function test_drugie_wejscie_goscia_idzie_z_cache_z_tokenem_biezacej_sesji(): void
    {
        $this->news('Pierwszy wpis');

        $first = $this->get(route('news.index'))->assertOk()->assertHeader('X-Page-Cache', 'MISS');
        $second = $this->get(route('news.index'))->assertOk()->assertHeader('X-Page-Cache', 'HIT')->assertSee('Pierwszy wpis');

        $this->assertStringNotContainsString(PageCache::CSRF_PLACEHOLDER, $second->getContent());
        $this->assertStringContainsString('<meta name="csrf-token" content="'.session()->token().'"', $second->getContent());
        $this->assertNotNull($first->headers->get('ETag'));
        $this->assertStringContainsString('no-cache', (string) $second->headers->get('Cache-Control'));
    }

    public function test_zapis_aktualnosci_czysci_zapisane_strony(): void
    {
        $news = $this->news('Stary tytul');
        $this->get(route('news.index'))->assertHeader('X-Page-Cache', 'MISS');
        $this->get(route('news.index'))->assertHeader('X-Page-Cache', 'HIT');

        $news->update(['title' => 'Nowy tytul']);

        $this->get(route('news.index'))->assertHeader('X-Page-Cache', 'MISS')->assertSee('Nowy tytul')->assertDontSee('Stary tytul');
    }

    public function test_zalogowany_i_komunikat_w_sesji_omijaja_cache(): void
    {
        $this->actingAs(User::factory()->create())->get(route('news.index'))->assertHeader('X-Page-Cache', 'BYPASS');
        auth()->logout();

        $this->withSession(['_flash' => ['old' => ['status'], 'new' => []], 'status' => 'Zapisano'])
            ->get(route('news.index'))->assertHeader('X-Page-Cache', 'BYPASS');

        $this->withSession(['sklep_cart' => [5]])->get(route('news.index'))->assertHeader('X-Page-Cache', 'BYPASS');
    }

    public function test_parametry_kampanii_nie_mnoza_wpisow(): void
    {
        $this->get(route('news.index'))->assertHeader('X-Page-Cache', 'MISS');
        $this->get(route('news.index', ['utm_source' => 'fb', 'fbclid' => 'x']))->assertHeader('X-Page-Cache', 'HIT');
        $this->get(route('news.index', ['a' => 1, 'b' => 2, 'c' => 3]))->assertHeader('X-Page-Cache', 'BYPASS');
    }

    public function test_etag_tej_samej_sesji_daje_304(): void
    {
        $this->get(route('news.index'));
        $hit = $this->get(route('news.index'))->assertHeader('X-Page-Cache', 'HIT');
        $token = session()->token();

        $this->withSession(['_token' => $token])
            ->withHeaders(['If-None-Match' => $hit->headers->get('ETag')])
            ->get(route('news.index'))
            ->assertStatus(304);
    }

    public function test_wylaczony_cache_niczego_nie_dodaje(): void
    {
        config(['performance.page_cache.enabled' => false]);

        $this->get(route('news.index'))->assertOk()->assertHeaderMissing('X-Page-Cache');
    }

    public function test_lazy_loading_pomija_pierwsze_obrazy_i_skrypty(): void
    {
        config(['performance.media.eager_images' => 1]);
        $html = '<img src="/logo.png" alt="Logo"><img src="/a.jpg" alt=""><img src="/b.jpg" loading="eager" alt="">'
            .'<iframe src="https://www.youtube.com/embed/x"></iframe><script>var t = "<img src=x>";</script>';

        $out = HtmlMediaOptimizer::optimize($html);

        $this->assertStringContainsString('<img src="/logo.png" alt="Logo" decoding="async">', $out);
        $this->assertStringContainsString('<img src="/a.jpg" alt="" loading="lazy" decoding="async">', $out);
        $this->assertStringContainsString('<img src="/b.jpg" loading="eager" alt="" decoding="async">', $out);
        $this->assertStringContainsString('<iframe src="https://www.youtube.com/embed/x" loading="lazy">', $out);
        $this->assertStringContainsString('var t = "<img src=x>";', $out);
    }

    public function test_cdn_przepisuje_tylko_zasoby_statyczne(): void
    {
        config(['performance.cdn.url' => 'https://cdn.example.org', 'performance.media.lazy' => false]);
        $html = '<link href="/build/app.css" rel="stylesheet"><a href="/aktualnosci">A</a>'
            .'<img src="https://feer.test/storage/1/a.jpg" srcset="/storage/1/a-400.jpg 400w, /storage/1/a-800.jpg 800w" alt="">'
            .'<div style="background:url(\'/storage/bg.jpg\')"></div><img src="https://inny.pl/storage/x.jpg" alt="">';

        $out = HtmlMediaOptimizer::optimize($html, 'https://feer.test');

        $this->assertStringContainsString('href="https://cdn.example.org/build/app.css"', $out);
        $this->assertStringContainsString('href="/aktualnosci"', $out);
        $this->assertStringContainsString('src="https://cdn.example.org/storage/1/a.jpg"', $out);
        $this->assertStringContainsString('srcset="https://cdn.example.org/storage/1/a-400.jpg 400w, https://cdn.example.org/storage/1/a-800.jpg 800w"', $out);
        $this->assertStringContainsString("url('https://cdn.example.org/storage/bg.jpg')", $out);
        $this->assertStringContainsString('src="https://inny.pl/storage/x.jpg"', $out);
    }

    public function test_fragment_jest_buforowany_i_czyszczony_po_zmianie(): void
    {
        $fragments = app(FragmentCache::class);
        $render = function (string $text) use ($fragments): string {
            if ($fragments->begin('stopka', 600)) {
                echo $text;
            }

            return $fragments->end();
        };

        $this->assertSame('pierwsza', $render('pierwsza'));
        $this->assertSame('pierwsza', $render('druga'));

        $this->news('Zmiana treści');

        $this->assertSame('trzecia', $render('trzecia'));
    }

    public function test_cloudflare_dostaje_purge_everything_z_panelu(): void
    {
        config(['performance.cdn.cloudflare' => ['enabled' => true, 'zone_id' => 'zona', 'token' => 'tok']]);
        Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true])]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->post(route('admin.cache.flush-all'))->assertRedirect();

        Http::assertSent(fn ($request) => str_contains($request->url(), 'zones/zona/purge_cache')
            && $request['purge_everything'] === true
            && $request->hasHeader('Authorization', 'Bearer tok'));
    }
}
