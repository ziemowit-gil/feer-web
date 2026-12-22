<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Modules\Ready4IT_ReadyTeam\Models\TeamGroup;
use Modules\Ready4IT_ReadyTeam\Models\TeamMember;
use Tests\TestCase;

/** Moduł Ready4IT ReadyTeam: strona zespołu, osoby i grupy w panelu. */
class Ready4itReadyTeamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        SiteSetting::current()->forceFill(['site_template' => 'ready4it', 'site_name' => 'Fundacja Ready4IT'])->save();

        $modules = app(ModuleManager::class);
        $manifest = $modules->get('ready4it_readyteam');
        $modules->install($manifest);
        Artisan::call('migrate', ['--path' => $manifest->path('database', 'migrations'), '--realpath' => true, '--force' => true]);
        $modules->activate('ready4it_readyteam');
        $this->app->register($manifest->provider);
        // Przy zwykłym starcie robi to ModuleServiceProvider: trasy modułu idą przed ogólną trasą stron.
        \Closure::bind(fn () => $this->prioritizeModuleRoutes(), $this->app->getProvider(\App\Providers\ModuleServiceProvider::class), \App\Providers\ModuleServiceProvider::class)();
    }

    private function asAdmin(): self
    {
        return $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
    }

    public function test_strona_pokazuje_widoczne_osoby_w_grupach(): void
    {
        $this->get('/readyteam')->assertOk()->assertSee('Wkrótce przedstawimy');

        $agile = TeamGroup::create(['name' => 'AGILE', 'order' => 2]);
        $next = TeamGroup::create(['name' => 'NextGenIT', 'order' => 1]);
        TeamGroup::create(['name' => 'Pusta grupa', 'order' => 3]);
        $ola = TeamMember::create(['name' => 'Ola Test', 'role' => 'Programistka', 'bio' => '<b>Lubi</b> testy', 'linkedin_url' => 'https://www.linkedin.com/in/ola']);
        $ola->groups()->sync([$agile->id, $next->id]);
        TeamMember::create(['name' => 'Ukryta Osoba', 'is_published' => false])->groups()->sync([$next->id]);

        $html = $this->get('/readyteam')->assertOk()->assertSeeInOrder(['<h1>ReadyTeam</h1>', 'NextGenIT', 'Ola Test', 'Programistka', 'AGILE'], false)
            ->assertDontSee('Ukryta Osoba')->assertDontSee('Pusta grupa')->assertDontSee('<b>Lubi</b>', false)->getContent();
        $this->assertSame(2, substr_count($html, '<h3>Ola Test</h3>'));
        $this->get('/mapa-strony')->assertOk()->assertSee('>ReadyTeam</a>', false);
    }

    public function test_poza_szablonem_ready4it_strony_nie_ma(): void
    {
        SiteSetting::current()->forceFill(['site_template' => 'default'])->save();
        $this->get('/readyteam')->assertNotFound();
    }

    public function test_panel_osoby_i_grupy(): void
    {
        $this->get(route('admin.readyteam.index'))->assertRedirect();
        $this->asAdmin()->put(route('admin.readyteam.groups'), ['new_group' => 'NextGenIT'])->assertRedirect();
        $group = TeamGroup::firstOrFail();
        $foreign = TeamGroup::create(['name' => 'Inna witryna', 'site_id' => 999]);

        $this->get(route('admin.readyteam.create'))->assertOk()->assertSee('NextGenIT')->assertDontSee('Inna witryna');
        $this->post(route('admin.readyteam.store'), ['name' => 'Ola Test', 'linkedin_url' => 'javascript:alert(1)'])->assertSessionHasErrors('linkedin_url');
        $this->post(route('admin.readyteam.store'), ['name' => 'Ola Test', 'is_published' => '1', 'groups' => [$group->id, $foreign->id], 'photo' => UploadedFile::fake()->image('ola.jpg', 300, 300)])
            ->assertRedirect(route('admin.readyteam.index'))->assertSessionHasNoErrors();
        $member = TeamMember::firstOrFail();
        $this->assertSame([$group->id], $member->groups->pluck('id')->all());
        $this->assertNotNull($member->photoUrl());

        $this->get(route('admin.readyteam.index'))->assertOk()->assertSee('Ola Test')->assertSee('Widoczna');
        $this->get(route('admin.readyteam.edit', $member->id))->assertOk()->assertSee('value="Ola Test"', false);
        $this->put(route('admin.readyteam.update', $member->id), ['name' => 'Ola Nowa', 'remove_photo' => '1'])->assertSessionHasNoErrors();
        $this->assertFalse($member->fresh()->is_published);
        $this->assertNull($member->fresh()->photoUrl());

        $this->put(route('admin.readyteam.groups'), ['groups' => [$group->id => ['name' => 'X', 'delete' => '1']]])->assertRedirect();
        $this->assertModelMissing($group);
        $this->assertModelExists($member);
        $this->delete(route('admin.readyteam.destroy', $member->id))->assertRedirect();
        $this->assertModelMissing($member);
        $this->assertModelExists($foreign);
    }
}
