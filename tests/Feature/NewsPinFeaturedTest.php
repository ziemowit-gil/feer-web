<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Przypięte aktualności na górze listy i jedna wyróżniona nad listą. */
class NewsPinFeaturedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    private function news(string $title, int $daysAgo, array $extra = []): News
    {
        return News::create($extra + [
            'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'content' => '<p>Treść</p>',
            'published_at' => now()->subDays($daysAgo), 'is_published' => true,
        ]);
    }

    public function test_przypiety_stoi_przed_nowszymi_a_po_terminie_wraca(): void
    {
        $this->news('Najnowszy wpis', 1);
        $this->news('Stary przypiety', 30, ['is_pinned' => true]);
        $this->news('Przeterminowany', 20, ['is_pinned' => true, 'pinned_until' => now()->subHour()]);

        $titles = News::published()->pinnedFirst()->pluck('title')->all();

        $this->assertSame(['Stary przypiety', 'Najnowszy wpis', 'Przeterminowany'], $titles);
        $this->assertFalse(News::where('title', 'Przeterminowany')->first()->isPinned());
    }

    public function test_wyrozniony_jest_nad_lista_i_nie_powtarza_sie(): void
    {
        $this->news('Zwykly wpis', 1);
        $this->news('Wyrozniony wpis', 10, ['is_featured' => true]);

        $html = $this->get(route('news.index'))->assertOk()
            ->assertSee('Wyróżnione')->assertSee('Wyrozniony wpis')->getContent();

        $this->assertSame(1, substr_count($html, '>Wyrozniony wpis<') + substr_count($html, ">\n                                    Wyrozniony wpis"));
        $this->assertLessThan(strpos($html, 'Zwykly wpis'), strpos($html, 'Wyrozniony wpis'));
    }

    public function test_panel_przypina_wyroznia_tylko_jedna_i_zbiorczo(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $a = $this->news('Pierwszy', 1, ['is_featured' => true]);
        $b = $this->news('Drugi', 2);

        $this->actingAs($admin)->post(route('admin.newsy.wyroznij', $b))->assertRedirect();
        $this->assertTrue($b->fresh()->is_featured);
        $this->assertFalse($a->fresh()->is_featured);

        $this->post(route('admin.newsy.przypnij', $a))->assertRedirect();
        $this->assertTrue($a->fresh()->isPinned());
        $this->post(route('admin.newsy.przypnij', $a));
        $this->assertFalse($a->fresh()->isPinned());

        $this->post(route('admin.newsy.bulk'), ['action' => 'pin', 'ids' => [$a->id, $b->id]])->assertRedirect();
        $this->assertSame(2, News::where('is_pinned', true)->count());

        $this->get(route('admin.newsy.index', ['status' => 'pinned', 'sort' => 'pinned']))->assertOk()
            ->assertSee('Przypięta')->assertSee('Wyróżniona');
    }

    public function test_formularz_ma_liste_kontrolna_szybkie_daty_i_przypiecie(): void
    {
        $settings = SiteSetting::current();
        $settings->update(['disabled_modules' => array_values(array_unique(array_merge((array) $settings->disabled_modules, ['block_editor'])))]);
        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
        $news = $this->news('Edytowany', 1);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.newsy.edit', $news))->assertOk()
            ->assertSee('Przed publikacją')->assertSee('Jutro 9:00')->assertSee('Poniedziałek 9:00')
            ->assertSee('name="is_pinned"', false)->assertSee('name="is_featured"', false)->assertSee('name="pinned_until"', false);

        $this->put(route('admin.newsy.update', $news), [
            'title' => 'Edytowany', 'published_at' => now()->subDay()->format('Y-m-d\TH:i'), 'is_published' => 1,
            'is_pinned' => 1, 'pinned_until' => now()->addWeek()->format('Y-m-d\TH:i'), 'is_featured' => 1,
        ])->assertRedirect();
        $news->refresh();
        $this->assertTrue($news->isPinned());
        $this->assertTrue($news->is_featured);
        $this->assertNotNull($news->pinned_until);
    }
}
