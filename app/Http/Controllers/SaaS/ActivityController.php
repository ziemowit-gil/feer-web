<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\Multitenancy\Tenant;
use App\SaaS\Models\Activity;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function __invoke(Request $request)
    {
        $query = Activity::query()->with(['tenant', 'user'])->latest('id');

        if ($tenantId = $request->integer('instalacja')) {
            $query->where('tenant_id', $tenantId);
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('description', 'like', "%{$search}%")->orWhere('action', 'like', "%{$search}%"));
        }

        return view('saas.activities.index', [
            'activities' => $query->paginate(50)->withQueryString(),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
