<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Typ strony „Intro”: pełnoekranowy wybór z dwóch części serwisu, bez nagłówka i stopki witryny. */
class PageIntroTypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    public function test_typ_jest_w_wyborze_i_kreator_prowadzi_do_ustawien(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'default_editor' => null]);

        $this->assertArrayHasKey('intro', Page::types());
        $this->assertContains('intro', Page::typeGroups()['Kafelki i nawigacja']);

        $this->actingAs($admin)->get(route('admin.podstrony.create'))->assertOk()
            ->assertSee('data-page-quick-create', false)
            ->assertSee('<option value="intro"', false);

        $this->post(route('admin.podstrony.store'), ['title' => 'Start', 'type' => 'intro', 'parent_id' => '', 'block_first' => '1', 'publish' => 'now'])
            ->assertRedirect(route('admin.podstrony.edit', Page::where('title', 'Start')->firstOrFail()));

        // Intro nie ma swobodnej treści: edycja otwiera formularz z polami typu, a nie edytor blokowy.
        $html = $this->get(route('admin.podstrony.edit', Page::where('title', 'Start')->first()))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~data-type-fields="intro" class="[^"]*pt-5 "~', $html);
        $this->assertStringContainsString('name="type_data[left_label]"', $html);
        $this->assertStringContainsString('name="type_data[right_image]"', $html);
        $this->assertStringContainsString('name="type_data[badge_alt]"', $html);
        $this->assertStringContainsString('Wybierz z Multimediów', $html);
    }

    public function test_zapis_ustawien_w_panelu_i_strona_z_obiema_polowkami(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $target = Page::create(['title' => 'Dla mieszkańców', 'slug' => 'dla-mieszkancow', 'type' => 'standard', 'is_published' => true]);
        $page = Page::create(['title' => 'Start', 'slug' => 'start', 'type' => 'intro', 'is_published' => true]);

        $this->actingAs($admin)->put(route('admin.podstrony.update', $page), [
            'title' => 'Start', 'slug' => 'start', 'type' => 'intro', 'parent_id' => '', 'is_published' => '1',
            'type_data' => [
                'intro_logo' => '/storage/media/logo.svg', 'intro_logo_alt' => 'Fundacja Przykład', 'intro_tagline' => 'Wybierz, dokąd chcesz przejść',
                'left_label' => 'Dla turystów', 'left_button' => 'Zobacz', 'left_url' => 'https://turysci.example.test/', 'left_image' => "/storage/media/gory (1).jpg", 'left_color' => 'orange',
                'right_page_id' => $target->id, 'right_image' => 'https://images.unsplash.com/photo-1', 'right_color' => 'dark',
                'badge_image' => '/storage/media/ue.png', 'badge_alt' => 'Dofinansowane przez Unię Europejską', 'badge_url' => '/projekty-ue',
                'intro_logos' => [
                    ['image' => '/storage/media/partner.png', 'alt' => 'Partner Pierwszy', 'url' => 'https://partner.example.test'],
                    ['image' => '', 'alt' => '', 'url' => ''],
                ],
            ],
        ])->assertSessionHasNoErrors();

        $data = $page->fresh()->type_data;
        $this->assertSame('Dla turystów', $data['left_label']);
        $this->assertSame('orange', $data['left_color']);
        $this->assertSame($target->id, (int) $data['right_page_id']);

        $html = $this->get('/start')->assertOk()->getContent();

        // Samodzielna strona: bez nagłówka i stopki witryny, z tytułem, językiem i skip-linkiem.
        $this->assertStringContainsString('<html lang="pl"', $html);
        $this->assertStringContainsString('<title>Start — ', $html);
        $this->assertStringContainsString('class="intro-skip"', $html);
        $this->assertStringNotContainsString('<footer', $html);
        $this->assertStringNotContainsString('<header class="site-header', $html);
        $this->assertStringNotContainsString('id="main-content"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('~<h1[^>]*>\s*<img src="/storage/media/logo.svg" alt="Fundacja Przykład"~', $html);
        $this->assertStringContainsString('Wybierz, dokąd chcesz przejść', $html);
        $this->assertStringNotContainsString('class="intro-accent"', $html, 'pod logo nie ma kreski akcentu');

        // Dwie połowy = dwa linki z czytelną nazwą; podpis prawej z tytułu wybranej strony, przycisk domyślnie „Wejdź”.
        $this->assertSame(2, substr_count($html, 'class="intro-half '));
        $this->assertMatchesRegularExpression('~<a href="https://turysci\.example\.test/" class="intro-half intro-half--left intro-half--orange intro-half--photo"\s+aria-label="Zobacz: Dla turystów"~', $html);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote($target->navUrl(), '~').'" class="intro-half intro-half--right intro-half--dark intro-half--photo"\s+aria-label="Wejdź: Dla mieszkańców"~', $html);
        // Zdjęcia tła są ozdobą w CSS (bez <img>), a adres nie może zamknąć url().
        $this->assertStringContainsString("--photo: url('/storage/media/gory%20%281%29.jpg')", $html);
        $this->assertStringContainsString("--photo: url('https://images.unsplash.com/photo-1')", $html);
        $this->assertStringContainsString('--bg: #EA8F00; --ink: #1D1D1A', $html);

        // Znak w rogu z linkiem i tekstem alternatywnym; pas logotypów bez pustego wiersza.
        $this->assertMatchesRegularExpression('~<a href="/projekty-ue"><img src="/storage/media/ue.png" alt="Dofinansowane przez Unię Europejską"~', $html);
        $this->assertSame(1, preg_match_all('~<section class="intro-logos".*?</section>~s', $html, $logos));
        $this->assertSame(1, substr_count($logos[0][0], '<li>'));
        $this->assertMatchesRegularExpression('~<a href="https://partner\.example\.test"><img src="/storage/media/partner\.png" alt="Partner Pierwszy"~', $logos[0][0]);
        // Tekst alternatywny znaku jest wymagany, gdy jest obraz.
        $this->put(route('admin.podstrony.update', $page), [
            'title' => 'Start', 'slug' => 'start', 'type' => 'intro', 'parent_id' => '', 'is_published' => '1',
            'type_data' => ['badge_image' => '/storage/media/ue.png', 'left_url' => 'javascript:alert(1)'],
        ])->assertSessionHasErrors(['type_data.badge_alt', 'type_data.left_url']);
    }

    public function test_wariant_bez_zdjec_ma_plaskie_kolory_i_wartosci_domyslne(): void
    {
        Page::create(['title' => 'Witamy', 'slug' => 'witamy', 'type' => 'intro', 'is_published' => true,
            'type_data' => ['left_label' => 'Dla osób', 'right_label' => 'Dla instytucji', 'right_url' => '/instytucje']]);

        $html = $this->get('/witamy')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('~<h1 class="intro-title intro-title--text">\s*Witamy\s*</h1>~', $html);
        $this->assertStringContainsString('class="intro-accent"', $html);
        $this->assertStringNotContainsString('intro-half--photo"', $html);
        $this->assertStringNotContainsString('--photo: url(', $html);
        $this->assertStringNotContainsString('class="intro-badge"', $html);
        $this->assertStringNotContainsString('class="intro-logos"', $html);
        $this->assertMatchesRegularExpression('~intro-half--left intro-half--blue"\s+aria-label="Wejdź: Dla osób"\s+style="--bg: #1752BF; --ink: #FFFFFF~', $html);
        $this->assertMatchesRegularExpression('~<a href="/instytucje" class="intro-half intro-half--right intro-half--dark"\s+aria-label="Wejdź: Dla instytucji"~', $html);
        $this->assertStringContainsString('prefers-reduced-motion', $html);
    }

    public function test_intro_jako_strona_glowna_witryny(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $page = Page::create(['title' => 'Start', 'slug' => 'start', 'type' => 'intro', 'is_published' => true, 'type_data' => ['left_label' => 'Dla osób']]);

        // Bez zaznaczenia strona główna jest zwykła.
        $this->get('/')->assertOk()->assertDontSee('data-page-type="intro"', false);

        $this->actingAs($admin)->put(route('admin.podstrony.update', $page), [
            'title' => 'Start', 'slug' => 'start', 'type' => 'intro', 'parent_id' => '', 'is_published' => '1',
            'type_data' => ['as_home' => '1', 'left_label' => 'Dla osób', 'right_label' => 'Dla instytucji', 'right_url' => '/instytucje'],
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-page-type="intro"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'">', $html);
        // Połowa bez celu prowadzi do zwykłej strony głównej, która zostaje pod „/glowna”.
        $this->assertStringContainsString('<a href="'.url('/glowna').'" class="intro-half intro-half--left', $html);
        $this->get('/glowna')->assertOk()->assertDontSee('data-page-type="intro"', false)->assertSee('id="main-content"', false);
        $this->get('/?widok=witryna')->assertOk()->assertDontSee('data-page-type="intro"', false);

        // Szkic albo odznaczone pole: wraca zwykła strona główna.
        $page->fresh()->update(['is_published' => false]);
        $this->get('/')->assertOk()->assertDontSee('data-page-type="intro"', false);
        // Bez Intro na stronie głównej „/glowna” wraca na „/”, chyba że istnieje strona o takim adresie.
        $this->get('/glowna')->assertRedirect(route('home'));
        Page::create(['title' => 'Główna sala', 'slug' => 'glowna', 'type' => 'standard', 'is_published' => true, 'content' => '<p>Opis sali</p>']);
        $this->get('/glowna')->assertOk()->assertSee('Opis sali');
    }

    public function test_uklad_z_jednym_zdjeciem_na_caly_ekran_i_logo_w_naglowku(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $page = Page::create(['title' => 'Start', 'slug' => 'start', 'type' => 'intro', 'is_published' => true]);

        $this->actingAs($admin)->put(route('admin.podstrony.update', $page), [
            'title' => 'Start', 'slug' => 'start', 'type' => 'intro', 'parent_id' => '', 'is_published' => '1',
            'type_data' => [
                'intro_layout' => 'full', 'bg_image' => '/storage/media/tlo.jpg', 'intro_logo' => '/storage/media/logo.svg', 'intro_logo_alt' => 'Fundacja Przykład',
                'left_label' => 'Dla osób', 'left_image' => '/storage/media/lewe.jpg', 'right_label' => 'Dla instytucji', 'right_url' => '/instytucje',
            ],
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $html = $this->get('/start')->assertOk()->getContent();

        // Jedno zdjęcie na scenie, logo w nagłówku jako jedyny <h1>, dwa kafle wyboru bez własnych zdjęć.
        $this->assertMatchesRegularExpression('~<div class="intro-stage intro-stage--full intro-stage--photo" data-page-type="intro"\s+style="--photo: url\(\'/storage/media/tlo\.jpg\'\);"~', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('~<header class="intro-head">\s*<h1 class="intro-title">\s*<img src="/storage/media/logo\.svg" alt="Fundacja Przykład"~', $html);
        // Logo stoi bezpośrednio na zdjęciu: nagłówek w tym układzie nie ma białego tła.
        $this->assertStringContainsString('.intro-stage--full .intro-head { position: static; transform: none; width: auto; max-width: none; padding: 2.5rem 1.5rem 0; background: transparent;', $html);
        $this->assertSame(2, substr_count($html, 'class="intro-half '));
        $this->assertStringNotContainsString('intro-half--photo"', $html);
        $this->assertStringNotContainsString('lewe.jpg', $html);
        $this->assertMatchesRegularExpression('~aria-label="Wejdź: Dla instytucji"~', $html);

        // Układ domyślny zostaje „dwie połowy”; nieznany układ nie przechodzi walidacji.
        $this->assertSame('split', \App\PageTypes\Types\Intro::viewData(new Page(['type' => 'intro', 'title' => 'X']))['layout']);
        $this->actingAs($admin)->put(route('admin.podstrony.update', $page), [
            'title' => 'Start', 'slug' => 'start', 'type' => 'intro', 'parent_id' => '', 'is_published' => '1', 'type_data' => ['intro_layout' => 'inny'],
        ])->assertSessionHasErrors(['type_data.intro_layout']);
    }

    public function test_szkic_jest_niedostepny_publicznie(): void
    {
        Page::create(['title' => 'Szkic intro', 'slug' => 'szkic-intro', 'type' => 'intro', 'is_published' => false]);

        $this->get('/szkic-intro')->assertNotFound();
    }
}
