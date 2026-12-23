<?php

namespace Tests\Feature;

use App\Models\FoodOrder;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminMenuManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin']);
    }

    public function test_admin_can_create_item_with_price_in_food_category(): void
    {
        $this->actingAs($this->admin());

        $category = MenuCategory::query()->firstOrCreate(
            ['name' => 'Food'],
            ['order' => 1, 'active' => true]
        );

        $this->post(route('admin.menu.items.store'), [
            'menu_category_id' => $category->id,
            'name' => 'Soup of the Day',
            'description' => 'With crusty bread.',
            'price' => '8.50',
            'allergens' => ['celery', 'cereals_containing_gluten'],
            'discount_exempt' => '1',
            'active' => '1',
        ])->assertRedirect(route('admin.menu.index'));

        $item = MenuItem::query()->firstOrFail();

        $this->assertSame(850, $item->price);
        $this->assertTrue($item->discount_exempt);
        $this->assertTrue($item->active);
        $this->assertEqualsCanonicalizing(
            ['celery', 'cereals_containing_gluten'],
            $item->allergenFlags()->pluck('allergen')->all()
        );
    }

    public function test_admin_menu_pages_render(): void
    {
        $item = $this->makeItem(['name' => 'House Burger']);

        $this->actingAs($this->admin());

        $this->get(route('admin.menu.index'))
            ->assertOk()
            ->assertSee('Food')
            ->assertSee('House Burger');

        $this->get(route('admin.menu.items.create'))->assertOk();
        $this->get(route('admin.menu.items.edit', $item))->assertOk();
    }

    public function test_created_item_appears_on_public_dining_page(): void
    {
        $category = MenuCategory::query()->firstOrCreate(['name' => 'Food'], ['order' => 1, 'active' => true]);
        MenuItem::query()->create([
            'menu_category_id' => $category->id,
            'name' => 'Chargrilled Sirloin',
            'description' => '28-day aged beef.',
            'price' => 2450,
            'active' => true,
        ]);

        $response = $this->get(route('dining'));

        $response->assertOk();
        $response->assertSee('Food');
        $response->assertSee('Chargrilled Sirloin');
        $response->assertSee('28-day aged beef.');
        $response->assertSee('£24.50');
    }

    public function test_inactive_items_and_categories_are_hidden_from_public_menu(): void
    {
        $category = MenuCategory::query()->firstOrCreate(['name' => 'Food'], ['order' => 1, 'active' => true]);
        MenuItem::query()->create([
            'menu_category_id' => $category->id,
            'name' => 'Hidden Dish',
            'price' => 1000,
            'active' => false,
        ]);

        $this->get(route('dining'))
            ->assertOk()
            ->assertDontSee('Hidden Dish')
            ->assertDontSee('Food');
    }

    public function test_admin_can_update_item_and_allergens(): void
    {
        $item = $this->makeItem(['price' => 1000]);
        $item->allergenFlags()->create(['allergen' => 'celery']);

        $this->actingAs($this->admin())
            ->put(route('admin.menu.items.update', $item), [
                'menu_category_id' => $item->menu_category_id,
                'name' => 'Updated Dish',
                'description' => 'Updated description.',
                'price' => '12.75',
                'allergens' => ['milk'],
                'discount_exempt' => '0',
                'active' => '1',
            ])
            ->assertRedirect(route('admin.menu.index'));

        $item->refresh();

        $this->assertSame('Updated Dish', $item->name);
        $this->assertSame(1275, $item->price);
        $this->assertFalse($item->discount_exempt);
        $this->assertSame(['milk'], $item->allergenFlags()->pluck('allergen')->all());
    }

    public function test_menu_categories_are_locked_to_food_and_drinks(): void
    {
        $category = MenuCategory::query()->firstOrCreate(['name' => 'Food'], ['order' => 1, 'active' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(url('/admin/menu/categories/create'))->assertNotFound();
        $this->actingAs($admin)->post(url('/admin/menu/categories'), ['name' => 'Starters'])->assertNotFound();
        $this->actingAs($admin)->get(url('/admin/menu/categories/'.$category->id.'/edit'))->assertNotFound();
        $this->actingAs($admin)->put(url('/admin/menu/categories/'.$category->id), ['name' => 'Starters', 'active' => '0'])->assertNotFound();
        $this->actingAs($admin)->delete(url('/admin/menu/categories/'.$category->id))->assertNotFound();

        $this->assertDatabaseHas('menu_categories', ['id' => $category->id, 'name' => 'Food']);
        $this->assertDatabaseMissing('menu_categories', ['name' => 'Starters']);
    }

    public function test_admin_can_delete_unused_item(): void
    {
        $item = $this->makeItem();

        $this->actingAs($this->admin())
            ->delete(route('admin.menu.items.destroy', $item))
            ->assertRedirect();

        $this->assertSoftDeleted('menu_items', ['id' => $item->id]);
        $this->assertNull(MenuItem::query()->find($item->id));

        $recreated = $this->makeItem();
        $this->assertSame('house-burger-2', $recreated->slug);
    }

    public function test_admin_can_upload_and_remove_menu_item_image(): void
    {
        Storage::fake('private');

        $item = $this->makeItem();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.menu.items.update', $item), [
                '_method' => 'PUT',
                'menu_category_id' => $item->menu_category_id,
                'name' => $item->name,
                'price' => '15.00',
                'active' => '1',
                'image' => UploadedFile::fake()->image('dish.jpg'),
            ])
            ->assertRedirect(route('admin.menu.index'));

        $item->refresh();

        $this->assertNotNull($item->image_path);
        $this->assertStringStartsWith('public/menu/', $item->image_path);
        Storage::disk('private')->assertExists($item->image_path);

        $this->get(route('dining'))
            ->assertOk()
            ->assertSee(route('media.public', $item->image_path), false);

        $oldPath = $item->image_path;

        $this->post(route('admin.menu.items.update', $item), [
            '_method' => 'PUT',
            'menu_category_id' => $item->menu_category_id,
            'name' => $item->name,
            'price' => '15.00',
            'active' => '1',
            'remove_image' => '1',
        ])->assertRedirect(route('admin.menu.index'));

        $item->refresh();

        $this->assertNull($item->image_path);
        Storage::disk('private')->assertMissing($oldPath);
    }

    public function test_item_used_by_food_order_is_removed_from_menu_but_kept_for_order_history(): void
    {
        $item = $this->makeItem();
        $admin = $this->admin();

        $order = FoodOrder::query()->create([
            'user_id' => User::factory()->create()->id,
            'type' => 'personal',
            'status' => FoodOrder::REQUESTED,
            'requested_for' => now()->addDay(),
        ]);

        $order->items()->create([
            'menu_item_id' => $item->id,
            'quantity' => 1,
            'unit_price' => $item->price,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.menu.items.destroy', $item))
            ->assertRedirect();

        $this->assertSoftDeleted('menu_items', ['id' => $item->id]);
        $this->assertNull(MenuItem::query()->find($item->id));

        $orderItem = $order->items()->first();
        $this->assertSame($item->name, $orderItem->menuItem?->name);

        $this->actingAs($admin)
            ->get(route('admin.menu.index'))
            ->assertOk()
            ->assertDontSee($item->name);

        $this->get(route('dining'))
            ->assertOk()
            ->assertDontSee($item->name);
    }

    public function test_admin_menu_only_offers_food_and_drinks_categories(): void
    {
        $item = $this->makeItem();

        $this->actingAs($this->admin())
            ->get(route('admin.menu.items.create'))
            ->assertOk()
            ->assertSee('Food')
            ->assertSee('Drinks')
            ->assertDontSee('Starters')
            ->assertDontSee('Desserts');

        $this->assertDatabaseHas('menu_categories', ['id' => $item->menu_category_id]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeItem(array $attributes = []): MenuItem
    {
        $category = MenuCategory::query()->firstOrCreate(['name' => 'Food'], ['order' => 1, 'active' => true]);

        return MenuItem::query()->create($attributes + [
            'menu_category_id' => $category->id,
            'name' => 'House Burger',
            'price' => 1500,
            'active' => true,
        ]);
    }
}
