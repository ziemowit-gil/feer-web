<?php

namespace Tests\Feature;

use App\Support\Edition;
use App\Support\PolishTypography;
use App\Support\SektorCmsComparison;
use App\Support\ShortcodeParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SektorCmsComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_podzial_na_free_i_pro_zgadza_sie_z_edycjami(): void
    {
        config(['editions.forced' => 'free', 'editions.always_full_hosts' => []]);
        Edition::flush();

        foreach (collect(SektorCmsComparison::AREAS)->flatten(1) as [$name, , $feature]) {
            if ($feature !== null) {
                $this->assertArrayHasKey($feature, config('editions.features'), $name);
                $this->assertNotContains($feature, config('editions.feer_only'), $name);
                $this->assertFalse(Edition::allows($feature), $name.' jest w Free, a tabela mówi, że tylko w Pro');
            }
        }
        Edition::flush();
    }

    public function test_wstawka_rozwija_sie_w_dostepna_tabele(): void
    {
        $html = ShortcodeParser::render('<p>Wstęp</p><p>[sektorcms-porownanie]</p>');

        $this->assertStringNotContainsString('[sektorcms-porownanie]', $html);
        $rows = collect(SektorCmsComparison::AREAS)->flatten(1);
        $this->assertSame($rows->count(), substr_count($html, 'scope="row"'));
        $this->assertSame($rows->count(), substr_count($html, 'aria-label="Potrzebne: '));
        $this->assertStringContainsString('<caption>', $html);
        $this->assertSame(2, substr_count($html, 'role="status"'));
    }

    public function test_twarde_spacje_omijaja_znaczniki_i_wstawki(): void
    {
        $this->assertSame(
            "<a href=\"/a b\" title=\"i o\">Strona w\u{00A0}demo i\u{00A0}panel</a> do 3\u{00A0}dni, WCAG\u{00A0}2.2 [formularz:a b]",
            PolishTypography::html('<a href="/a b" title="i o">Strona w demo i panel</a> do 3 dni, WCAG 2.2 [formularz:a b]'),
        );
    }
}
