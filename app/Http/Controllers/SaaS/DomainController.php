<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\Multitenancy\Tenant;
use App\SaaS\DomainVerifier;

class DomainController extends Controller
{
    public function __invoke(DomainVerifier $verifier)
    {
        $tenants = Tenant::query()->notArchived()->whereNotNull('domain')->orderBy('domain')->get();

        return view('saas.domains.index', [
            'tenants' => $tenants,
            'centralAddresses' => $verifier->centralAddresses(),
        ]);
    }
}
