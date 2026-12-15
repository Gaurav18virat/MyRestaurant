<?php

namespace App\Http\Controllers\Owner;

use App\Models\MenuCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuCategoryController extends OwnerController
{
    public function index()
    {
        return view('owner.menu.categories', [
            'categories' => $this->restaurant()->menuCategories()->withCount('items')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->restaurant()->menuCategories()->create($data);

        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, MenuCategory $menuCategory)
    {
        $menuCategory->update($this->validated($request, $menuCategory->id));

        return back()->with('success', 'Category updated.');
    }

    public function destroy(MenuCategory $menuCategory)
    {
        $menuCategory->delete(); // items keep existing, category set to null

        return back()->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?int $ignore = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100',
                Rule::unique('menu_categories', 'name')->where('restaurant_id', $this->restaurant()->id)->ignore($ignore)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
