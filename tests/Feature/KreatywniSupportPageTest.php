<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** „Wesprzyj nas” (/wsparcie) w szablonie kreatywni: teksty sekcji „Jak wesprzeć”, KRS i konto, bez treści FEER. */
class KreatywniSupportPageTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        parent::tearDown();
    }

    public function test_strona_wsparcia_kreatywnych(): void
    {
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        SiteSetting::current()->forceFill(['site_template' => 'kreatywni', 'krs_number' => '0000123456', 'nip_number' => '6762669006',
            'bank_account_number' => '12 3456 7890 1234 5678 9012 3456', 'contact_email' => 'fundacja@knc.org.pl'])->save();
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();

        $page = $this->get(route('support.show'))->assertOk()->getContent();
        $this->assertStringContainsString('class="kc-page-head"', $page);
        $this->assertStringContainsString('Jak możesz wesprzeć nasze działania?', $page);
        $this->assertStringNotContainsString('1,5% podatku', $page, 'Bez statusu OPP nie ma kafelka 1,5%.');
        $this->assertStringContainsString('0000123456', $page);
        $this->assertStringContainsString('6762669006', $page);
        $this->assertStringContainsString('Dane fundacji', $page);
        $this->assertStringContainsString('12 3456 7890 1234 5678 9012 3456', $page);
        $this->assertStringContainsString('mailto:fundacja@knc.org.pl', $page);
        $this->assertStringContainsString('href="'.url('/').'#oferta"', $page);
        $this->assertStringNotContainsString('dysfunkcją wzroku', $page);
        $this->assertSame(1, substr_count($page, '<h1'));

        $this->get('/')->assertOk()->assertSee(route('support.show'), false);
    }
}
