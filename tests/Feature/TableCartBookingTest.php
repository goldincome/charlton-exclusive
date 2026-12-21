<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\FoodOrder;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\SiteHour;
use App\Models\TableCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TableCartBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_table_page_offers_food_selection_and_add_to_cart(): void
    {
        $table = $this->makeTable();
        $item = $this->makeMenuItem();

        $this->get(route('book.table', $table))
            ->assertOk()
            ->assertSee('Add to cart')
            ->assertSee($item->name)
            ->assertSee('name="menu['.$item->id.']"', false);
    }

    public function test_guest_can_add_a_table_and_food_to_the_cart(): void
    {
        $table = $this->makeTable();
        $item = $this->makeMenuItem();

        $this->post(route('cart.add.table', $table), [
            'date' => now()->addDay()->toDateString(),
            'time' => '19:00',
            'guests' => 2,
            'notes' => 'Window seat please',
            'menu' => [$item->id => 2],
        ])->assertRedirect();

        $cart = session('cart_items');

        $this->assertIsArray($cart);
        $this->assertCount(1, $cart);

        $meta = $cart[0]['metadata'];

        $this->assertSame('table', $meta['type']);
        $this->assertSame($table->id, $meta['table_id']);
        $this->assertSame('TBL-07', $meta['table_number']);
        $this->assertSame(2, $meta['guests']);
        $this->assertSame('Window seat please', $meta['notes']);
        $this->assertSame(4500, $meta['table_price']);
        $this->assertSame(2500, $meta['food_total']);
        $this->assertSame(7000, $meta['price']);
        $this->assertCount(1, $meta['menu_items']);
        $this->assertSame(2, $meta['menu_items'][0]['qty']);
    }

    public function test_cart_page_shows_the_table_and_selected_food(): void
    {
        $user = User::factory()->create();
        $table = $this->makeTable();
        $item = $this->makeMenuItem();

        $this->actingAs($user)
            ->post(route('cart.add.table', $table), [
                'date' => now()->addDay()->toDateString(),
                'time' => '19:00',
                'guests' => 2,
                'menu' => [$item->id => 2],
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('account.cart.index'))
            ->assertOk()
            ->assertSee('Table TBL-07')
            ->assertSee('Food &amp; drink:', false)
            ->assertSee('Roast Chicken');
    }

    public function test_checkout_creates_table_booking_and_linked_food_order(): void
    {
        $user = User::factory()->create();
        $table = $this->makeTable();
        $item = $this->makeMenuItem();

        $this->actingAs($user)
            ->post(route('cart.add.table', $table), [
                'date' => now()->addDay()->toDateString(),
                'time' => '19:00',
                'guests' => 3,
                'menu' => [$item->id => 2],
            ])
            ->assertRedirect();

        config(['cashier.secret' => null]);

        $this->actingAs($user)
            ->post(route('cart.checkout'))
            ->assertRedirect(route('cart.index'));

        $booking = Booking::query()
            ->where('bookingable_type', DiningTable::class)
            ->where('bookingable_id', $table->id)
            ->first();

        $this->assertNotNull($booking);
        $this->assertSame(Booking::REQUESTED, $booking->status);
        $this->assertSame(3, $booking->guests);

        $foodOrder = FoodOrder::query()->where('booking_id', $booking->id)->first();

        $this->assertNotNull($foodOrder);
        $this->assertSame($user->id, $foodOrder->user_id);
        $this->assertSame(FoodOrder::REQUESTED, $foodOrder->status);
        $this->assertSame('Table TBL-07', $foodOrder->location);
        $this->assertSame(2500, $foodOrder->price_locked);

        $this->assertDatabaseHas('food_order_items', [
            'food_order_id' => $foodOrder->id,
            'menu_item_id' => $item->id,
            'quantity' => 2,
            'unit_price' => 1250,
        ]);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(7000, (int) $order->final_amount);

        $this->actingAs($user)
            ->get(route('account.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Food &amp; drink for this table', false)
            ->assertSee('Roast Chicken');
    }

    public function test_checkout_creates_a_table_booking_without_food_when_none_is_selected(): void
    {
        $user = User::factory()->create();
        $table = $this->makeTable();

        $this->actingAs($user)
            ->post(route('cart.add.table', $table), [
                'date' => now()->addDay()->toDateString(),
                'time' => '18:30',
                'guests' => 2,
            ])
            ->assertRedirect();

        config(['cashier.secret' => null]);

        $this->actingAs($user)
            ->post(route('cart.checkout'))
            ->assertRedirect(route('cart.index'));

        $booking = Booking::query()
            ->where('bookingable_type', DiningTable::class)
            ->where('bookingable_id', $table->id)
            ->firstOrFail();

        $this->assertSame(0, FoodOrder::query()->where('booking_id', $booking->id)->count());
    }

    public function test_user_can_add_more_food_to_an_existing_table_booking(): void
    {
        $user = User::factory()->create();
        $table = $this->makeTable();
        $item = $this->makeMenuItem();

        $booking = Booking::query()->create([
            'user_id' => $user->id,
            'bookingable_type' => DiningTable::class,
            'bookingable_id' => $table->id,
            'status' => Booking::REQUESTED,
            'start_time' => now()->addDay()->setTime(19, 0),
            'end_time' => now()->addDay()->setTime(21, 0),
            'guests' => 4,
            'price_locked' => 4500,
            'original_amount' => 4500,
            'final_amount' => 4500,
        ]);

        $this->actingAs($user)
            ->get(route('account.bookings.food.create', $booking))
            ->assertOk()
            ->assertSee($item->name)
            ->assertSee('4 guests');

        $this->actingAs($user)
            ->post(route('account.bookings.food.store', $booking), [
                'items' => [
                    ['id' => $item->id, 'qty' => 3],
                ],
                'dietary_notes' => 'No nuts please',
            ])
            ->assertRedirect();

        $foodOrder = FoodOrder::query()->where('booking_id', $booking->id)->first();

        $this->assertNotNull($foodOrder);
        $this->assertSame('No nuts please', $foodOrder->dietary_notes);
        $this->assertSame(3750, $foodOrder->price_locked);

        $this->assertDatabaseHas('food_order_items', [
            'food_order_id' => $foodOrder->id,
            'menu_item_id' => $item->id,
            'quantity' => 3,
        ]);
    }

    public function test_user_cannot_add_food_to_someone_elses_booking(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $table = $this->makeTable();

        $booking = Booking::query()->create([
            'user_id' => $owner->id,
            'bookingable_type' => DiningTable::class,
            'bookingable_id' => $table->id,
            'status' => Booking::REQUESTED,
            'start_time' => now()->addDay()->setTime(19, 0),
            'end_time' => now()->addDay()->setTime(21, 0),
            'guests' => 2,
        ]);

        $this->actingAs($other)
            ->get(route('account.bookings.food.create', $booking))
            ->assertForbidden();
    }

    public function test_table_page_shows_a_time_popup_select_instead_of_a_text_time_field(): void
    {
        $table = $this->makeTable();

        $this->get(route('book.table', $table))
            ->assertOk()
            ->assertSee('<select class="field-dark" id="time" name="time" required>', false)
            ->assertSee('Select a time')
            ->assertSee('/book/table/'.$table->slug.'/times', false)
            ->assertDontSee('type="time"', false);
    }

    public function test_table_times_endpoint_lists_available_slots_and_disables_booked_ones(): void
    {
        $table = $this->makeTable();
        $date = now()->addDay()->toDateString();

        $this->makeBooking($table, $date, '19:00', '21:00');

        $response = $this->getJson(route('book.table.times', $table).'?date='.$date);

        $response->assertOk()->assertJson(['date' => $date, 'is_open' => true]);

        $slots = collect($response->json('slots'))->keyBy('value');

        $this->assertTrue($slots['17:00']['available']);
        $this->assertFalse($slots['18:30']['available']);
        $this->assertSame('booked', $slots['19:00']['reason']);
        $this->assertFalse($slots['20:00']['available']);
        $this->assertTrue($slots['21:00']['available']);
        $this->assertSame('7:00 PM', $slots['19:00']['label']);
    }

    public function test_table_times_endpoint_returns_no_slots_on_a_closed_day(): void
    {
        $table = $this->makeTable();
        $tomorrow = now()->addDay();

        SiteHour::query()->updateOrCreate(
            ['weekday' => (int) $tomorrow->dayOfWeek],
            ['is_open' => false]
        );

        $this->getJson(route('book.table.times', $table).'?date='.$tomorrow->toDateString())
            ->assertOk()
            ->assertJson(['is_open' => false, 'slots' => []]);
    }

    private function makeBooking(DiningTable $table, string $date, string $startTime, string $endTime): Booking
    {
        return Booking::query()->create([
            'user_id' => User::factory()->create()->id,
            'bookingable_type' => DiningTable::class,
            'bookingable_id' => $table->id,
            'status' => Booking::REQUESTED,
            'start_time' => Carbon::parse($date.' '.$startTime, 'Europe/London')->utc(),
            'end_time' => Carbon::parse($date.' '.$endTime, 'Europe/London')->utc(),
            'guests' => 2,
            'price_locked' => 4500,
            'original_amount' => 4500,
            'final_amount' => 4500,
        ]);
    }

    private function makeTable(string $number = 'TBL-07'): DiningTable
    {
        $category = TableCategory::query()->firstOrCreate(
            ['name' => 'Standard Table'],
            ['standard_price' => 4500, 'active' => true]
        );

        return DiningTable::query()->create([
            'number' => $number,
            'table_category_id' => $category->id,
            'capacity' => 4,
            'section' => 'Main Hall',
            'description' => 'A quiet table for testing.',
            'active' => true,
        ]);
    }

    private function makeMenuItem(): MenuItem
    {
        $category = MenuCategory::query()->create([
            'name' => 'Mains',
            'order' => 1,
            'active' => true,
        ]);

        return MenuItem::query()->create([
            'menu_category_id' => $category->id,
            'name' => 'Roast Chicken',
            'description' => 'Served with seasonal vegetables.',
            'price' => 1250,
            'active' => true,
        ]);
    }
}
