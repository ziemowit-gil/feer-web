<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Bip\Support\BipRoles;
use Modules\Bip\Support\BipSchema;
use Modules\Bip\Support\SubjectMenu;

/**
 * Panel → Redaktorzy BIP (administrator): kto ma jaką rolę w BIP i do których działów jest przypisany.
 * Rolę osoby (Edytor BIP, Edytor BIP+, administrator) zmienia się w Użytkownikach; tu — działy.
 */
final class BipEditorController extends Controller
{
    public function index()
    {
        $this->authorizeAdmin();
        $users = User::orderBy('name')->get()->filter(fn (User $u) => $u->isAdmin() || $u->canAccessModule('bip'))->values();

        return view('bip::admin.editors.index', [
            'users' => $users,
            'options' => SubjectMenu::options(),
            'assigned' => $users->mapWithKeys(fn (User $u) => [$u->id => BipRoles::assignedCategoryIds($u)]),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', Rule::exists('bip_categories', 'id')->where('site_id', \App\Models\SiteSetting::current()->id)],
        ]);
        BipRoles::assign($user, $data['categories'] ?? []);

        return redirect()->route('admin.bip-redaktorzy.index')->with('status', 'Zapisano działy BIP: '.$user->name.'.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(BipSchema::hasTable('bip_editor_categories') && SubjectMenu::available(), 404);
        abort_unless(BipRoles::canManageEditors(auth()->user()), 403);
    }
}
