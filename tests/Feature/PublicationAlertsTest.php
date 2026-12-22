<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Support\SpamGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Formularz „Powiadomimy Cię o nowych publikacjach” na stronie Działalności wydawniczej: zgłoszenie idzie do Mautica. */
class PublicationAlertsTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        SiteSetting::current()->update(['newsletter_mautic_url' => 'https://mautic.test/']);
        config(['services.mautic.publications_form' => 7, 'services.mautic.publications_form_name' => 'publikacje']);
        $this->project = Project::create([
            'title' => 'Działalność wydawnicza', 'slug' => 'wydawnictwa', 'kind' => 'publishing', 'is_published' => true, 'content' => '<p>x</p>',
            'category_id' => Category::create(['name' => 'Edukacja', 'slug' => 'edukacja'])->id,
        ]);
    }

    private function send(array $data = [])
    {
        return $this->post(route('projects.publication-alerts', $this->project), $data + [
            'email' => 'jan@example.org', 'first_name' => 'Jan', 'consent' => '1', SpamGuard::ANSWER_FIELD => '8',
            SpamGuard::TOKEN_FIELD => Crypt::encryptString(json_encode(['t' => now()->subSeconds(10)->timestamp, 'a' => 8])),
        ]);
    }

    public function test_zgloszenie_trafia_do_mautica(): void
    {
        Http::fake(['mautic.test/*' => Http::response(['success' => 1])]);
        $this->get(route('projects.show', $this->project))->assertOk()->assertSee('Powiadomimy Cię o nowych publikacjach');

        $this->send()->assertRedirect(route('projects.show', $this->project).'#powiadomienia')->assertSessionHas('publication_alerts_sent');

        Http::assertSent(fn ($r) => $r->url() === 'https://mautic.test/form/submit?formId=7&ajax=1'
            && $r['mauticform']['email'] === 'jan@example.org' && $r['mauticform']['zgoda'] === ['tak'] && $r['mauticform']['formName'] === 'publikacje');
        $this->get(route('projects.show', $this->project))->assertSee('Sprawdź skrzynkę i kliknij link');
    }

    public function test_bez_zgody_z_bledna_odpowiedzia_i_od_bota_nic_nie_wychodzi(): void
    {
        Http::fake();
        $this->send(['consent' => null])->assertSessionHasErrorsIn('publicationAlerts', 'consent');
        $this->send(['email' => 'zly'])->assertSessionHasErrorsIn('publicationAlerts', 'email');
        $this->send([SpamGuard::ANSWER_FIELD => '5'])->assertSessionHasErrorsIn('publicationAlerts', 'spam');
        $this->send([SpamGuard::HONEYPOT_FIELD => 'http://spam'])->assertSessionHas('publication_alerts_sent');
        Http::assertNothingSent();
    }

    public function test_odmowa_mautica_pokazuje_blad(): void
    {
        Http::fake(['mautic.test/*' => Http::response(['success' => 0, 'validationErrors' => ['email' => ['x']]])]);
        $this->followingRedirects();
        $this->send()->assertOk()->assertSee('Nie udało się zapisać adresu')->assertSee('value="jan@example.org"', false)->assertDontSee('Sprawdź skrzynkę i kliknij link');
    }

    public function test_bez_ustawionego_formularza_i_w_zwyklym_dzialaniu_go_nie_ma(): void
    {
        config(['services.mautic.publications_form' => null]);
        $this->get(route('projects.show', $this->project))->assertOk()->assertDontSee('id="powiadomienia"', false);
        $this->send()->assertNotFound();

        config(['services.mautic.publications_form' => 7]);
        $this->project->update(['kind' => 'project']);
        $this->send()->assertNotFound();
    }
}
