<?php

namespace Tests\Feature;

use App\Http\Controllers\Account\CartController;
use App\Models\BookableItem;
use App\Models\Booking;
use App\Models\CartItem;
use App\Models\DiningTable;
use App\Models\Event;
use App\Models\FoodOrder;
use App\Models\Hall;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Section;
use App\Models\SiteHour;
use App\Models\TableCategory;
use App\Models\User;
use App\Services\OrderPaymentService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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
        $drink = $this->makeDrinkItem();

        $this->get(route('book.table', $table))
            ->assertOk()
            ->assertSee('Add to cart')
            ->assertSee($item->name)
            ->assertSee('Food')
            ->assertSee('name="food_item_id"', false)
            ->assertSee('value="'.$item->id.'"', false)
            ->assertDontSee('name="menu['.$item->id.']"', false)
            ->assertSee($drink->name)
            ->assertSee('name="menu['.$drink->id.']"', false);
    }

    public function test_table_page_does_not_offer_an_unpaid_table_request(): void
    {
        $user = User::factory()->create();
        $table = $this->makeTable();

        $this->actingAs($user)
            ->get(route('book.table', $table))
            ->assertOk()
            ->assertSee('Add to cart')
            ->assertDontSee('Request table only (no payment)');

        $this->actingAs($user)
            ->post(url('/account/book/table/'.$table->id), [
                'date' => now()->addDay()->toDateString(),
                'time' => '19:00',
                'guests' => 2,
            ])
            ->assertNotFound();
    }

    public function test_guest_can_add_a_table_one_food_item_and_drinks_to_the_cart(): void
    {
        $table = $this->makeTable();
        $item = $this->makeMenuItem();
        $drink = $this->makeDrinkItem();

        $this->post(route('cart.add.table', $table), [
            'date' => now()->addDay()->toDateString(),
            'time' => '19:00',
            'guests' => 2,
            'notes' => 'Window seat please',
            'food_item_id' => $item->id,
            'menu' => [$drink->id => 2],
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
        $this->assertSame(2550, $meta['food_total']);
        $this->assertSame(7050, $meta['price']);
        $this->assertCount(2, $meta['menu_items']);
        $this->assertSame($item->id, $meta['menu_items'][0]['id']);
        $this->assertSame(1, $meta['menu_items'][0]['qty']);
        $this->assertSame('Food', $meta['menu_items'][0]['category_name']);
        $this->assertSame($drink->id, $meta['menu_items'][1]['id']);
        $this->assertSame(2, $meta['menu_items'][1]['qty']);
        $this->assertSame('Drinks', $meta['menu_items'][1]['category_name']);
    }

    public function test_guest_can_add_a_table_with_drinks_only_and_no_food(): void
    {
        $table = $this->makeTable();
        $drink = $this->makeDrinkItem();

        $this->post(route('cart.add.table', $table), [
            'date' => now()->addDay()->toDateString(),
            'time' => '19:00',
            'guests' => 2,
            'menu' => [$drink->id => 3],
        ])->assertRedirect(route('cart.index'))->assertSessionHasNoErrors();

        $meta = session('cart_items')[0]['metadata'];

        $this->assertSame(1950, $meta['food_total']);
        $this->assertSame(6450, $meta['price']);
        $this->assertCount(1, $meta['menu_items']);
        $this->assertSame($drink->id, $meta['menu_items'][0]['id']);
    }

    public function test_food_cannot_be_ordered_through_the_drinks_quantities(): void
    {
        $table = $this->makeTable();
        $item = $this->makeMenuItem();

        $this->post(route('cart.add.table', $table), [
            'date' => now()->addDay()->toDateString(),
            'time' => '19:00',
            'guests' => 2,
            'menu' => [$item->id => 2],
        ])->assertSessionHasErrors('menu');
    }

    public function test_a_drink_cannot_be_chosen_as_the_food_item(): void
    {
        $table = $this->makeTable();
        $drink = $this->makeDrinkItem();

        $this->post(route('cart.add.table', $table), [
            'date' => now()->addDay()->toDateString(),
            'time' => '19:00',
            'guests' => 2,
            'food_item_id' => $drink->id,
        ])->assertSessionHasErrors('food_item_id');
    }

    public function test_an_inactive_food_item_cannot_be_chosen(): void
    {
        $table = $this->makeTable();
        $item = $this->makeMenuItem(active: false);

        $this->post(route('cart.add.table', $table), [
            'date' => now()->addDay()->toDateString(),
            'time' => '19:00',
            'guests' => 2,
            'food_item_id' => $item->id,
        ])->assertSessionHasErrors('food_item_id');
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
                'food_item_id' => $item->id,
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('account.cart.index'))
            ->assertOk()
            ->assertSee('Table TBL-07')
            ->assertSee('Time: <strong>7:00 PM</strong>', false)
            ->assertDontSee('7:00 PM – 9:00 PM', false)
            ->assertSee('Food &amp; drink:', false)
            ->assertSee('Roast Chicken');
    }

    public function test_stripe_line_items_show_the_cart_table_food_and_drinks_details(): void
    {
        [$order, $cart] = $this->makeStripeTableCart(7050);

        $lineItems = $this->stripeLineItemsFor($order, $cart, [
            5 => ['original_amount' => 7050, 'final_amount' => 7050],
        ]);

        $this->assertCount(3, $lineItems);

        $this->assertSame('Table TBL-07', $lineItems[0]['price_data']['product_data']['name']);
        $this->assertSame('Tue, 22 December 2026 · 12:00 PM · 2 guests', $lineItems[0]['price_data']['product_data']['description']);
        $this->assertSame(4500, $lineItems[0]['price_data']['unit_amount']);
        $this->assertSame(1, $lineItems[0]['quantity']);

        $this->assertSame('Roast Chicken', $lineItems[1]['price_data']['product_data']['name']);
        $this->assertSame('Food for Table TBL-07', $lineItems[1]['price_data']['product_data']['description']);
        $this->assertSame(1250, $lineItems[1]['price_data']['unit_amount']);
        $this->assertSame(1, $lineItems[1]['quantity']);

        $this->assertSame('House Red (175ml)', $lineItems[2]['price_data']['product_data']['name']);
        $this->assertSame('Drinks for Table TBL-07', $lineItems[2]['price_data']['product_data']['description']);
        $this->assertSame(650, $lineItems[2]['price_data']['unit_amount']);
        $this->assertSame(2, $lineItems[2]['quantity']);

        $this->assertSame(7050, collect($lineItems)->sum(fn (array $item): int => $item['price_data']['unit_amount'] * $item['quantity']));
    }

    public function test_stripe_line_items_allocate_section_discount_and_still_total_the_order(): void
    {
        [$order, $cart] = $this->makeStripeTableCart(5640);

        $lineItems = $this->stripeLineItemsFor($order, $cart, [
            5 => ['original_amount' => 7050, 'final_amount' => 5640],
        ]);

        $this->assertCount(3, $lineItems);
        $this->assertSame(3600, $lineItems[0]['price_data']['unit_amount']);
        $this->assertSame(1000, $lineItems[1]['price_data']['unit_amount']);
        $this->assertSame(520, $lineItems[2]['price_data']['unit_amount']);
        $this->assertSame(2, $lineItems[2]['quantity']);
        $this->assertSame(5640, collect($lineItems)->sum(fn (array $item): int => $item['price_data']['unit_amount'] * $item['quantity']));
    }

    public function test_stripe_line_items_show_hall_and_event_cart_details(): void
    {
        $hallItem = new BookableItem;
        $hallItem->forceFill(['section_id' => 7, 'name' => 'The Boardroom', 'price' => 5000]);
        $hallLine = new CartItem;
        $hallLine->forceFill([
            'bookable_item_id' => 2,
            'quantity' => 3,
            'metadata' => [
                'type' => 'hall',
                'booking_date' => '2026-12-22',
                'start_time' => '2026-12-22 09:00:00',
                'end_time' => '2026-12-22 12:00:00',
                'slot_selections' => ['9:00 AM - 10:00 AM', '10:00 AM - 11:00 AM', '11:00 AM - 12:00 PM'],
                'guests' => 8,
                'price' => 15000,
            ],
        ]);
        $hallLine->setRelation('item', $hallItem);

        $eventItem = new BookableItem;
        $eventItem->forceFill(['section_id' => 9, 'name' => 'Club Supper', 'price' => 2000]);
        $eventLine = new CartItem;
        $eventLine->forceFill([
            'bookable_item_id' => 3,
            'quantity' => 2,
            'metadata' => [
                'type' => 'event',
                'starts_at' => '2026-12-22 19:00:00',
                'tickets' => 2,
                'price' => 4000,
            ],
        ]);
        $eventLine->setRelation('item', $eventItem);

        $order = new Order;
        $order->forceFill(['reference' => 'CEC-2026-000002', 'final_amount' => 19000]);

        $lineItems = $this->stripeLineItemsFor($order, new EloquentCollection([$hallLine, $eventLine]), [
            7 => ['original_amount' => 15000, 'final_amount' => 15000],
            9 => ['original_amount' => 4000, 'final_amount' => 4000],
        ]);

        $this->assertCount(2, $lineItems);
        $this->assertSame('The Boardroom', $lineItems[0]['price_data']['product_data']['name']);
        $this->assertSame(5000, $lineItems[0]['price_data']['unit_amount']);
        $this->assertSame(3, $lineItems[0]['quantity']);
        $this->assertStringContainsString('22 December 2026', $lineItems[0]['price_data']['product_data']['description']);
        $this->assertStringContainsString('9:00 AM - 10:00 AM', $lineItems[0]['price_data']['product_data']['description']);
        $this->assertStringContainsString('3 hours', $lineItems[0]['price_data']['product_data']['description']);
        $this->assertStringContainsString('8 guests', $lineItems[0]['price_data']['product_data']['description']);

        $this->assertSame('Club Supper', $lineItems[1]['price_data']['product_data']['name']);
        $this->assertSame(2000, $lineItems[1]['price_data']['unit_amount']);
        $this->assertSame(2, $lineItems[1]['quantity']);
        $this->assertSame('Tue, 22 December 2026, 7:00 PM · 2 tickets', $lineItems[1]['price_data']['product_data']['description']);
    }

    public function test_checkout_creates_table_booking_and_linked_food_order(): void
    {
        $user = User::factory()->create();
        $table = $this->makeTable();
        $item = $this->makeMenuItem();
        $drink = $this->makeDrinkItem();

        $this->actingAs($user)
            ->post(route('cart.add.table', $table), [
                'date' => now()->addDay()->toDateString(),
                'time' => '19:00',
                'guests' => 3,
                'food_item_id' => $item->id,
                'menu' => [$drink->id => 2],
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
        $this->assertSame(2550, $foodOrder->price_locked);

        $this->assertDatabaseHas('food_order_items', [
            'food_order_id' => $foodOrder->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
            'unit_price' => 1250,
        ]);
        $this->assertDatabaseHas('food_order_items', [
            'food_order_id' => $foodOrder->id,
            'menu_item_id' => $drink->id,
            'quantity' => 2,
            'unit_price' => 650,
        ]);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(7050, (int) $order->final_amount);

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

    public function test_paid_table_order_is_automatically_confirmed_when_stripe_webhook_arrives(): void
    {
        $user = User::factory()->create();
        $table = $this->makeTable();
        $item = $this->makeMenuItem();
        $drink = $this->makeDrinkItem();

        $this->actingAs($user)
            ->post(route('cart.add.table', $table), [
                'date' => now()->addDay()->toDateString(),
                'time' => '19:00',
                'guests' => 2,
                'food_item_id' => $item->id,
                'menu' => [$drink->id => 2],
            ])
            ->assertRedirect();

        config(['cashier.secret' => null]);

        $this->actingAs($user)
            ->post(route('cart.checkout'))
            ->assertRedirect(route('cart.index'));

        $order = Order::query()->latest('id')->firstOrFail();
        $booking = Booking::query()
            ->where('bookingable_type', DiningTable::class)
            ->where('bookingable_id', $table->id)
            ->firstOrFail();
        $foodOrder = FoodOrder::query()->where('booking_id', $booking->id)->firstOrFail();

        $this->assertSame('pending', $order->status);
        $this->assertSame(Booking::REQUESTED, $booking->status);
        $this->assertSame(FoodOrder::REQUESTED, $foodOrder->status);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'booking_id' => $booking->id]);

        config(['cashier.webhook.secret' => null]);

        $this->postJson(route('stripe.webhook'), [
            'id' => 'evt_test_auto_confirm_table',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_auto_confirm',
                    'payment_status' => 'paid',
                    'metadata' => ['type' => 'order', 'order_id' => (string) $order->id],
                ],
            ],
        ])->assertOk();

        $this->assertSame('paid', $order->refresh()->status);
        $this->assertSame('cs_test_auto_confirm', $order->stripe_session_id);
        $this->assertSame(Booking::CONFIRMED, $booking->refresh()->status);
        $this->assertNotNull($booking->confirmed_at);
        $this->assertSame(FoodOrder::CONFIRMED, $foodOrder->refresh()->status);
        $this->assertNotNull($foodOrder->approved_at);
    }

    public function test_paid_table_order_is_not_auto_confirmed_when_another_booking_clashes(): void
    {
        $user = User::factory()->create();
        $table = $this->makeTable();
        $date = now()->addDay()->toDateString();

        $booking = $this->makeBooking($table, $date, '19:00', '21:00');
        $clash = $this->makeBooking($table, $date, '20:00', '22:00');
        $clash->update(['status' => Booking::CONFIRMED, 'confirmed_at' => now()]);

        $foodOrder = $this->makeLinkedFoodOrder($booking);

        $order = $this->makePendingTableOrder($user, $booking, $this->makeBookableTableItem($table));

        app(OrderPaymentService::class)->fulfillPaidOrder($order);

        $this->assertSame('paid', $order->refresh()->status);
        $this->assertSame(Booking::REQUESTED, $booking->refresh()->status);
        $this->assertSame(FoodOrder::REQUESTED, $foodOrder->refresh()->status);
    }

    public function test_auto_confirm_handles_legacy_order_items_without_booking_id_and_is_idempotent(): void
    {
        $user = User::factory()->create();
        $table = $this->makeTable();
        $date = now()->addDay()->toDateString();

        $booking = $this->makeBooking($table, $date, '19:00', '21:00');
        $booking->update(['user_id' => $user->id]);
        $foodOrder = $this->makeLinkedFoodOrder($booking);

        $order = $this->makePendingTableOrder($user, $booking, $this->makeBookableTableItem($table), withBookingId: false);

        app(OrderPaymentService::class)->fulfillPaidOrder($order);

        $this->assertSame(Booking::CONFIRMED, $booking->refresh()->status);
        $this->assertSame(FoodOrder::CONFIRMED, $foodOrder->refresh()->status);

        $confirmedAt = $booking->confirmed_at?->toDateTimeString();

        app(OrderPaymentService::class)->fulfillPaidOrder($order);

        $this->assertSame($confirmedAt, $booking->refresh()->confirmed_at?->toDateTimeString());
        $this->assertSame(Booking::CONFIRMED, $booking->status);
    }

    public function test_account_bookings_index_states_the_name_of_each_booked_item(): void
    {
        $user = User::factory()->create();
        $table = $this->makeTable();
        $hall = Hall::create([
            'name' => 'The Boardroom',
            'slug' => 'boardroom',
            'capacity' => 20,
            'capacity_seated' => 18,
            'min_hours' => 1,
            'active' => true,
        ]);
        $event = Event::create([
            'name' => 'Club Supper',
            'slug' => 'club-supper',
            'starts_at' => now()->addDay()->setHour(19)->setMinute(0)->second(0),
            'ends_at' => now()->addDay()->setHour(21)->setMinute(0)->second(0),
            'capacity' => 50,
            'tickets_per_booking' => 10,
            'price_per_ticket' => 2000,
            'active' => true,
        ]);

        foreach ([[DiningTable::class, $table], [Hall::class, $hall], [Event::class, $event]] as [$type, $bookingable]) {
            Booking::create([
                'user_id' => $user->id,
                'bookingable_type' => $type,
                'bookingable_id' => $bookingable->id,
                'status' => Booking::CONFIRMED,
                'start_time' => now()->addDay()->setHour(10)->setMinute(0)->second(0),
                'end_time' => now()->addDay()->setHour(12)->setMinute(0)->second(0),
                'guests' => 2,
                'price_locked' => 4500,
                'original_amount' => 4500,
                'final_amount' => 4500,
            ]);
        }

        $this->actingAs($user)
            ->get(route('account.bookings.index'))
            ->assertOk()
            ->assertSee('Table TBL-07')
            ->assertSee('The Boardroom')
            ->assertSee('Club Supper')
            ->assertDontSee('>Booking</h3>', false)
            ->assertSee('href="'.route('membership.index').'"', false)
            ->assertSee('href="'.route('rooms.index').'"', false)
            ->assertSee('href="'.route('events.index').'"', false)
            ->assertSee('href="'.route('dining').'"', false)
            ->assertSee('href="'.route('contact').'"', false);
    }

    private function makeBookableTableItem(DiningTable $table): BookableItem
    {
        $section = Section::query()->firstOrCreate(
            ['slug' => 'dining'],
            ['name' => 'Dining', 'type' => Section::TYPE_CART, 'access_type' => Section::ACCESS_OPEN, 'active' => true]
        );

        return BookableItem::create([
            'section_id' => $section->id,
            'source_type' => DiningTable::class,
            'source_id' => $table->id,
            'name' => 'Table '.$table->number,
            'price' => 4500,
            'pricing_unit' => 'flat',
            'is_active' => true,
        ]);
    }

    private function makeLinkedFoodOrder(Booking $booking): FoodOrder
    {
        return FoodOrder::create([
            'user_id' => $booking->user_id,
            'booking_id' => $booking->id,
            'type' => 'personal',
            'status' => FoodOrder::REQUESTED,
            'requested_for' => $booking->start_time,
            'location' => 'Table TBL-07',
            'price_locked' => 1250,
        ]);
    }

    private function makePendingTableOrder(User $user, Booking $booking, BookableItem $bookableItem, bool $withBookingId = true): Order
    {
        $order = Order::create([
            'user_id' => $user->id,
            'status' => 'pending',
            'original_amount' => 4500,
            'discount_amount' => 0,
            'final_amount' => 4500,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'bookable_item_id' => $bookableItem->id,
            'booking_id' => $withBookingId ? $booking->id : null,
            'name' => 'Table TBL-07',
            'unit_price' => 4500,
            'quantity' => 1,
            'original_amount' => 4500,
            'discount_amount' => 0,
            'final_amount' => 4500,
        ]);

        return $order;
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

    /**
     * @return array{0: Order, 1: EloquentCollection}
     */
    private function makeStripeTableCart(int $orderFinalAmount): array
    {
        $bookable = new BookableItem;
        $bookable->forceFill(['section_id' => 5, 'name' => 'Table TBL-07', 'price' => 4500]);

        $line = new CartItem;
        $line->forceFill([
            'bookable_item_id' => 1,
            'quantity' => 1,
            'metadata' => [
                'type' => 'table',
                'table_price' => 4500,
                'food_total' => 2550,
                'price' => 7050,
                'guests' => 2,
                'start_time' => '2026-12-22 12:00:00',
                'end_time' => '2026-12-22 14:00:00',
                'menu_items' => [
                    ['id' => 1, 'name' => 'Roast Chicken', 'qty' => 1, 'unit_price' => 1250, 'line_total' => 1250, 'category_name' => 'Food'],
                    ['id' => 2, 'name' => 'House Red (175ml)', 'qty' => 2, 'unit_price' => 650, 'line_total' => 1300, 'category_name' => 'Drinks'],
                ],
            ],
        ]);
        $line->setRelation('item', $bookable);

        $order = new Order;
        $order->forceFill(['reference' => 'CEC-2026-000001', 'final_amount' => $orderFinalAmount]);

        return [$order, new EloquentCollection([$line])];
    }

    /**
     * @param  array<int, array<string, mixed>>  $sectionQuotes
     * @return array<int, array<string, mixed>>
     */
    private function stripeLineItemsFor(Order $order, EloquentCollection $cart, array $sectionQuotes): array
    {
        $method = new \ReflectionMethod(CartController::class, 'stripeLineItems');

        return $method->invoke(app(CartController::class), $order, $cart, $sectionQuotes);
    }

    private function makeMenuItem(bool $active = true): MenuItem
    {
        $category = MenuCategory::query()->firstOrCreate(
            ['name' => 'Food'],
            ['order' => 1, 'active' => true]
        );

        return MenuItem::query()->create([
            'menu_category_id' => $category->id,
            'name' => 'Roast Chicken',
            'description' => 'Served with seasonal vegetables.',
            'price' => 1250,
            'active' => $active,
        ]);
    }

    private function makeDrinkItem(): MenuItem
    {
        $category = MenuCategory::query()->firstOrCreate(
            ['name' => 'Drinks'],
            ['order' => 2, 'active' => true]
        );

        return MenuItem::query()->create([
            'menu_category_id' => $category->id,
            'name' => 'House Red (175ml)',
            'description' => 'A smooth, medium-bodied red.',
            'price' => 650,
            'active' => true,
        ]);
    }
}
