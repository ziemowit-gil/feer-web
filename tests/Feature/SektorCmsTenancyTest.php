<?php

namespace Tests\Feature;

use App\Http\Middleware\MountTenant;
use App\Multitenancy\DomainOrPathTenantFinder;
use App\Multitenancy\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SektorCmsTenancyTest extends TestCase
{
    private string $landlordDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->landlordDb = tempnam(sys_get_temp_dir(), 'landlord').'.sqlite';
        touch($this->landlordDb);

        config([
            'sektorcms.tenancy' => true,
            'sektorcms.central_domain' => 'app.sektorcms.pl',
            'database.connections.landlord' => ['driver' => 'sqlite', 'database' => $this->landlordDb, 'prefix' => ''],
            'database.connections.tenant' => ['driver' => 'sqlite', 'database' => null, 'prefix' => ''],
            'multitenancy.landlord_database_connection_name' => 'landlord',
            'multitenancy.tenant_database_connection_name' => 'tenant',
        ]);

        Artisan::call('migrate', ['--database' => 'landlord', '--path' => 'database/migrations/landlord', '--force' => true]);

        Tenant::query()->create(['name' => 'Fundacja A', 'slug' => 'fundacja-a', 'database' => $this->landlordDb.'-a', 'is_active' => true]);
        Tenant::query()->create(['name' => 'Fundacja B', 'slug' => 'fundacja-b', 'domain' => 'fundacjab.pl', 'database' => $this->landlordDb.'-b', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Tenant::forgetCurrent();
        @unlink($this->landlordDb);
        parent::tearDown();
    }

    private function hit(string $url): array
    {
        $request = Request::create($url);
        app()->instance('request', $request);
        $middleware = new MountTenant;
        $seen = [];

        $response = $middleware->handle($request, function (Request $r) use (&$seen) {
            $seen = ['path' => $r->getPathInfo(), 'url' => url('/aktualnosci'), 'tenant' => Tenant::current()?->slug];

            return response('ok');
        });

        $middleware->terminate($request, $response);

        return [$response, $seen];
    }

    public function test_tenant_found_by_path_on_central_domain_is_mounted_under_prefix(): void
    {
        [$response, $seen] = $this->hit('https://app.sektorcms.pl/fundacja-a/aktualnosci?x=1');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('fundacja-a', $seen['tenant']);
        $this->assertSame('/aktualnosci', $seen['path']);
        $this->assertSame('https://app.sektorcms.pl/fundacja-a/aktualnosci', $seen['url']);
    }

    public function test_tenant_found_by_own_domain(): void
    {
        [$response, $seen] = $this->hit('https://fundacjab.pl/kontakt');

        $this->assertSame('fundacja-b', $seen['tenant']);
        $this->assertSame('/kontakt', $seen['path']);
        $this->assertSame('https://fundacjab.pl/aktualnosci', $seen['url']);
    }

    public function test_path_address_of_tenant_with_domain_redirects_to_domain(): void
    {
        [$response] = $this->hit('https://app.sektorcms.pl/fundacja-b/kontakt?a=1');

        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame('https://fundacjab.pl/kontakt?a=1', $response->headers->get('Location'));
    }

    public function test_unknown_tenant_is_404_and_central_root_is_landing(): void
    {
        [$landing] = $this->hit('https://app.sektorcms.pl/');
        $this->assertSame(200, $landing->getStatusCode());

        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        $this->hit('https://app.sektorcms.pl/nie-ma-takiej/');
    }

    public function test_tenant_switches_database_files_and_session_cookie(): void
    {
        Tenant::query()->where('slug', 'fundacja-a')->first()->makeCurrent();

        $this->assertSame($this->landlordDb.'-a', config('database.connections.tenant.database'));
        $this->assertStringEndsWith('app/tenants/fundacja-a', config('filesystems.disks.local.root'));
        $this->assertSame('sektorcms_fundacja_a_session', config('session.cookie'));
        $this->assertSame('/fundacja-a', config('session.path'));
    }

    public function test_domain_command_attaches_and_removes_domain(): void
    {
        $this->artisan('sektorcms:tenant-domain', ['slug' => 'fundacja-a', 'domain' => 'https://www.Fundacja-A.org.pl/'])->assertSuccessful();
        $this->assertSame('www.fundacja-a.org.pl', Tenant::query()->where('slug', 'fundacja-a')->value('domain'));

        $this->artisan('sektorcms:tenant-domain', ['slug' => 'fundacja-a', 'domain' => 'fundacjab.pl'])->assertFailed();
        $this->artisan('sektorcms:tenant-domain', ['slug' => 'fundacja-a', '--remove' => true])->assertSuccessful();
        $this->assertNull(Tenant::query()->where('slug', 'fundacja-a')->value('domain'));
    }

    public function test_reserved_and_invalid_slugs_are_rejected(): void
    {
        $this->assertFalse(Tenant::isValidSlug('admin'));
        $this->assertFalse(Tenant::isValidSlug('Zła nazwa'));
        $this->assertTrue(Tenant::isValidSlug('fundacja-c'));
        $this->assertNull(app(DomainOrPathTenantFinder::class)->findForRequest(Request::create('https://app.sektorcms.pl/admin')));
    }
}
