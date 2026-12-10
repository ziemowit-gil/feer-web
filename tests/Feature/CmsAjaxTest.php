<?php

namespace Tests\Feature;

use App\Models\Redirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Deklaratywny AJAX (HandlesCmsAjax + Route::cmsAjax) na przykładzie przekierowań w panelu:
 * nagłówki, biała lista handlerów i partiali, walidacja 422, odpowiedź z partialami i komunikatami.
 */
class CmsAjaxTest extends TestCase
{
    use RefreshDatabase;

    private const LIST = 'admin.redirects.partials.list';

    private function ajax(string $handler, array $data = [], string $partials = self::LIST, array $headers = [])
    {
        return $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->withHeaders($headers + [
                'X-WECMS-Request' => '1',
                'X-WECMS-Handler' => $handler,
                'X-WECMS-Partials' => $partials,
                'Accept' => 'application/json',
            ])
            ->post(route('admin.przekierowania.ajax'), $data);
    }

    public function test_bez_naglowka_weCMS_odpowiada_400(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->postJson(route('admin.przekierowania.ajax'), [], ['X-WECMS-Handler' => 'onFilter'])
            ->assertStatus(400)->assertJson(['ok' => false]);
    }

    public function test_tylko_publiczne_metody_on_kontrolera(): void
    {
        foreach (['index', 'destroy', 'onNieMa', 'listVars', 'cmsAjax', 'on', 'onfilter'] as $handler) {
            $this->ajax($handler)->assertStatus(404)->assertJson(['ok' => false]);
        }
    }

    public function test_partial_spoza_bialej_listy_albo_z_path_traversal_odrzucony(): void
    {
        foreach (['admin.redirects.index', '../../.env', 'admin.redirects.partials..list', 'admin.redirects.partials.nie-ma', 'layouts.app'] as $partial) {
            $this->ajax('onFilter', [], $partial)->assertStatus(400);
        }
    }

    public function test_tworzenie_zwraca_liste_i_komunikat(): void
    {
        Redirect::create(['from_path' => '/inna', 'to_url' => '/x', 'is_active' => true]);

        $res = $this->ajax('onCreate', ['from_path' => 'stary-adres/', 'to_url' => '/nowy', 'is_active' => '1'], self::LIST.'&admin.redirects.partials.count')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('flash.0.type', 'success')
            ->assertJsonPath('flash.0.message', 'Dodano przekierowanie /stary-adres.')
            ->assertJsonPath('redirect', null);

        $this->assertDatabaseHas('redirects', ['from_path' => '/stary-adres', 'to_url' => '/nowy']);
        $this->assertStringContainsString('value="/stary-adres"', $res->json('partials')[self::LIST]);
        $this->assertStringContainsString('value="/inna"', $res->json('partials')[self::LIST]);
        $this->assertStringContainsString('Przekierowania: 2.', $res->json('partials')['admin.redirects.partials.count']);
    }

    public function test_walidacja_zwraca_422_z_bledami_pol(): void
    {
        Redirect::create(['from_path' => '/jest', 'to_url' => '/x', 'is_active' => true]);

        $this->ajax('onCreate', ['from_path' => '', 'to_url' => ''])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonValidationErrors(['from_path', 'to_url']);

        $this->ajax('onCreate', ['from_path' => '/jest/', 'to_url' => '/y'])
            ->assertStatus(422)
            ->assertJsonPath('errors.from_path.0', 'Przekierowanie z tej ścieżki już istnieje.');
    }

    public function test_usuwanie_z_filtrem_i_filtrowanie(): void
    {
        $a = Redirect::create(['from_path' => '/akcja-zima', 'to_url' => '/a', 'is_active' => true]);
        Redirect::create(['from_path' => '/akcja-lato', 'to_url' => '/b', 'is_active' => true]);
        Redirect::create(['from_path' => '/kontakt', 'to_url' => '/c', 'is_active' => true]);

        $res = $this->ajax('onDelete', ['id' => $a->id, 'q' => 'akcja'])->assertOk()
            ->assertJsonPath('flash.0.message', 'Usunięto przekierowanie /akcja-zima.');
        $this->assertDatabaseMissing('redirects', ['id' => $a->id]);
        $html = $res->json('partials')[self::LIST];
        $this->assertStringContainsString('/akcja-lato', $html);
        $this->assertStringNotContainsString('/kontakt', $html, 'lista zostaje przefiltrowana');

        $this->ajax('onFilter', ['q' => 'nic-takiego'])->assertOk()
            ->assertJsonPath('data.count', 0)
            ->assertJsonPath('flash', []);
        $this->assertStringContainsString('Brak przekierowań pasujących do „nic-takiego”', $this->ajax('onFilter', ['q' => 'nic-takiego'])->json('partials')[self::LIST]);

        $this->ajax('onFilter', ['q' => '%'])->assertOk()->assertJsonPath('data.count', 0);
    }

    public function test_bez_logowania_i_bez_tokenu_csrf_nie_dziala(): void
    {
        $this->withHeaders(['X-WECMS-Request' => '1', 'X-WECMS-Handler' => 'onFilter', 'Accept' => 'application/json'])
            ->post(route('admin.przekierowania.ajax'))
            ->assertRedirect();
        $this->assertDatabaseCount('redirects', 0);

        // Testy wyłączają sprawdzanie CSRF tylko przy uruchomieniu z konsoli — trasa musi stać w grupie web z tokenem.
        $route = app('router')->getRoutes()->getByName('admin.przekierowania.ajax');
        $this->assertContains('web', $route->gatherMiddleware());
    }

    public function test_strona_listy_ma_atrybuty_data_request(): void
    {
        Redirect::create(['from_path' => '/stara', 'to_url' => '/nowa', 'is_active' => true]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.przekierowania.index'))
            ->assertOk()
            ->assertSee('data-request-url="'.route('admin.przekierowania.ajax').'"', false)
            ->assertSee('data-request="onCreate"', false)
            ->assertSee('data-request="onDelete"', false)
            ->assertSee('id="redirects-rows"', false);
    }
}
