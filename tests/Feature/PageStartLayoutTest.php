<?php

namespace Tests\Feature;

use App\Models\ContentTemplate;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * „Dodaj z szablonu” przebudowane pod edytor blokowy: przy nowej stronie (formularz bez pola treści) wybiera się
 * „Układ startowy” — wzorzec edytora blokowego albo zapisany szablon stron — i strona otwiera się w edytorze z blokami.
 */
class PageStartLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN, 'default_editor' => null]);
    }

    private function store(array $extra): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('admin.podstrony.store'), $extra + ['title' => 'Nowa strona', 'type' => 'standard', 'parent_id' => '', 'block_first' => '1']);
    }

    public function test_formularz_nowej_strony_ma_wybor_ukladu_zamiast_starego_panelu(): void
    {
        ContentTemplate::create(['type' => 'page', 'name' => 'Strona szkolenia', 'data' => ['blocks' => [['type' => 'heading', 'attrs' => ['text' => 'Szkolenie']]]]]);
        ContentTemplate::create(['type' => 'page', 'name' => 'Pusty szablon', 'data' => ['content' => '']]);

        $this->actingAs($this->admin())->get(route('admin.podstrony.create'))->assertOk()
            ->assertSee('name="start_layout"', false)
            ->assertSee('value="wzor:zmiana-w-szkoleniach"', false)
            ->assertSee('Zmiana w szkoleniach')
            ->assertSee('Strona szkolenia')
            ->assertDontSee('Pusty szablon')
            // Stary panel wypełniał pole treści, którego tu nie ma.
            ->assertDontSee('x-data="templateModal(', false);

        // Formularz klasyczny zostaje przy dawnym panelu szablonów.
        $this->get(route('admin.podstrony.create', ['klasyczny' => 1]))->assertOk()
            ->assertSee('x-data="templateModal(', false)
            ->assertDontSee('name="start_layout"', false);
    }

    public function test_wzorzec_staje_sie_blokami_nowej_strony(): void
    {
        $this->actingAs($this->admin());
        $response = $this->store(['start_layout' => 'wzor:zmiana-w-szkoleniach']);

        $page = Page::query()->where('title', 'Nowa strona')->firstOrFail();
        $response->assertRedirect(route('admin.podstrony.bloki.edit', $page))->assertSessionHas('status');
        $this->assertStringContainsString('z układem „Zmiana w szkoleniach”', session('status'));

        $this->assertSame('heading', $page->blocks[0]['type']);
        $this->assertSame('Zmieniają się zasady', $page->blocks[0]['attrs']['text']);
        $this->assertStringContainsString('Zmieniają się zasady', $page->content);
        $this->assertStringContainsString('Przeczytaj nowe zasady szkoleń', $page->content);

        // Edytor blokowy otwiera te bloki (nie unieważnione jako „treść zmieniona poza edytorem”).
        $this->get(route('admin.podstrony.bloki.edit', $page))->assertOk()->assertSee('Przeczytaj nowe zasady szkole', false)->assertDontSee('"imported":true', false);
    }

    public function test_zapisany_szablon_bloki_html_i_opis(): void
    {
        $blocks = ContentTemplate::create(['type' => 'page', 'name' => 'Z blokami', 'data' => ['blocks' => [['type' => 'paragraph', 'attrs' => ['text' => 'Treść z szablonu']]], 'meta_description' => 'Opis z szablonu']]);
        $html = ContentTemplate::create(['type' => 'page', 'name' => 'Z klasycznego', 'data' => ['content' => '<p>Stary HTML</p>']]);

        $this->actingAs($this->admin());
        $this->store(['start_layout' => 'szablon:'.$blocks->id]);
        $page = Page::query()->where('title', 'Nowa strona')->firstOrFail();
        $this->assertSame('paragraph', $page->blocks[0]['type']);
        $this->assertSame('Opis z szablonu', $page->meta_description);

        $this->store(['title' => 'Druga', 'start_layout' => 'szablon:'.$html->id]);
        $second = Page::query()->where('title', 'Druga')->firstOrFail();
        $this->assertSame('html', $second->blocks[0]['type']);
        $this->assertStringContainsString('Stary HTML', $second->content);
    }

    public function test_pusta_strona_i_bledny_wybor_nie_dodaja_blokow(): void
    {
        $news = ContentTemplate::create(['type' => 'news', 'name' => 'Aktualność', 'data' => ['blocks' => [['type' => 'paragraph', 'attrs' => ['text' => 'x']]]]]);
        $this->actingAs($this->admin());

        foreach (['', 'wzor:nie-ma-takiego', 'szablon:'.$news->id, 'cokolwiek'] as $i => $choice) {
            $this->store(['title' => 'Strona '.$i, 'start_layout' => $choice])->assertSessionHasNoErrors();
            $this->assertNull(Page::query()->where('title', 'Strona '.$i)->firstOrFail()->blocks, $choice);
        }
    }
}
