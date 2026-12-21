<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\StorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function __construct(private StorageService $storage) {}

    public function index(): View
    {
        return view('admin.menu.index', [
            'categories' => MenuCategory::query()
                ->with(['items.allergenFlags'])
                ->orderBy('order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function createCategory(): View
    {
        return view('admin.menu.category-form', [
            'category' => new MenuCategory(['active' => true]),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        MenuCategory::query()->create($this->validatedCategory($request));

        return redirect()->route('admin.menu.index')->with('status', 'Menu category created.');
    }

    public function editCategory(MenuCategory $category): View
    {
        return view('admin.menu.category-form', [
            'category' => $category,
        ]);
    }

    public function updateCategory(Request $request, MenuCategory $category): RedirectResponse
    {
        $category->update($this->validatedCategory($request));

        return redirect()->route('admin.menu.index')->with('status', 'Menu category updated.');
    }

    public function destroyCategory(MenuCategory $category): RedirectResponse
    {
        if ($category->items()->exists()) {
            return back()->with('status', 'Move or delete the items in "'.$category->name.'" before deleting the category.');
        }

        $category->delete();

        return back()->with('status', 'Menu category deleted.');
    }

    public function createItem(Request $request): View
    {
        return view('admin.menu.item-form', [
            'item' => new MenuItem([
                'active' => true,
                'menu_category_id' => $request->integer('menu_category_id') ?: null,
            ]),
            'categories' => MenuCategory::query()->orderBy('order')->orderBy('name')->get(),
            'allergens' => MenuItem::ALLERGENS,
        ]);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $this->validatedItem($request);

        DB::transaction(function () use ($request, $data): void {
            $item = MenuItem::query()->create([
                'menu_category_id' => $data['menu_category_id'],
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'price' => $this->priceInPence($data['price']),
                'discount_exempt' => $data['discount_exempt'],
                'active' => $data['active'],
            ]);

            $this->syncAllergens($item, $data['allergens'] ?? []);
            $this->storeImage($request, $item);
        });

        return redirect()->route('admin.menu.index')->with('status', 'Menu item created.');
    }

    public function editItem(MenuItem $item): View
    {
        return view('admin.menu.item-form', [
            'item' => $item->load('allergenFlags'),
            'categories' => MenuCategory::query()->orderBy('order')->orderBy('name')->get(),
            'allergens' => MenuItem::ALLERGENS,
        ]);
    }

    public function updateItem(Request $request, MenuItem $item): RedirectResponse
    {
        $data = $this->validatedItem($request);

        DB::transaction(function () use ($request, $data, $item): void {
            $attributes = [
                'menu_category_id' => $data['menu_category_id'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price' => $this->priceInPence($data['price']),
                'discount_exempt' => $data['discount_exempt'],
                'active' => $data['active'],
            ];

            if (filled($data['slug'] ?? null)) {
                $attributes['slug'] = $data['slug'];
            }

            $item->update($attributes);

            $this->syncAllergens($item, $data['allergens'] ?? []);
            $this->storeImage($request, $item);
        });

        return redirect()->route('admin.menu.index')->with('status', 'Menu item updated.');
    }

    public function destroyItem(MenuItem $item): RedirectResponse
    {
        if ($item->foodOrderItems()->exists() || $item->invitationFoodItems()->exists()) {
            $item->update(['active' => false]);

            return back()->with('status', 'This item appears on existing orders, so it was marked inactive instead of being deleted.');
        }

        $this->storage->delete($item->image_path);
        $item->delete();

        return back()->with('status', 'Menu item removed.');
    }

    /**
     * @return array{name: string, order: int, active: bool}
     */
    private function validatedCategory(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'order' => ['nullable', 'integer', 'min:0'],
            'active' => ['boolean'],
        ]);

        return [
            'name' => $data['name'],
            'order' => (int) ($data['order'] ?? 0),
            'active' => $request->boolean('active'),
        ];
    }

    /**
     * @return array{menu_category_id: int, name: string, slug: ?string, description: ?string, price: string, discount_exempt: bool, active: bool, allergens: array<int, string>}
     */
    private function validatedItem(Request $request): array
    {
        $itemId = $request->route('item') instanceof MenuItem ? $request->route('item')->id : null;

        $data = $request->validate([
            'menu_category_id' => ['required', 'exists:menu_categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:160', Rule::unique('menu_items', 'slug')->ignore($itemId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'discount_exempt' => ['boolean'],
            'active' => ['boolean'],
            'allergens' => ['nullable', 'array'],
            'allergens.*' => ['string', Rule::in(MenuItem::ALLERGENS)],
            'image' => ['nullable', 'image', 'max:10240'],
            'remove_image' => ['boolean'],
        ]);

        return [
            'menu_category_id' => (int) $data['menu_category_id'],
            'name' => $data['name'],
            'slug' => filled($data['slug'] ?? null) ? Str::slug($data['slug']) : null,
            'description' => $data['description'] ?? null,
            'price' => (string) $data['price'],
            'discount_exempt' => $request->boolean('discount_exempt'),
            'active' => $request->boolean('active'),
            'allergens' => array_values($data['allergens'] ?? []),
        ];
    }

    private function priceInPence(string|int|float $price): int
    {
        return (int) round(((float) $price) * 100);
    }

    /**
     * @param  array<int, string>  $allergens
     */
    private function syncAllergens(MenuItem $item, array $allergens): void
    {
        $item->allergenFlags()->delete();

        foreach (array_unique($allergens) as $allergen) {
            $item->allergenFlags()->create(['allergen' => $allergen]);
        }
    }

    private function storeImage(Request $request, MenuItem $item): void
    {
        if ($request->hasFile('image')) {
            $this->storage->delete($item->image_path);

            $stored = $this->storage->storeImage($request->file('image'), 'public/menu');
            $item->update(['image_path' => $stored['path']]);

            return;
        }

        if ($request->boolean('remove_image') && $item->image_path) {
            $this->storage->delete($item->image_path);
            $item->update(['image_path' => null]);
        }
    }
}
