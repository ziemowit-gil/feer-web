<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Bip\Models\BipCategory;
use Modules\Bip\Support\BipRoles;
use Modules\Bip\Support\SubjectMenu;

/** Panel → Działy BIP: menu przedmiotowe (drzewo działów) bieżącej witryny. */
final class BipCategoryController extends Controller
{
    public function index()
    {
        $this->authorizeManage();
        SubjectMenu::ensureDefaults();

        return view('bip::admin.categories.index', [
            'tree' => SubjectMenu::tree(),
            'counts' => SubjectMenu::counts(),
            'options' => SubjectMenu::options(),
            'category' => new BipCategory,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeManage();
        $category = BipCategory::create($this->validated($request));

        return redirect()->route('admin.bip-dzialy.index')->with('status', 'Dodano dział „'.$category->name.'”.');
    }

    public function edit(BipCategory $category)
    {
        $this->authorizeManage();
        $this->ensureSite($category);
        $exclude = $category->descendantIds();

        return view('bip::admin.categories.edit', [
            'category' => $category,
            'options' => array_diff_key(SubjectMenu::options(), array_flip($exclude)),
        ]);
    }

    public function update(Request $request, BipCategory $category)
    {
        $this->authorizeManage();
        $this->ensureSite($category);
        $data = $this->validated($request, $category);
        abort_if(in_array((int) ($data['parent_id'] ?? 0), $category->descendantIds(), true), 422, 'Dział nie może być własnym poddziałem.');
        $category->update($data);

        return redirect()->route('admin.bip-dzialy.index')->with('status', 'Zapisano dział „'.$category->name.'”.');
    }

    public function destroy(BipCategory $category)
    {
        $this->authorizeManage();
        $this->ensureSite($category);

        if ($category->children()->exists() || $category->documents()->withTrashed()->exists()) {
            return back()->with('status', 'Dział „'.$category->name.'” ma poddziały albo dokumenty (także archiwalne) — nie można go usunąć. Przenieś je najpierw.');
        }
        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.bip-dzialy.index')->with('status', 'Usunięto pusty dział „'.$name.'”.');
    }

    private function validated(Request $request, ?BipCategory $category = null): array
    {
        $siteId = \App\Models\SiteSetting::current()->id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash'],
            'parent_id' => ['nullable', 'integer', Rule::exists('bip_categories', 'id')->where('site_id', $siteId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'order' => ['nullable', 'integer', 'min:0'],
        ], [], ['name' => 'nazwa', 'parent_id' => 'dział nadrzędny', 'description' => 'opis', 'order' => 'kolejność']);

        $slug = Str::slug(($data['slug'] ?? '') ?: $data['name']) ?: 'dzial';
        $base = $slug;
        $i = 2;
        while (BipCategory::forCurrentSite()->where('slug', $slug)->when($category, fn ($q) => $q->whereKeyNot($category->id))->exists()) {
            $slug = $base.'-'.$i++;
        }
        $data['slug'] = $slug;
        $data['order'] = (int) ($data['order'] ?? 0);
        $data['is_required'] = $request->boolean('is_required');
        $data['parent_id'] = $data['parent_id'] ?? null;

        return $data;
    }

    private function authorizeManage(): void
    {
        abort_unless(SubjectMenu::available(), 404);
        abort_unless(BipRoles::canManageMenu(auth()->user()), 403);
    }

    private function ensureSite(BipCategory $category): void
    {
        abort_unless((int) $category->site_id === (int) \App\Models\SiteSetting::current()->id, 404);
    }
}
