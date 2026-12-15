<?php

namespace App\Http\Controllers\Owner;

use App\Models\MenuItem;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Regular / permanent price menu. */
class MenuItemController extends OwnerController
{
    public function __construct(private ImageService $images)
    {
    }

    public function index(Request $request)
    {
        $restaurant = $this->restaurant();
        $items = $restaurant->menuItems()->with('category')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', '%'.$s.'%'))
            ->when($request->category, fn ($q, $c) => $q->where('menu_category_id', $c))
            ->orderBy('menu_category_id')->orderBy('sort_order')->orderBy('name')
            ->paginate(24)->withQueryString();

        return view('owner.menu.index', [
            'items' => $items,
            'categories' => $restaurant->menuCategories()->get(),
        ]);
    }

    public function create()
    {
        return view('owner.menu.form', ['item' => new MenuItem(['is_available' => true, 'is_veg' => true]), 'categories' => $this->restaurant()->menuCategories()->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->images->store($request->file('image'), 'restaurants/'.$this->restaurant()->id.'/menu', 1000, 1000);
        }
        $this->restaurant()->menuItems()->create($data);

        return redirect()->route('owner.menu.index')->with('success', 'Menu item added.');
    }

    public function edit(MenuItem $menuItem)
    {
        return view('owner.menu.form', ['item' => $menuItem, 'categories' => $this->restaurant()->menuCategories()->get()]);
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->images->replace($menuItem->image_path, $request->file('image'), 'restaurants/'.$this->restaurant()->id.'/menu', 1000, 1000);
        } elseif ($request->boolean('remove_image')) {
            $this->images->delete($menuItem->image_path);
            $data['image_path'] = null;
        }
        $menuItem->update($data);

        return redirect()->route('owner.menu.index')->with('success', 'Menu item updated.');
    }

    public function toggle(MenuItem $menuItem)
    {
        $menuItem->update(['is_available' => ! $menuItem->is_available]);

        return $this->respond($menuItem->is_available ? 'Marked available.' : 'Marked unavailable.', ['state' => $menuItem->is_available]);
    }

    public function destroy(MenuItem $menuItem)
    {
        $this->images->delete($menuItem->image_path);
        $menuItem->update(['image_path' => null]);
        $menuItem->delete();

        return back()->with('success', 'Menu item deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'menu_category_id' => ['nullable', Rule::exists('menu_categories', 'id')->where('restaurant_id', $this->restaurant()->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'regular_price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'special_price' => ['nullable', 'numeric', 'min:0', 'lt:regular_price'],
            'image' => ImageService::rules(),
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], ['special_price.lt' => 'Special price must be lower than the regular price.']);

        unset($data['image']);
        $data['is_veg'] = $request->boolean('is_veg');
        $data['is_available'] = $request->boolean('is_available');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
