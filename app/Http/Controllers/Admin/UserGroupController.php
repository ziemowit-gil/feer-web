<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\UserGroup;
use App\Support\EditorPermissions;
use App\Support\NewsletterPermissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Panel admin: zarządzanie grupami użytkowników i ich uprawnieniami do modułów panelu.
 *
 * Metody: index(), create(), store(), edit(), update(), destroy().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class UserGroupController extends Controller
{
    /** Wyświetla listę grup użytkowników z liczbą przypisanych osób. */
    public function index()
    {
        $groups = UserGroup::withCount('users')->orderBy('name')->get();

        return view('admin.user-groups.index', compact('groups'));
    }

    /** Wyświetla formularz tworzenia nowej grupy użytkowników. */
    public function create()
    {
        return view('admin.user-groups.form', ['group' => new UserGroup, 'categories' => \App\Models\Category::orderBy('order')->orderBy('name')->get()]);
    }

    /** Tworzy nową grupę użytkowników z wybranymi uprawnieniami do modułów. */
    public function store(Request $request)
    {
        UserGroup::create($this->validated($request));

        return redirect()->route('admin.grupy.index')->with('status', 'Grupa została utworzona.');
    }

    /** Wyświetla formularz edycji grupy użytkowników. */
    public function edit(UserGroup $group)
    {
        return view('admin.user-groups.form', ['group' => $group, 'categories' => \App\Models\Category::orderBy('order')->orderBy('name')->get()]);
    }

    /** Aktualizuje uprawnienia do modułów i flagę zatwierdzania treści grupy. */
    public function update(Request $request, UserGroup $group)
    {
        $group->update($this->validated($request));

        return redirect()->route('admin.grupy.index')->with('status', 'Grupa została zaktualizowana.');
    }

    /** Usuwa grupę, odłączając jej użytkowników (user_group_id → null). */
    public function destroy(UserGroup $group)
    {
        $group->users()->update(['user_group_id' => null]);
        $group->delete();

        return redirect()->route('admin.grupy.index')->with('status', 'Grupa została usunięta.');
    }

    /** Pomoc do uprawnień grup: pola zablokowane, gałęzie stron, foldery plików, łączenie grup. */
    public function help()
    {
        return view('admin.user-groups.help');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'modules' => ['sometimes', 'array'],
            'modules.*' => ['string', Rule::in([...array_keys(SiteSetting::MODULES), ...NewsletterPermissions::keys()])],
            'can_approve' => ['sometimes', 'boolean'],
            'own_content_only' => ['sometimes', 'boolean'],
            'project_category_ids' => ['sometimes', 'array'],
            'project_category_ids.*' => ['integer', 'exists:categories,id'],
            'page_ids' => ['sometimes', 'array'],
            'page_ids.*' => ['integer', 'exists:pages,id'],
            // Edytor treści: dozwolone typy bloków (wszystkie albo wybrane) i pola, których grupa nie zmienia.
            'block_types_mode' => ['nullable', Rule::in(['all', 'some'])],
            'block_types' => ['sometimes', 'array', Rule::requiredIf($request->input('block_types_mode') === 'some')],
            'block_types.*' => ['string', Rule::in(array_keys(EditorPermissions::blockTypeOptions()))],
            'locked_fields' => ['sometimes', 'array'],
            'locked_fields.*' => ['string', Rule::in(array_keys(EditorPermissions::LOCKABLE_FIELDS))],
            // Punkty montowania plików: foldery Multimediów widoczne dla grupy.
            'media_folder_ids' => ['sometimes', 'array'],
            'media_folder_ids.*' => ['integer', 'exists:media_folders,id'],
        ], [
            'block_types.required' => 'Zaznacz co najmniej jeden typ bloku albo wybierz „Wszystkie bloki”.',
        ]);

        $data['modules'] = $data['modules'] ?? [];
        $data['can_approve'] = $request->boolean('can_approve');
        $data['own_content_only'] = $request->boolean('own_content_only');
        $data['project_category_ids'] = array_values(array_map('intval', $data['project_category_ids'] ?? [])) ?: null;
        $data['page_ids'] = array_values(array_map('intval', $data['page_ids'] ?? [])) ?: null;
        if (\Illuminate\Support\Facades\Schema::hasColumn('user_groups', 'block_types')) {
            $data['block_types'] = ($data['block_types_mode'] ?? 'all') === 'some' ? array_values($data['block_types'] ?? []) : null;
            $data['locked_fields'] = array_values($data['locked_fields'] ?? []) ?: null;
        } else {
            unset($data['block_types'], $data['locked_fields']); // kod przed migracją
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('user_groups', 'media_folder_ids')) {
            $data['media_folder_ids'] = array_values(array_map('intval', $data['media_folder_ids'] ?? [])) ?: null;
        } else {
            unset($data['media_folder_ids']); // kod przed migracją
        }
        unset($data['block_types_mode']);

        return $data;
    }
}
