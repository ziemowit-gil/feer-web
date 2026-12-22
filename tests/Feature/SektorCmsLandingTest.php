<?php

namespace Tests\Feature;

use App\Support\SektorCmsComparison;
use Tests\TestCase;

/** Landing sektorcms.feer.org.pl (landing/sektorcms) jest osobną stroną, ale podział na Free i Pro ma wspólny z CMS. */
class SektorCmsLandingTest extends TestCase
{
    public function test_podzial_na_free_i_pro_zgadza_sie_z_porownaniem(): void
    {
        $source = (string) file_get_contents(base_path('landing/sektorcms/public/index.php'));
        preg_match('/\$needs = \[(.*?)\];/s', $source, $block);
        preg_match_all("/'([^']+)' => (true|false)/", $block[1], $rows, PREG_SET_ORDER);
        $this->assertCount(12, $rows);

        $all = collect(SektorCmsComparison::AREAS)->flatten(1)->mapWithKeys(fn ($row) => [$row[0] => $row[2] !== null]);
        foreach ($rows as [, $name, $pro]) {
            $this->assertTrue($all->has($name), $name.': brak w porównaniu');
            $this->assertSame($all[$name], $pro === 'true', $name);
        }
    }
}
