<?php

namespace Tests\Feature;

use App\Http\Middleware\ConvertHeicUploads;
use App\Http\Middleware\GuardAccountSession;
use App\Http\Middleware\RedirectPortalSubdomain;
use Illuminate\Contracts\Http\Kernel;
use Tests\TestCase;

/** Kernel nadpisuje grupy routera, gdy moduł dokłada swój middleware — te wpisy muszą to przetrwać. */
class WebMiddlewareGroupTest extends TestCase
{
    public function test_grupa_web_zawiera_middleware_kont_portali_i_zdjec(): void
    {
        $this->app->make(Kernel::class);
        $web = $this->app['router']->getMiddlewareGroups()['web'];

        foreach ([GuardAccountSession::class, RedirectPortalSubdomain::class, ConvertHeicUploads::class] as $middleware) {
            $this->assertCount(1, array_keys($web, $middleware, true), $middleware);
        }
    }
}
