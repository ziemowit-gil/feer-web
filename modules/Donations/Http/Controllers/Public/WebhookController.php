<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Public;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Donations\Services\WebhookProcessor;
use Symfony\Component\HttpFoundation\Response;

class WebhookController extends Controller
{
    public function __invoke(string $gateway, Request $request, WebhookProcessor $processor): Response
    {
        return $processor->handle($gateway, $request);
    }
}
