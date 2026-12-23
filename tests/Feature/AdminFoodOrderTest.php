<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\FoodOrder;
use App\Models\Hall;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\TableCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminFoodOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_all_food_orders_and_filter_by_status(): void
    {
        $requested = $this->makeFoodOrder(status: FoodOrder::REQUESTED);
        $confirmed = $this->makeFoodOrder(status: FoodOrder::CONFIRMED, reference: 'FO-CONFIRM1');

        $this->actingAs($this->admin())
            ->get(route('admin.food-orders.index'))
            ->assertOk()
            ->assertSee($requested->reference)
            ->assertSee($confirmed->reference)
            ->assertSee('2 × Roast Chicken')
            ->assertDontSee('Personal food order')
            ->assertSee(route('admin.food-orders.show', $requested), false);

        $this->actingAs($this->admin())
            ->get(route('admin.food-orders.index', ['status' => FoodOrder::CONFIRMED]))
            ->assertOk()
            ->assertSee($confirmed->reference)
            ->assertDontSee($requested->reference);
    }

    public function test_admin_food_orders_can_be_filtered_to_one_booking(): void
    {
        $tableBooking = $this->makeTableBooking();
        $otherBooking = $this->makeTableBooking(number: 'TBL-08');
        $linked = $this->makeFoodOrder(booking: $tableBooking, reference: 'FO-LINKED1');
        $other = $this->makeFoodOrder(booking: $otherBooking, reference: 'FO-OTHER01');

        $this->actingAs($this->admin())
            ->get(route('admin.food-orders.index', ['booking_id' => $tableBooking->id]))
            ->assertOk()
            ->assertSee($linked->reference)
            ->assertSee($tableBooking->reference)
            ->assertSee(route('admin.bookings.show', $tableBooking), false)
            ->assertDontSee($other->reference);
    }

    public function test_admin_food_order_detail_shows_items_member_and_linked_booking(): void
    {
        $booking = $this->makeTableBooking();
        $order = $this->makeFoodOrder(booking: $booking);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.food-orders.show', $order))
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('2 × Roast Chicken')
            ->assertDontSee('Personal food order')
            ->assertSee('badge badge-gold', false)
            ->assertSee('Roast Chicken')
            ->assertSee('No nuts please')
            ->assertSee($order->user->name)
            ->assertSee($booking->reference)
            ->assertSee(route('admin.bookings.show', $booking), false)
            ->assertSee('Table TBL-07');

        $this->assertSame(2500, $order->items->sum(fn ($item) => $item->unit_price * $item->quantity));
    }

    public function test_admin_can_update_a_food_order_status(): void
    {
        $order = $this->makeFoodOrder(status: FoodOrder::REQUESTED);

        $this->actingAs($this->admin())
            ->post(route('admin.food-orders.status', $order), ['status' => FoodOrder::CONFIRMED])
            ->assertRedirect();

        $order->refresh();

        $this->assertSame(FoodOrder::CONFIRMED, $order->status);
        $this->assertNotNull($order->approved_at);

        $this->actingAs($this->admin())
            ->post(route('admin.food-orders.status', $order), ['status' => 'nonsense'])
            ->assertSessionHasErrors('status');
    }

    public function test_non_admin_users_cannot_access_admin_food_orders(): void
    {
        $order = $this->makeFoodOrder();
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('admin.food-orders.index'))
            ->assertForbidden();

        $this->actingAs($member)
            ->get(route('admin.food-orders.show', $order))
            ->assertForbidden();

        $this->get(route('admin.food-orders.index'))
            ->assertForbidden();
    }

    public function test_admin_booking_pages_link_to_the_linked_food_orders(): void
    {
        $admin = $this->admin();

        $tableBooking = $this->makeTableBooking();
        $tableOrder = $this->makeFoodOrder(booking: $tableBooking, reference: 'FO-TABLE01');

        $this->actingAs($admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee(route('admin.food-orders.index', ['booking_id' => $tableBooking->id]), false)
            ->assertSee($tableOrder->reference);

        $this->actingAs($admin)
            ->get(route('admin.bookings.show', $tableBooking))
            ->assertOk()
            ->assertSee('Food orders for this table')
            ->assertSee($tableOrder->reference)
            ->assertSee('Roast Chicken')
            ->assertSee(route('admin.food-orders.show', $tableOrder), false);

        $hallBooking = $this->makeHallBooking();
        $hallOrder = $this->makeFoodOrder(booking: $hallBooking, reference: 'FO-HALL001', location: 'The Boardroom');

        $this->actingAs($admin)
            ->get(route('admin.bookings.show', $hallBooking))
            ->assertOk()
            ->assertSee('Food orders for this booking')
            ->assertSee($hallOrder->reference)
            ->assertSee(route('admin.food-orders.show', $hallOrder), false);
    }

    public function test_member_can_see_a_food_order_linked_to_their_hall_booking(): void
    {
        $hallBooking = $this->makeHallBooking();
        $order = $this->makeFoodOrder(booking: $hallBooking, reference: 'FO-HALL001');

        $this->actingAs($hallBooking->user)
            ->get(route('account.bookings.show', $hallBooking))
            ->assertOk()
            ->assertSee('Food &amp; drink for this booking', false)
            ->assertSee($order->reference)
            ->assertSee(route('account.food-orders.show', $order), false);
    }

    private function makeTableBooking(string $number = 'TBL-07'): Booking
    {
        $category = TableCategory::query()->firstOrCreate(
            ['name' => 'Standard Table'],
            ['standard_price' => 4500, 'active' => true]
        );

        $table = DiningTable::query()->create([
            'number' => $number,
            'table_category_id' => $category->id,
            'capacity' => 4,
            'section' => 'Main Hall',
            'description' => 'A table for testing.',
            'active' => true,
        ]);

        return Booking::query()->create([
            'user_id' => User::factory()->create()->id,
            'bookingable_type' => DiningTable::class,
            'bookingable_id' => $table->id,
            'status' => Booking::CONFIRMED,
            'start_time' => now()->addDay()->setTime(19, 0),
            'end_time' => now()->addDay()->setTime(21, 0),
            'guests' => 2,
            'price_locked' => 4500,
            'original_amount' => 4500,
            'final_amount' => 4500,
        ]);
    }

    private function makeHallBooking(): Booking
    {
        $hall = Hall::query()->create([
            'name' => 'The Boardroom',
            'slug' => 'the-boardroom',
            'capacity' => 20,
            'capacity_seated' => 20,
            'min_hours' => 1,
            'active' => true,
            'allows_table_bookings' => true,
        ]);

        return Booking::query()->create([
            'user_id' => User::factory()->create()->id,
            'bookingable_type' => Hall::class,
            'bookingable_id' => $hall->id,
            'status' => Booking::CONFIRMED,
            'start_time' => now()->addDay()->setTime(10, 0),
            'end_time' => now()->addDay()->setTime(13, 0),
            'guests' => 8,
            'price_locked' => 12000,
            'original_amount' => 12000,
            'final_amount' => 12000,
        ]);
    }

    private function makeFoodOrder(?Booking $booking = null, string $status = FoodOrder::REQUESTED, string $reference = 'FO-TEST001', ?string $location = 'Table TBL-07'): FoodOrder
    {
        $category = MenuCategory::query()->firstOrCreate(
            ['name' => 'Food'],
            ['order' => 1, 'active' => true]
        );

        $item = MenuItem::query()->firstOrCreate(
            ['name' => 'Roast Chicken'],
            [
                'menu_category_id' => $category->id,
                'description' => 'Served with seasonal vegetables.',
                'price' => 1250,
                'active' => true,
            ]
        );

        $order = FoodOrder::query()->create([
            'user_id' => $booking?->user_id ?? User::factory()->create()->id,
            'booking_id' => $booking?->id,
            'type' => 'personal',
            'status' => $status,
            'reference' => $reference,
            'requested_for' => $booking?->start_time ?? now()->addDay()->setTime(19, 0),
            'dietary_notes' => 'No nuts please',
            'location' => $location,
            'price_locked' => 2500,
        ]);

        $order->items()->create([
            'menu_item_id' => $item->id,
            'quantity' => 2,
            'unit_price' => 1250,
        ]);

        return $order->load('items');
    }

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin']);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}
