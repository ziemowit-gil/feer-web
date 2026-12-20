<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\SaaS\Models\Activity;
use App\SaaS\Models\LandlordUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function index()
    {
        return view('saas.admins.index', ['admins' => LandlordUser::query()->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique(LandlordUser::class, 'email')],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $admin = LandlordUser::query()->create($data + ['is_active' => true]);
        Activity::record('admin.created', "Dodano osobę do panelu: {$admin->email}");

        return back()->with('status', 'Dodano osobę do panelu.');
    }

    public function toggle(LandlordUser $admin)
    {
        if ($admin->is(Auth::guard('landlord')->user())) {
            return back()->with('error', 'Nie możesz odebrać dostępu samemu sobie.');
        }

        $admin->update(['is_active' => ! $admin->is_active]);
        Activity::record('admin.toggled', ($admin->is_active ? 'Przywrócono' : 'Odebrano').' dostęp do panelu: '.$admin->email);

        return back()->with('status', $admin->is_active ? 'Przywrócono dostęp.' : 'Odebrano dostęp.');
    }
}
