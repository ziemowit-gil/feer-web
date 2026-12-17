<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Profile w mediach społecznościowych: TikTok i Mastodon, zamiana nazw kont na adresy, rel="me", sameAs i skróty. */
class SocialMediaProfilesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reset();
    }

    private function reset(): void
    {
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        \Illuminate\Support\Facades\Cache::flush();
    }

    public function test_nazwa_konta_zamienia_sie_na_adres_profilu(): void
    {
        $this->assertSame('https://www.tiktok.com/@fundacjafeer', SiteSetting::normalizeSocialUrl('tiktok', '@fundacjafeer'));
        $this->assertSame('https://www.tiktok.com/@fundacjafeer', SiteSetting::normalizeSocialUrl('tiktok', 'fundacjafeer'));
        $this->assertSame('https://mastodon.social/@feer', SiteSetting::normalizeSocialUrl('mastodon', '@feer@Mastodon.social'));
        $this->assertSame('https://mastodon.social/@feer', SiteSetting::normalizeSocialUrl('mastodon', 'feer@mastodon.social'));
        $this->assertSame('https://www.instagram.com/fundacja.feer', SiteSetting::normalizeSocialUrl('instagram', '@fundacja.feer'));
        $this->assertSame('https://www.facebook.com/feer', SiteSetting::normalizeSocialUrl('facebook', 'http://www.facebook.com/feer'));
        $this->assertSame('https://fundacjafeer.substack.com', SiteSetting::normalizeSocialUrl('substack', 'fundacjafeer.substack.com'));
        $this->assertNull(SiteSetting::normalizeSocialUrl('tiktok', '  '));
    }

    public function test_administrator_zapisuje_tiktoka_i_mastodona(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->put(route('admin.ustawienia.update'), [
            '_section_fields' => ['tiktok_url', 'mastodon_url'],
            'tiktok_url' => '@fundacjafeer',
            'mastodon_url' => '@feer@mastodon.social',
        ])->assertSessionHasNoErrors();
        $this->reset();

        $s = SiteSetting::current();
        $this->assertSame('https://www.tiktok.com/@fundacjafeer', $s->tiktok_url);
        $this->assertSame('https://mastodon.social/@feer', $s->mastodon_url);
        $this->assertContains(['https://www.tiktok.com/@fundacjafeer', 'bi bi-tiktok', 'TikTok'], $s->socialLinks());
    }

    public function test_bledny_adres_profilu_nie_przechodzi(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->put(route('admin.ustawienia.update'), [
            '_section_fields' => ['mastodon_url'],
            'mastodon_url' => 'to nie jest adres',
        ])->assertSessionHasErrors('mastodon_url');
    }

    public function test_strona_ma_rel_me_dla_mastodona_i_same_as(): void
    {
        SiteSetting::current()->forceFill([
            'mastodon_url' => 'https://mastodon.social/@feer',
            'tiktok_url' => 'https://www.tiktok.com/@fundacjafeer',
        ])->save();
        $this->reset();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="me" href="https://mastodon.social/@feer">', $html);
        $this->assertStringContainsString('<meta name="fediverse:creator" content="@feer@mastodon.social">', $html);
        $this->assertStringContainsString('"sameAs":["https://www.tiktok.com/@fundacjafeer","https://mastodon.social/@feer"]', $html);
        $this->assertStringContainsString('bi bi-tiktok', $html);
    }

    public function test_bez_mastodona_nie_ma_rel_me(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('rel="me"', $html);
        $this->assertStringNotContainsString('fediverse:creator', $html);
    }

    public function test_skroty_prowadza_do_profili(): void
    {
        SiteSetting::current()->forceFill(['tiktok_url' => 'https://www.tiktok.com/@fundacjafeer', 'mastodon_url' => null])->save();
        $this->reset();

        $this->get('/tiktok')->assertRedirect('https://www.tiktok.com/@fundacjafeer');
        $this->get('/mastodon')->assertRedirect(route('home'));
    }
}
