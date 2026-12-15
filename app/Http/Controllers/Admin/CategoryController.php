<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories', ['categories' => RestaurantCategory::withCount('restaurants')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        RestaurantCategory::create($this->validated($request));

        return back()->with('success', 'Category created.');
    }

    public function update(Request $request, RestaurantCategory $category)
    {
        $category->update($this->validated($request, $category->id));

        return back()->with('success', 'Category updated.');
    }

    public function destroy(RestaurantCategory $category)
    {
        if ($category->restaurants()->exists()) {
            return back()->with('error', 'This category is used by restaurants. Deactivate it instead.');
        }
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?int $ignore = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('restaurant_categories', 'name')->ignore($ignore)],
            'icon' => ['nullable', 'string', 'max:60', 'regex:/^fa-[a-z0-9\-]+$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], ['icon.regex' => 'Use a Font Awesome icon name like fa-pizza-slice.']);
        $data['slug'] = Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
