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

class MenuPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_listing_page_is_removed_but_item_page_remains(): void
    {
        $item = $this->makeMenuItem();

        $this->get('/menu')->assertNotFound();

        $this->get(route('menu.item.show', $item))
            ->assertOk()
            ->assertSee($item->name)
            ->assertSee('/menu/roast-chicken', false)
            ->assertDontSee('/menu/'.$item->id.'"', false)
            ->assertDontSee('href="'.url('/menu').'"', false);
    }

    public function test_menu_item_page_has_quantity_date_time_and_table_fields(): void
    {
        $item = $this->makeMenuItem();
        $table = $this->makeTable();

        $this->get(route('menu.item.show', $item))
            ->assertOk()
            ->assertSee($item->name)
            ->assertSee('name="quantity"', false)
            ->assertSee('name="date"', false)
            ->assertSee('<select class="field-dark" id="time" name="time" required>', false)
            ->assertDontSee('type="time"', false)
            ->assertSee('name="table_id"', false)
            ->assertSee('name="guests"', false)
            ->assertSee('Table '.$table->number)
            ->assertSee(route('cart.add.menu-item', $item), false)
            ->assertSee($item->slug);
    }

    public function test_inactive_or_unknown_menu_items_are_not_shown(): void
    {
        $inactive = $this->makeMenuItem(name: 'Secret Dish', slug: 'secret-dish', active: false);

        $this->get(route('menu.item.show', $inactive))->assertNotFound();
        $this->get('/menu/does-not-exist')->assertNotFound();
        $this->get(route('dining'))->assertDontSee('Secret Dish');
    }

    public function test_guest_can_add_a_menu_item_with_table_date_and_time_to_the_cart(): void
    {
        $item = $this->makeMenuItem();
        $table = $this->makeTable();
        $date = now()->addDay()->toDateString();

        $this->post(route('cart.add.menu-item', $item), [
            'table_id' => $table->id,
            'date' => $date,
            'time' => '19:00',
            'quantity' => 2,
            'guests' => 2,
            'notes' => 'Window seat please',
        ])->assertRedirect(route('cart.index'));

        $cart = session('cart_items');

        $this->assertIsArray($cart);
        $this->assertCount(1, $cart);

        $meta = $cart[0]['metadata'];

        $this->assertSame('table', $meta['type']);
        $this->assertSame($table->id, $meta['table_id']);
        $this->assertSame('TBL-07', $meta['table_number']);
        $this->assertSame($date, $meta['booking_date']);
        $this->assertSame(2, $meta['guests']);
        $this->assertSame(4500, $meta['table_price']);
        $this->assertSame(2500, $meta['food_total']);
        $this->assertSame(7000, $meta['price']);
        $this->assertCount(1, $meta['menu_items']);
        $this->assertSame($item->id, $meta['menu_items'][0]['id']);
        $this->assertSame(2, $meta['menu_items'][0]['qty']);
        $this->assertSame(1250, $meta['menu_items'][0]['unit_price']);
    }

    public function test_availability_endpoint_reports_booked_and_free_tables(): void
    {
        $item = $this->makeMenuItem();
        $bookedTable = $this->makeTable('TBL-07');
        $freeTable = $this->makeTable('TBL-08');
        $date = now()->addDay()->toDateString();

        $this->makeBooking($bookedTable, $date, '19:00', '21:00');

        $response = $this->getJson(route('menu.item.availability', $item).'?date='.$date.'&time=19:00');

        $response->assertOk();

        $tables = collect($response->json('tables'))->keyBy('id');

        $this->assertTrue($response->json('within_opening_hours'));
        $this->assertFalse($tables[$bookedTable->id]['available']);
        $this->assertSame('booked', $tables[$bookedTable->id]['reason']);
        $this->assertTrue($tables[$freeTable->id]['available']);
    }

    public function test_add_to_cart_is_blocked_when_the_table_is_already_booked_at_that_time(): void
    {
        $item = $this->makeMenuItem();
        $table = $this->makeTable();
        $date = now()->addDay()->toDateString();

        $this->makeBooking($table, $date, '19:00', '21:00');

        $this->post(route('cart.add.menu-item', $item), [
            'table_id' => $table->id,
            'date' => $date,
            'time' => '20:00',
            'quantity' => 1,
            'guests' => 2,
        ])->assertSessionHasErrors('table_id');

        $this->assertEmpty(session('cart_items', []));
    }

    public function test_add_to_cart_allows_the_table_after_the_existing_booking_ends(): void
    {
        $item = $this->makeMenuItem();
        $table = $this->makeTable();
        $date = now()->addDay()->toDateString();

        $this->makeBooking($table, $date, '19:00', '21:00');

        $this->post(route('cart.add.menu-item', $item), [
            'table_id' => $table->id,
            'date' => $date,
            'time' => '21:00',
            'quantity' => 1,
            'guests' => 2,
        ])->assertRedirect(route('cart.index'));

        $this->assertCount(1, session('cart_items', []));
    }

    public function test_overlapping_cart_line_is_rejected_but_exact_repeat_merges(): void
    {
        $item = $this->makeMenuItem();
        $table = $this->makeTable();
        $date = now()->addDay()->toDateString();

        $payload = [
            'table_id' => $table->id,
            'date' => $date,
            'time' => '19:00',
            'quantity' => 1,
            'guests' => 2,
        ];

        $this->post(route('cart.add.menu-item', $item), $payload)
            ->assertRedirect(route('cart.index'));

        $this->post(route('cart.add.menu-item', $item), array_merge($payload, ['time' => '20:00']))
            ->assertSessionHasErrors('table_id');

        $this->assertCount(1, session('cart_items', []));

        $this->post(route('cart.add.menu-item', $item), $payload)
            ->assertRedirect(route('cart.index'));

        $cart = session('cart_items');
        $this->assertCount(1, $cart);
        $this->assertSame(2, $cart[0]['metadata']['menu_items'][0]['qty']);
        $this->assertSame(2500, $cart[0]['metadata']['food_total']);
        $this->assertSame(7000, $cart[0]['metadata']['price']);
    }

    public function test_add_to_cart_is_blocked_outside_opening_hours(): void
    {
        $item = $this->makeMenuItem();
        $table = $this->makeTable();
        $tomorrow = now()->addDay();

        SiteHour::query()->updateOrCreate(
            ['weekday' => (int) $tomorrow->dayOfWeek],
            [
                'opens_at' => '09:00',
                'closes_at' => '17:00',
                'is_open' => true,
            ]
        );

        $this->post(route('cart.add.menu-item', $item), [
            'table_id' => $table->id,
            'date' => $tomorrow->toDateString(),
            'time' => '19:00',
            'quantity' => 1,
            'guests' => 2,
        ])->assertSessionHasErrors('time');

        $this->assertEmpty(session('cart_items', []));
    }

    public function test_guests_cannot_exceed_table_capacity_and_times_must_be_on_the_half_hour(): void
    {
        $item = $this->makeMenuItem();
        $table = $this->makeTable();
        $date = now()->addDay()->toDateString();

        $this->post(route('cart.add.menu-item', $item), [
            'table_id' => $table->id,
            'date' => $date,
            'time' => '19:00',
            'quantity' => 1,
            'guests' => 9,
        ])->assertSessionHasErrors('guests');

        $this->post(route('cart.add.menu-item', $item), [
            'table_id' => $table->id,
            'date' => $date,
            'time' => '19:15',
            'quantity' => 1,
            'guests' => 2,
        ])->assertSessionHasErrors('time');

        $this->assertEmpty(session('cart_items', []));
    }

    public function test_checkout_from_a_menu_item_cart_line_creates_booking_and_food_order(): void
    {
        $user = User::factory()->create();
        $item = $this->makeMenuItem();
        $table = $this->makeTable();
        $date = now()->addDay()->toDateString();

        $this->actingAs($user)
            ->post(route('cart.add.menu-item', $item), [
                'table_id' => $table->id,
                'date' => $date,
                'time' => '19:00',
                'quantity' => 2,
                'guests' => 2,
            ])
            ->assertRedirect(route('cart.index'));

        config(['cashier.secret' => null]);

        $this->actingAs($user)
            ->post(route('cart.checkout'))
            ->assertRedirect(route('cart.index'));

        $booking = Booking::query()
            ->where('bookingable_type', DiningTable::class)
            ->where('bookingable_id', $table->id)
            ->first();

        $this->assertNotNull($booking);

        $foodOrder = FoodOrder::query()->where('booking_id', $booking->id)->first();

        $this->assertNotNull($foodOrder);
        $this->assertDatabaseHas('food_order_items', [
            'food_order_id' => $foodOrder->id,
            'menu_item_id' => $item->id,
            'quantity' => 2,
            'unit_price' => 1250,
        ]);

        $order = Order::query()->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame(7000, (int) $order->final_amount);
    }

    private function makeBooking(DiningTable $table, string $date, string $startTime, string $endTime): Booking
    {
        $user = User::factory()->create();

        return Booking::query()->create([
            'user_id' => $user->id,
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
            'description' => 'A table for testing.',
            'active' => true,
        ]);
    }

    private function makeMenuItem(string $name = 'Roast Chicken', ?string $slug = null, bool $active = true): MenuItem
    {
        $category = MenuCategory::query()->firstOrCreate(
            ['name' => 'Food'],
            ['order' => 1, 'active' => true]
        );

        return MenuItem::query()->create([
            'menu_category_id' => $category->id,
            'name' => $name,
            'slug' => $slug,
            'description' => 'Served with seasonal vegetables.',
            'price' => 1250,
            'active' => $active,
        ]);
    }
}
