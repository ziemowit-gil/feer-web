<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\ContentTemplate;
use App\Models\News;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\VolunteerAd;
use App\Support\BlockPatterns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Wygasanie treści (HasExpiry), duplikowanie gałęzi stron i szablony układów bloków. */
class ContentExpiryCloneTemplatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
    }

    /** Czas lokalny (Europe/Warsaw) bez strefy — tak zapisuje go formularz. */
    private function local(string $modify): string
    {
        return Carbon::now('Europe/Warsaw')->modify($modify)->format('Y-m-d H:i:s');
    }

    private function news(string $title, array $extra = []): News
    {
        return News::create($extra + [
            'title' => $title, 'slug' => str($title)->slug()->toString(), 'content' => '<p>Treść</p>',
            'published_at' => now()->subDays(3), 'is_published' => true,
        ]);
    }

    private function page(string $title, array $extra = []): Page
    {
        return Page::create($extra + ['title' => $title, 'slug' => str($title)->slug()->toString(), 'type' => 'standard', 'is_published' => true]);
    }

    private function ad(array $extra = []): VolunteerAd
    {
        return VolunteerAd::create($extra + [
            'title' => 'Wolontariat w klubie', 'slug' => 'wolontariat-w-klubie', 'lead' => 'Pomóż.',
            'q_beneficiaries' => 'Seniorzy.', 'q_tasks' => ['Spotkania'], 'q_mode' => 'stacjonarnie', 'q_location' => 'Kraków',
            'q_schedule' => 'Wtorki', 'q_time_commitment' => '4 h', 'q_benefits' => ['Zaświadczenie'],
            'q_how_to_apply' => 'Formularz.', 'application_url' => 'https://forms.example.com/w', 'is_published' => true,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_wpis_po_terminie_trafia_do_archiwum_albo_zostaje_z_banerem(): void
    {
        $this->news('Trwa', ['expires_at' => $this->local('+1 hour')]);
        $this->news('Do archiwum', ['expires_at' => $this->local('-1 hour')]);
        $notice = $this->news('Z banerem', ['expires_at' => $this->local('-1 hour'), 'expiry_action' => 'notice']);

        $this->assertEqualsCanonicalizing(['Trwa', 'Z banerem'], News::published()->pluck('title')->all());

        $this->get(route('news.archiwum', ['tab' => 'archiwalne']))->assertOk()->assertSee('Do archiwum')->assertDontSee('Z banerem');

        $this->get(route('news.show', $notice))->assertOk()
            ->assertSee('role="note"', false)
            ->assertSee('Uwaga: ten wpis stracił ważność')
            ->assertSee('<time datetime="', false)
            ->assertSee(Carbon::now('Europe/Warsaw')->subHour()->locale('pl')->isoFormat('D MMMM YYYY'));
    }

    public function test_oferta_wolontariatu_po_terminie_ma_baner_bez_zgloszen_i_jest_w_zakonczonych(): void
    {
        $ad = $this->ad(['closes_at' => Carbon::now('Europe/Warsaw')->subDay()->toDateString()]);

        $this->assertFalse(VolunteerAd::active()->exists());
        $this->assertTrue($ad->isClosed());

        $this->get(route('volunteer.show', $ad))->assertOk()
            ->assertSee('Uwaga: ten nabór wolontariuszy zakończył się')
            ->assertDontSee('https://forms.example.com/w', false);
        $this->get(route('news.archiwum', ['tab' => 'zakonczone']))->assertOk()->assertSee('Wolontariat w klubie');

        $ad->update(['expiry_action' => 'notice']);
        $this->assertTrue(VolunteerAd::active()->exists());

        // Dzień zamknięcia jeszcze trwa (ważne do końca dnia).
        $ad->update(['closes_at' => Carbon::now('Europe/Warsaw')->toDateString(), 'expiry_action' => 'archive']);
        $this->assertFalse($ad->fresh()->isClosed());
    }

    public function test_strona_po_terminie_znika_z_podstron_i_polecenie_ja_oznacza(): void
    {
        $parent = $this->page('Nabory');
        $this->page('Nabór 2026', ['type' => 'recruitment', 'parent_id' => $parent->id, 'expires_at' => $this->local('-2 days')]);
        $this->page('Nabór trwa', ['parent_id' => $parent->id, 'expires_at' => $this->local('+2 days')]);

        $this->assertSame(['Nabór trwa'], $parent->publishedChildren()->pluck('title')->all());
        $this->get(route('news.archiwum', ['tab' => 'zakonczone']))->assertOk()->assertSee('Nabór 2026')->assertSee('Nabór');

        $this->artisan('content:auto-archive')->assertSuccessful();
        $this->assertTrue((bool) Page::where('title', 'Nabór 2026')->value('is_archived'));
        $this->assertFalse((bool) Page::where('title', 'Nabór trwa')->value('is_archived'));

        // Przedłużenie ważności przywraca stronę z archiwum.
        $page = Page::where('title', 'Nabór 2026')->first();
        $page->update(['expires_at' => $this->local('+1 week')]);
        $this->assertFalse((bool) $page->fresh()->is_archived);
    }

    public function test_duplikuj_z_podstronami_kopiuje_drzewo_pliki_i_zamienia_tekst(): void
    {
        Storage::fake('public');
        $root = $this->page('Konkurs 2026', ['blocks' => [['type' => 'paragraph', 'attrs' => ['text' => 'Akapit']]], 'content' => '<p>Akapit</p>']);
        $child = $this->page('Regulamin konkursu 2026', ['parent_id' => $root->id]);
        $this->page('Wyniki 2026', ['parent_id' => $child->id]);
        $att = $child->attachments()->create(['label' => 'Regulamin PDF', 'order' => 0]);
        $att->addMedia(UploadedFile::fake()->create('regulamin.pdf', 20, 'application/pdf'))->toMediaCollection('file');

        $this->actingAs($this->admin())
            ->post(route('admin.podstrony.duplikuj-galaz', $root), ['zamien_z' => '2026', 'zamien_na' => '2027'])
            ->assertRedirect()->assertSessionHas('status');

        $copy = Page::where('title', 'Konkurs 2027')->firstOrFail();
        $this->assertFalse($copy->is_published);
        $this->assertNotSame($root->slug, $copy->slug);
        $this->assertSame('Akapit', $copy->blocks[0]['attrs']['text']);
        $childCopy = Page::where('title', 'Regulamin konkursu 2027')->firstOrFail();
        $this->assertSame($copy->id, $childCopy->parent_id);
        $this->assertFalse($childCopy->is_published);
        $this->assertSame($childCopy->id, Page::where('title', 'Wyniki 2027')->value('parent_id'));
        $copiedAtt = $childCopy->attachments()->first();
        $this->assertSame('Regulamin PDF', $copiedAtt->label);
        $this->assertNotNull($copiedAtt->getFirstMedia('file'));
        $this->assertNotSame($att->getFirstMedia('file')->id, $copiedAtt->getFirstMedia('file')->id);
        // Oryginał bez zmian.
        $this->assertSame(3, Page::where('title', 'like', '%2026%')->count());
    }

    public function test_uklad_strony_jako_szablon_i_wybor_przy_tworzeniu(): void
    {
        $admin = $this->admin();
        $page = $this->page('Projekt UE', ['blocks' => [
            ['type' => 'heading', 'attrs' => ['text' => 'Cel projektu', 'level' => 2]],
            ['type' => 'paragraph', 'attrs' => ['text' => 'Opis celu']],
        ], 'content' => '<h2>Cel projektu</h2><p>Opis celu</p>']);

        $this->actingAs($admin)
            ->post(route('admin.podstrony.zapisz-szablon', $page), ['name' => 'Karta projektu', 'description' => 'Cel i opis'])
            ->assertRedirect()->assertSessionHas('status');

        $template = ContentTemplate::where('name', 'Karta projektu')->firstOrFail();
        $this->assertSame('page', $template->type);
        $this->assertSame(2, $template->blockCount());
        $this->assertStringContainsString('Opis celu', $template->data['content']);

        $this->actingAs($admin)->put(route('admin.szablony.update', $template), ['name' => 'Karta Projektu Unijnego', 'description' => 'Logotypy, cel'])
            ->assertRedirect();
        $this->assertSame('Logotypy, cel', $template->fresh()->description);

        $this->actingAs($admin)->get(route('admin.szablony.manage'))->assertOk()
            ->assertSee('Nowa strona z tym szablonem')->assertSee('uklad=szablon%3A'.$template->id, false);

        // Strona bez bloków nie zapisze się jako szablon.
        $plain = $this->page('Zwykła', ['content' => '<p>HTML</p>']);
        $this->actingAs($admin)->post(route('admin.podstrony.zapisz-szablon', $plain), ['name' => 'X'])->assertSessionHas('error');
    }

    public function test_formularze_panelu_maja_pola_waznosci(): void
    {
        $admin = $this->admin();
        $news = $this->news('Ogłoszenie o konkursie');
        foreach ([route('admin.newsy.edit', [$news, 'osadzony' => 1]), route('admin.podstrony.create', ['klasyczny' => 1]), route('admin.praca.create'), route('admin.wolontariat.create')] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()
                ->assertSee('Po terminie ważności')->assertSee('name="expiry_action"', false);
        }
        $page = $this->page('Regulamin konkursu');
        $this->actingAs($admin)->get(route('admin.podstrony.edit', [$page, 'klasyczny' => 1]))->assertOk()->assertSee('name="expires_at"', false);
    }

    public function test_wbudowany_wzorzec_karty_projektu_unijnego(): void
    {
        $pattern = BlockPatterns::find('karta-projektu-unijnego');
        $this->assertNotNull($pattern);
        $blocks = \App\Support\BlockRenderer::normalize($pattern['blocks']);
        $this->assertSame(count($pattern['blocks']), count($blocks));
        $html = \App\Support\BlockRenderer::render($blocks);
        $this->assertStringContainsString('Harmonogram', $html);
        $this->assertStringContainsString('Cel projektu', $html);
    }
}
