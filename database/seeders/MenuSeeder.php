<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = [
            'Food' => [
                ['name' => 'Soup of the Day', 'description' => 'Ask your server for today\'s soup, served with crusty bread.', 'price' => 750, 'allergens' => ['cereals_containing_gluten', 'milk', 'celery']],
                ['name' => 'Prawn Cocktail', 'description' => 'Chilled king prawns, Marie Rose sauce, lemon and brown bread.', 'price' => 950, 'allergens' => ['crustaceans', 'eggs', 'cereals_containing_gluten', 'mustard']],
                ['name' => 'Baked Camembert', 'description' => 'Whole baked Camembert with garlic, rosemary and toasted sourdough.', 'price' => 1100, 'allergens' => ['milk', 'cereals_containing_gluten']],
                ['name' => 'Chargrilled Sirloin', 'description' => '28-day aged beef, hand-cut chips, roast tomato and peppercorn sauce.', 'price' => 2850, 'allergens' => ['milk', 'cereals_containing_gluten', 'mustard', 'sulphur_dioxide']],
                ['name' => 'Beer-Battered Haddock', 'description' => 'With triple-cooked chips, mushy peas and tartare sauce.', 'price' => 1850, 'allergens' => ['fish', 'cereals_containing_gluten', 'eggs', 'mustard']],
                ['name' => 'Wild Mushroom Risotto', 'description' => 'Arborio rice, woodland mushrooms, truffle oil and aged parmesan.', 'price' => 1650, 'allergens' => ['milk', 'sulphur_dioxide']],
                ['name' => 'Sticky Toffee Pudding', 'description' => 'Warm date sponge, toffee sauce and clotted cream.', 'price' => 750, 'allergens' => ['milk', 'eggs', 'cereals_containing_gluten']],
                ['name' => 'Dark Chocolate Tart', 'description' => '70% chocolate ganache, salted caramel and crème fraîche.', 'price' => 800, 'allergens' => ['milk', 'eggs', 'cereals_containing_gluten', 'soya']],
            ],
            'Drinks' => [
                ['name' => 'House Red (175ml)', 'description' => 'A smooth, medium-bodied red from the house cellar.', 'price' => 650, 'allergens' => ['sulphur_dioxide']],
                ['name' => 'House White (175ml)', 'description' => 'Crisp and dry with notes of green apple and citrus.', 'price' => 650, 'allergens' => ['sulphur_dioxide']],
                ['name' => 'Sparkling Water', 'description' => 'Chilled sparkling mineral water, served with lime.', 'price' => 350, 'allergens' => []],
            ],
        ];

        $order = 1;

        foreach ($menu as $categoryName => $items) {
            $category = MenuCategory::query()->firstOrCreate(
                ['name' => $categoryName],
                ['order' => $order, 'active' => true]
            );

            $order++;

            foreach ($items as $item) {
                $menuItem = MenuItem::query()->withTrashed()->firstOrCreate(
                    ['menu_category_id' => $category->id, 'name' => $item['name']],
                    [
                        'description' => $item['description'],
                        'price' => $item['price'],
                        'active' => true,
                    ]
                );

                if ($menuItem->trashed()) {
                    $menuItem->restore();
                }

                foreach ($item['allergens'] as $allergen) {
                    $menuItem->allergenFlags()->firstOrCreate(['allergen' => $allergen]);
                }
            }
        }

        $this->command->info('Sample menu seeded successfully.');
    }
}
