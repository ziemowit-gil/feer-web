<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\SiteSetting;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\SpamGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Modules\Ready4IT_Meetupy\Mail\RegistrationMail;
use Modules\Ready4IT_Meetupy\Models\Meetup;
use Modules\Ready4IT_Meetupy\Models\MeetupRegistration;
use Modules\Ready4IT_Meetupy\Services\Registrations;
use Tests\TestCase;

/** Moduł Ready4IT Meetupy: dane spotkania, zapisy z limitem i listą rezerwową, wypis z linku, panel i eksport. */
class Ready4itMeetupyTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private Meetup $meetup;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        SiteSetting::current()->forceFill(['site_template' => 'ready4it', 'site_name' => 'Fundacja Ready4IT'])->save();

        $modules = app(ModuleManager::class);
        $manifest = $modules->get('ready4it_meetupy');
        $modules->install($manifest);
        Artisan::call('migrate', ['--path' => $manifest->path('database', 'migrations'), '--realpath' => true, '--force' => true]);
        $modules->activate('ready4it_meetupy');
        $this->app->register($manifest->provider);
        Route::getRoutes()->refreshNameLookups();
        Route::getRoutes()->refreshActionLookups();

        Mail::fake();
        $this->event = Event::create(['title' => 'NextGenIT #10', 'slug' => 'nextgenit-10', 'lead' => 'Wieczór warsztatów.', 'type' => 'warsztat', 'mode' => 'stacjonarnie',
            'location' => 'Kraków', 'starts_at' => now()->addWeek()->setTime(17, 30), 'is_published' => true]);
        $this->meetup = Meetup::create(['event_id' => $this->event->id, 'edition' => 10, 'host_name' => 'PEGA', 'signup_enabled' => true, 'seats' => 1]);
    }

    private function signup(string $name, array $extra = [])
    {
        return $this->post('/wydarzenia/nextgenit-10/zapis', $extra + [
            'name' => $name, 'email' => strtolower($name).'@example.org', 'consent' => '1', SpamGuard::ANSWER_FIELD => '8',
            SpamGuard::TOKEN_FIELD => Crypt::encryptString(json_encode(['t' => now()->subSeconds(10)->timestamp, 'a' => 8])),
        ]);
    }

    private function signupStatus(string $name): ?string
    {
        return MeetupRegistration::where('email', strtolower($name).'@example.org')->value('status');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_strona_wydarzenia_pokazuje_program_i_formularz(): void
    {
        $this->meetup->talks()->create(['kind' => 'talk', 'title' => 'Chmura od podstaw', 'speaker' => 'Ola Test', 'starts_at' => '18:00']);

        $this->get('/wydarzenia/nextgenit-10')->assertOk()
            ->assertSeeInOrder(['Chmura od podstaw', 'Ola Test', 'id="zapisy-meetup"', 'Wolne miejsca: 1', 'PEGA'], false)
            ->assertSee('href="#zapisy-meetup"', false);
        $this->get('/wydarzenia/nextgenit-10/kalendarz.ics')->assertOk()->assertSee('SUMMARY:NextGenIT #10', false);
        $this->get('/')->assertOk()->assertSee('Zapisy trwają');
    }

    public function test_limit_lista_rezerwowa_i_zwolnione_miejsce(): void
    {
        $this->signup('Ania')->assertRedirect()->assertSessionHas('meetup_signup_sent');
        $this->signup('Bartek')->assertSessionHas('meetup_signup_sent');
        $this->assertSame('confirmed', $this->signupStatus('Ania'));
        $this->assertSame('waitlist', $this->signupStatus('Bartek'));
        $this->get('/wydarzenia/nextgenit-10')->assertSee('Komplet, działa lista rezerwowa');

        $ania = MeetupRegistration::where('status', 'confirmed')->first();
        $this->get($ania->manageUrl())->assertOk()->assertSee('Zwolnij miejsce');
        $this->get('/meetup/zapis/'.$ania->uuid)->assertForbidden();

        app(Registrations::class)->cancel($ania);
        $this->assertSame('cancelled', $this->signupStatus('Ania'));
        $this->assertSame('confirmed', $this->signupStatus('Bartek'));
        Mail::assertSent(RegistrationMail::class, fn ($m) => $m->promoted && $m->hasTo('bartek@example.org'));

        // Wypisana osoba wraca na koniec kolejki.
        app(Registrations::class)->register($this->meetup, ['name' => 'Ania', 'email' => 'ANIA@example.org']);
        $this->assertSame('waitlist', $this->signupStatus('Ania'));
        $this->assertSame(2, MeetupRegistration::count());
    }

    public function test_bez_listy_rezerwowej_komplet_zamyka_zapisy(): void
    {
        $this->meetup->update(['waitlist' => false]);
        $this->signup('Ania');
        $this->signup('Bartek')->assertSessionHasErrorsIn('meetup', 'closed');
        $this->assertNull($this->signupStatus('Bartek'));
    }

    public function test_walidacja_zgody_spam_i_termin(): void
    {
        $this->signup('Ania', ['consent' => null])->assertSessionHasErrorsIn('meetup', 'consent');
        $this->signup('Ania', ['email' => 'zly'])->assertSessionHasErrorsIn('meetup', 'email');
        $this->signup('Ania', [SpamGuard::ANSWER_FIELD => '5'])->assertSessionHasErrorsIn('meetup', 'spam');
        $this->meetup->update(['opens_at' => now()->addDay()]);
        $this->signup('Ania')->assertSessionHasErrorsIn('meetup', 'closed');
        $this->assertSame(0, MeetupRegistration::count());
        Mail::assertNothingSent();
    }

    public function test_wylaczone_zapisy_i_szkic_daja_404(): void
    {
        $this->meetup->update(['signup_enabled' => false]);
        $this->signup('Ania')->assertNotFound();
        $this->get('/wydarzenia/nextgenit-10')->assertOk()->assertDontSee('id="zapisy-meetup"', false);
    }

    public function test_wiadomosc_sie_renderuje(): void
    {
        $r = $this->meetup->registrations()->create(['name' => 'Ania', 'email' => 'ania@example.org', 'consented_at' => now()]);
        $html = (new RegistrationMail($r->fresh()))->render();
        $this->assertStringContainsString('Zwolnij miejsce', $html);
        $this->assertStringContainsString('signature=', $html);
    }

    public function test_panel_zapisuje_dane_i_przesuwa_rezerwe(): void
    {
        $this->meetup->registrations()->create(['name' => 'Ania', 'email' => 'ania@example.org', 'status' => 'confirmed', 'consented_at' => now()]);
        $this->meetup->registrations()->create(['name' => 'Bartek', 'email' => 'bartek@example.org', 'status' => 'waitlist', 'consented_at' => now()]);
        $this->actingAs($this->admin());

        $this->get(route('admin.meetupy.index'))->assertOk()->assertSee('NextGenIT #10')->assertSee('rezerwa 1');
        $this->get(route('admin.meetupy.edit', $this->event))->assertOk()->assertSee('Dodaj punkt programu');
        $this->put(route('admin.meetupy.update', $this->event), [
            'language' => 'pl', 'seats' => 5, 'signup_enabled' => '1', 'waitlist' => '1',
            'talks' => [['kind' => 'talk', 'title' => 'Temat'], ['kind' => 'talk', 'title' => '']],
        ])->assertRedirect(route('admin.meetupy.edit', $this->event))->assertSessionHasNoErrors();

        $this->assertSame(1, $this->meetup->talks()->count());
        $this->assertSame('confirmed', $this->signupStatus('Bartek'));
    }

    public function test_panel_obecnosc_eksport_i_usuwanie_danych(): void
    {
        $r = $this->meetup->registrations()->create(['name' => '=1+1', 'email' => 'ania@example.org', 'status' => 'confirmed', 'consented_at' => now()]);
        $this->actingAs($this->admin());

        $this->get(route('admin.meetupy.registrations', $this->event))->assertOk()->assertSee('ania@example.org');
        $this->post(route('admin.meetupy.registrations.attendance', [$this->event, $r->id]))->assertRedirect();
        $this->assertNotNull($r->fresh()->attended_at);
        $this->assertStringContainsString("'=1+1", $this->get(route('admin.meetupy.registrations.export', $this->event))->streamedContent());

        $this->delete(route('admin.meetupy.registrations.purge', $this->event))->assertStatus(422);
        $this->event->update(['starts_at' => now()->subDay()]);
        $this->delete(route('admin.meetupy.registrations.purge', $this->event))->assertRedirect();
        $this->assertSame(0, MeetupRegistration::count());
    }

    public function test_lista_wydarzen_w_panelu(): void
    {
        $this->meetup->registrations()->create(['name' => 'Ania', 'email' => 'ania@example.org', 'status' => 'confirmed', 'consented_at' => now()]);
        $past = Event::create(['title' => 'Dawny meetup', 'slug' => 'dawny', 'lead' => 'x', 'type' => 'wydarzenie', 'mode' => 'zdalnie', 'starts_at' => now()->subMonth(), 'is_published' => true]);
        $this->actingAs($this->admin());

        $html = $this->get(route('admin.wydarzenia.index'))->assertOk()
            ->assertSeeInOrder(['Nadchodzące', 'NextGenIT #10', 'Uczestnicy: 1 z 1', 'Zakończone', 'Dawny meetup'])->getContent();
        // Formularz zbiorczy zamyka się przed listą, a pola wyboru są z nim połączone atrybutem form.
        $bulk = substr($html, strpos($html, 'id="bulk-form"'));
        $this->assertStringNotContainsString('<form', substr($bulk, 0, strpos($bulk, '</form>')));
        $this->assertSame(2, substr_count($html, 'form="bulk-form"'));

        $this->post(route('admin.wydarzenia.bulk'), ['action' => 'archive', 'ids' => [$past->id]])->assertRedirect();
        $this->get(route('admin.wydarzenia.index', ['archived' => 1]))->assertOk()->assertSee('Archiwum')->assertSee('Dawny meetup')->assertSee('Przywróć');
    }

    public function test_strona_wydarzen_filtruje_cykle(): void
    {
        $category = \App\Models\Category::create(['name' => 'Projekty', 'slug' => 'projekty']);
        foreach (['NextGenIT' => $this->meetup, 'AGILE' => null] as $title => $meetup) {
            $project = \App\Models\Project::create(['title' => $title, 'slug' => strtolower($title), 'category_id' => $category->id, 'content' => '<p>x</p>', 'is_published' => true]);
            $meetup ??= Meetup::create(['event_id' => Event::create(['title' => 'APW', 'slug' => 'apw', 'lead' => 'x', 'type' => 'wydarzenie', 'mode' => 'zdalnie', 'starts_at' => now()->addMonth(), 'is_published' => true])->id]);
            $meetup->update(['project_id' => $project->id]);
        }

        $this->get('/wydarzenia')->assertOk()->assertSee('aria-label="Pokaż cykl"', false)->assertSee('>AGILE</button>', false)
            ->assertSee('/wydarzenia/nextgenit-10#zapisy-meetup', false)->assertSee('Zapisy trwają');
    }

    public function test_panel_wymaga_logowania(): void
    {
        $this->get(route('admin.meetupy.registrations', $this->event))->assertRedirect();
        $this->assertGuest();
    }
}
