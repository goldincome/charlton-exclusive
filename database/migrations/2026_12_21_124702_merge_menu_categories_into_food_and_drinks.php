<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Merge the legacy Starters / Mains / Desserts categories into a single
     * Food category and keep Drinks, so the menu has exactly two categories.
     *
     * Items keep their ids, prices and allergens; only their category changes.
     * Any other pre-existing category falls back to Food.
     */
    public function up(): void
    {
        $drinkNames = ['drink', 'drinks', 'beverage', 'beverages'];

        $foodId = $this->canonicalCategoryId('Food', ['food', 'starter', 'starters', 'main', 'mains', 'main menu', 'dessert', 'desserts'], 1);
        $drinksId = $this->canonicalCategoryId('Drinks', $drinkNames, 2);

        $categories = DB::table('menu_categories')->get();

        foreach ($categories as $category) {
            if ((int) $category->id === $foodId || (int) $category->id === $drinksId) {
                continue;
            }

            $targetId = in_array($this->normalize($category->name), $drinkNames, true) ? $drinksId : $foodId;

            DB::table('menu_items')
                ->where('menu_category_id', $category->id)
                ->update(['menu_category_id' => $targetId]);

            DB::table('menu_categories')->where('id', $category->id)->delete();
        }

        DB::table('menu_categories')->where('id', $foodId)->update([
            'name' => 'Food',
            'order' => 1,
            'active' => true,
        ]);

        DB::table('menu_categories')->where('id', $drinksId)->update([
            'name' => 'Drinks',
            'order' => 2,
            'active' => true,
        ]);
    }

    /**
     * The original split of Food items between Starters, Mains and Desserts
     * cannot be restored once merged, so this only recreates empty category
     * stubs and renames Food back to Mains.
     */
    public function down(): void
    {
        $now = now();

        foreach (['Starters', 'Desserts'] as $index => $name) {
            if (! DB::table('menu_categories')->whereRaw('LOWER(name) = ?', [$this->normalize($name)])->exists()) {
                DB::table('menu_categories')->insert([
                    'name' => $name,
                    'order' => $index + 1,
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        DB::table('menu_categories')
            ->whereRaw("LOWER(name) = 'food'")
            ->update(['name' => 'Mains', 'order' => 2]);
    }

    private function normalize(string $name): string
    {
        return strtolower(trim($name));
    }

    /**
     * @param  array<int, string>  $aliases
     */
    private function canonicalCategoryId(string $canonicalName, array $aliases, int $order): int
    {
        $normalized = array_map(fn (string $name): string => $this->normalize($name), $aliases);

        $categories = DB::table('menu_categories')
            ->orderBy('id')
            ->get()
            ->filter(fn ($category): bool => in_array($this->normalize($category->name), $normalized, true));

        $exact = $categories->first(fn ($category): bool => $this->normalize($category->name) === $this->normalize($canonicalName));

        if ($exact) {
            return (int) $exact->id;
        }

        if ($categories->isNotEmpty()) {
            return (int) $categories->first()->id;
        }

        $now = now();

        return (int) DB::table('menu_categories')->insertGetId([
            'name' => $canonicalName,
            'order' => $order,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
