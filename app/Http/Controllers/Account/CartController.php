<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\BookableItem;
use App\Models\CartItem;
use App\Models\DiningTable;
use App\Models\Event;
use App\Models\FoodOrder;
use App\Models\Hall;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Section;
use App\Services\BookingService;
use App\Services\OrderPaymentService;
use App\Services\PricingService;
use App\Services\SectionPricingService;
use App\Services\TableAvailability;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Cashier\Cashier;

class CartController extends Controller
{
    public function __construct(
        private SectionPricingService $sectionPricing,
        private PricingService $pricing,
        private TableAvailability $tableAvailability,
    ) {}

    public function index(Request $request): View
    {
        if ($request->user() && session()->has('cart_items')) {
            $sessionItems = session('cart_items', []);
            foreach ($sessionItems as $sItem) {
                CartItem::query()->create([
                    'user_id' => $request->user()->id,
                    'bookable_item_id' => $sItem['bookable_item_id'],
                    'quantity' => $sItem['quantity'],
                    'metadata' => $sItem['metadata'] ?? [],
                ]);
            }
            session()->forget('cart_items');
        }

        $items = $this->getCartItems($request);

        $quotes = [];
        $grouped = $items instanceof Collection ? $items->groupBy(fn ($line) => $line->item->section_id) : $items->groupBy(fn ($line) => $line->item->section_id);

        foreach ($grouped as $sectionId => $lines) {
            $section = $lines->first()->item->section;
            $subtotal = $lines->sum(function ($line) {
                $meta = $line->metadata ?? [];
                if (isset($meta['price'])) {
                    return (int) $meta['price'];
                }

                return (int) $line->item->price * (int) $line->quantity;
            });
            $quotes[$sectionId] = $section
                ? $this->sectionPricing->quote($request->user(), $section, $subtotal)
                : ['allowed' => true, 'original_amount' => $subtotal, 'discount_amount' => 0, 'final_amount' => $subtotal, 'discount_type' => null, 'discount_value' => 0, 'plan_id' => null];
        }

        return view('account.cart.index', [
            'items' => $items,
            'quotes' => $quotes,
            'total' => collect($quotes)->sum('final_amount'),
        ]);
    }

    private function getCartItems(Request $request)
    {
        if ($request->user()) {
            return CartItem::query()->with(['item.section'])->where('user_id', $request->user()->id)->get();
        }

        $sessionItems = session('cart_items', []);

        return collect($sessionItems)->map(function ($arr, $key) {
            $item = BookableItem::with('section')->find($arr['bookable_item_id']);
            if (! $item) {
                return null;
            }

            return (object) [
                'id' => $key,
                'bookable_item_id' => $arr['bookable_item_id'],
                'quantity' => $arr['quantity'],
                'metadata' => $arr['metadata'] ?? [],
                'item' => $item,
            ];
        })->filter();
    }

    public function add(Request $request, BookableItem $item): RedirectResponse
    {
        $item->loadMissing('section');
        abort_unless($item->is_active && $item->section?->active, 404);

        $data = $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:50']]);
        $qty = max(1, (int) ($data['quantity'] ?? 1));

        if ($request->user()) {
            $row = CartItem::query()->firstOrNew([
                'user_id' => $request->user()->id,
                'bookable_item_id' => $item->id,
            ]);
            $row->quantity = min(50, (int) ($row->quantity ?? 0) + $qty);
            $row->save();
        } else {
            $cart = session('cart_items', []);
            $found = false;
            foreach ($cart as &$cItem) {
                if ($cItem['bookable_item_id'] == $item->id) {
                    $cItem['quantity'] = min(50, $cItem['quantity'] + $qty);
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $cart[] = [
                    'bookable_item_id' => $item->id,
                    'quantity' => $qty,
                    'metadata' => [],
                ];
            }
            session(['cart_items' => $cart]);
        }

        return back()->with('status', 'Added to cart.');
    }

    public function addHall(Request $request, Hall $hall): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date'],
            'slot_selection' => ['nullable', 'array'],
            'slot_selection.*' => ['required', 'string'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.$hall->capacity],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $slotSelections = $data['slot_selection'] ?? [];
        $calculatedHours = ! empty($slotSelections) ? count($slotSelections) : max(1, (int) round(Carbon::parse($data['start_time'])->diffInMinutes(Carbon::parse($data['end_time'])) / 60));

        app(BookingService::class)->validateHallRules($hall, Carbon::parse($data['start_time']), Carbon::parse($data['end_time']));

        $meetingSection = Section::query()->firstOrCreate(
            ['slug' => 'meeting-rooms'],
            ['name' => 'Meeting Rooms', 'type' => Section::TYPE_SLOT, 'access_type' => Section::ACCESS_MEMBERS_ONLY, 'active' => true]
        );

        $bookingDate = Carbon::parse($data['booking_date']);
        $rate = $hall->rateFor($bookingDate);
        $unitPrice = $rate ? (int) $rate->standard_price_per_hour : 5000;
        $standardSubtotal = (int) round($unitPrice * $calculatedHours);

        if ($user && $user->hasMemberAccess()) {
            $quote = $this->sectionPricing->quote($user, $meetingSection, $standardSubtotal);
            $totalPrice = $quote['final_amount'];
        } else {
            $totalPrice = $standardSubtotal;
        }

        $bookableItem = BookableItem::query()->firstOrCreate(
            ['source_type' => Hall::class, 'source_id' => $hall->id],
            [
                'section_id' => $meetingSection->id,
                'name' => $hall->name,
                'description' => $hall->description,
                'price' => $unitPrice,
                'pricing_unit' => 'hour',
                'capacity' => $hall->capacity,
                'is_active' => (bool) $hall->active,
            ]
        );

        $metadata = [
            'type' => 'hall',
            'hall_id' => $hall->id,
            'hall_name' => $hall->name,
            'booking_date' => $data['booking_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'slot_selections' => $slotSelections,
            'guests' => $data['guests'],
            'notes' => $data['notes'] ?? null,
            'price' => $totalPrice,
        ];

        if ($user) {
            CartItem::query()->create([
                'user_id' => $user->id,
                'bookable_item_id' => $bookableItem->id,
                'quantity' => $calculatedHours,
                'metadata' => $metadata,
            ]);
        } else {
            $cart = session('cart_items', []);
            $cart[] = [
                'bookable_item_id' => $bookableItem->id,
                'quantity' => $calculatedHours,
                'metadata' => $metadata,
            ];
            session(['cart_items' => $cart]);
        }

        return redirect()->route('cart.index')->with('status', 'Meeting room added to cart.');
    }

    public function addEvent(Request $request, Event $event): RedirectResponse
    {
        $user = $request->user();
        if ($event->members_only && (! $user || ! $user->hasMemberAccess())) {
            return back()->with('status', 'This event is exclusive to club members.');
        }

        $data = $request->validate([
            'tickets' => ['required', 'integer', 'min:1', 'max:'.$event->tickets_per_booking],
        ]);

        $eventsSection = Section::query()->firstOrCreate(
            ['slug' => 'events'],
            ['name' => 'Events', 'type' => Section::TYPE_SLOT, 'access_type' => Section::ACCESS_MEMBERS_ONLY, 'active' => true]
        );

        $tickets = (int) $data['tickets'];
        $isMember = $user && $user->hasMemberAccess();
        $quote = $this->pricing->eventQuote($event, $isMember, $tickets);
        $totalPrice = $quote['final_amount'];

        $bookableItem = BookableItem::query()->firstOrCreate(
            ['source_type' => Event::class, 'source_id' => $event->id],
            [
                'section_id' => $eventsSection->id,
                'name' => $event->name,
                'description' => $event->description,
                'price' => (int) $event->price_per_ticket,
                'pricing_unit' => 'flat',
                'capacity' => $event->capacity,
                'is_active' => (bool) $event->active,
            ]
        );

        $metadata = [
            'type' => 'event',
            'event_id' => $event->id,
            'event_name' => $event->name,
            'starts_at' => $event->starts_at->toDateTimeString(),
            'ends_at' => $event->ends_at->toDateTimeString(),
            'tickets' => $tickets,
            'price' => $totalPrice,
        ];

        if ($user) {
            CartItem::query()->create([
                'user_id' => $user->id,
                'bookable_item_id' => $bookableItem->id,
                'quantity' => $tickets,
                'metadata' => $metadata,
            ]);
        } else {
            $cart = session('cart_items', []);
            $cart[] = [
                'bookable_item_id' => $bookableItem->id,
                'quantity' => $tickets,
                'metadata' => $metadata,
            ];
            session(['cart_items' => $cart]);
        }

        return redirect()->route('cart.index')->with('status', 'Event tickets added to cart.');
    }

    public function addTable(Request $request, DiningTable $table): RedirectResponse
    {
        abort_unless($table->active, 404);

        $table->loadMissing('category');

        $data = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i', function (string $attribute, mixed $value, \Closure $fail): void {
                $minute = (int) substr((string) $value, 3, 2);
                if ($minute % 30 !== 0) {
                    $fail('Times must be in 30-minute increments.');
                }
            }],
            'guests' => ['required', 'integer', 'min:1', 'max:'.$table->capacity],
            'notes' => ['nullable', 'string', 'max:500'],
            'food_item_id' => ['nullable', 'integer', 'exists:menu_items,id'],
            'menu' => ['nullable', 'array'],
            'menu.*' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        $start = Carbon::parse($data['date'].' '.$data['time'], 'Europe/London')->utc();
        $end = $start->copy()->addHours(2);

        $this->assertTableAvailable($table, $start, $end);

        $menuItems = [];
        $foodTotal = 0;

        // Food is optional and limited to a single dish at quantity 1; it is
        // chosen via food_item_id, never via the drinks quantity fields.
        if (! empty($data['food_item_id'] ?? null)) {
            $foodItem = MenuItem::query()
                ->with('category')
                ->whereKey($data['food_item_id'])
                ->where('active', true)
                ->first();

            if (! $foodItem || ! $foodItem->category?->isFood()) {
                throw ValidationException::withMessages([
                    'food_item_id' => 'Please choose one available dish from the Food menu, or leave food unselected.',
                ]);
            }

            $menuItems[] = [
                'id' => $foodItem->id,
                'name' => $foodItem->name,
                'qty' => 1,
                'unit_price' => (int) $foodItem->price,
                'line_total' => (int) $foodItem->price,
                'category_name' => $foodItem->category->name,
            ];
            $foodTotal += (int) $foodItem->price;
        }

        foreach (($data['menu'] ?? []) as $menuItemId => $quantity) {
            $quantity = (int) $quantity;

            if ($quantity < 1) {
                continue;
            }

            $menuItem = MenuItem::query()
                ->with('category')
                ->whereKey($menuItemId)
                ->where('active', true)
                ->first();

            if (! $menuItem) {
                continue;
            }

            if ($menuItem->category?->isFood()) {
                throw ValidationException::withMessages([
                    'menu' => 'Please choose only one food item, at quantity 1, using the Food options above.',
                ]);
            }

            $lineTotal = (int) $menuItem->price * $quantity;
            $foodTotal += $lineTotal;
            $menuItems[] = [
                'id' => $menuItem->id,
                'name' => $menuItem->name,
                'qty' => $quantity,
                'unit_price' => (int) $menuItem->price,
                'line_total' => $lineTotal,
                'category_name' => $menuItem->category?->name,
            ];
        }

        return $this->addTableToCart(
            $request,
            $table,
            $start,
            $end,
            $data['date'],
            (int) $data['guests'],
            $data['notes'] ?? null,
            $menuItems,
            $foodTotal,
        );
    }

    public function addMenuItem(Request $request, MenuItem $item): RedirectResponse
    {
        abort_unless($item->active, 404);

        $data = $request->validate([
            'table_id' => ['required', 'integer', 'exists:dining_tables,id'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i', function (string $attribute, mixed $value, \Closure $fail): void {
                $minute = (int) substr((string) $value, 3, 2);
                if ($minute % 30 !== 0) {
                    $fail('Times must be in 30-minute increments.');
                }
            }],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'guests' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $table = DiningTable::query()->with('category')->findOrFail($data['table_id']);
        abort_unless($table->active, 404);

        if ((int) $data['guests'] > (int) $table->capacity) {
            throw ValidationException::withMessages([
                'guests' => 'Table '.$table->number.' seats up to '.$table->capacity.' guests. Please choose another table or reduce the guest count.',
            ]);
        }

        $start = Carbon::parse($data['date'].' '.$data['time'], 'Europe/London')->utc();
        $end = $start->copy()->addHours(2);

        $this->assertTableAvailable($table, $start, $end);

        $quantity = (int) $data['quantity'];
        $lineTotal = (int) $item->price * $quantity;

        $menuItems = [[
            'id' => $item->id,
            'name' => $item->name,
            'qty' => $quantity,
            'unit_price' => (int) $item->price,
            'line_total' => $lineTotal,
            'category_name' => $item->category?->name,
        ]];

        return $this->addTableToCart(
            $request,
            $table,
            $start,
            $end,
            $data['date'],
            (int) $data['guests'],
            $data['notes'] ?? null,
            $menuItems,
            $lineTotal,
        );
    }

    private function assertTableAvailable(DiningTable $table, Carbon $start, Carbon $end): void
    {
        if ($start->lte(now())) {
            throw ValidationException::withMessages([
                'time' => 'Please choose a future date and time.',
            ]);
        }

        $startLondon = $start->copy()->setTimezone('Europe/London');
        $endLondon = $end->copy()->setTimezone('Europe/London');

        if (! $this->tableAvailability->isWithinOpeningHours($startLondon, $endLondon)) {
            throw ValidationException::withMessages([
                'time' => $this->tableAvailability->openingHoursMessage($startLondon),
            ]);
        }

        if ($this->tableAvailability->hasBookingClash($table, $start, $end)) {
            throw ValidationException::withMessages([
                'table_id' => 'Table '.$table->number.' is already booked at that date and time. Please choose another table or time.',
            ]);
        }
    }

    /**
     * @param  array<int, array{id: int, name: string, qty: int, unit_price: int, line_total: int}>  $menuItems
     */
    private function addTableToCart(
        Request $request,
        DiningTable $table,
        Carbon $start,
        Carbon $end,
        string $bookingDate,
        int $guests,
        ?string $notes,
        array $menuItems,
        int $foodTotal,
    ): RedirectResponse {
        $table->loadMissing('category');

        $diningSection = Section::query()->firstOrCreate(
            ['slug' => 'dining'],
            ['name' => 'Dining', 'type' => Section::TYPE_CART, 'access_type' => Section::ACCESS_OPEN, 'active' => true]
        );

        $tablePrice = (int) ($table->category?->standard_price ?? 0);

        $bookableItem = BookableItem::query()->updateOrCreate(
            ['source_type' => DiningTable::class, 'source_id' => $table->id],
            [
                'section_id' => $diningSection->id,
                'name' => 'Table '.$table->number,
                'description' => $table->description,
                'price' => $tablePrice,
                'pricing_unit' => 'flat',
                'capacity' => $table->capacity,
                'is_active' => true,
            ]
        );

        $metadata = [
            'type' => 'table',
            'table_id' => $table->id,
            'table_number' => $table->number,
            'booking_date' => $bookingDate,
            'start_time' => $start->toDateTimeString(),
            'end_time' => $end->toDateTimeString(),
            'guests' => $guests,
            'notes' => $notes,
            'menu_items' => $menuItems,
            'table_price' => $tablePrice,
            'food_total' => $foodTotal,
            'price' => $tablePrice + $foodTotal,
        ];

        if ($request->user()) {
            $existing = CartItem::query()
                ->where('user_id', $request->user()->id)
                ->where('bookable_item_id', $bookableItem->id)
                ->get()
                ->first(function (CartItem $line) use ($table, $start, $end): bool {
                    $meta = $line->metadata ?? [];

                    if (($meta['type'] ?? null) !== 'table'
                        || (int) ($meta['table_id'] ?? 0) !== $table->id
                        || empty($meta['start_time'])
                        || empty($meta['end_time'])) {
                        return false;
                    }

                    return Carbon::parse($meta['start_time'])->lt($end)
                        && Carbon::parse($meta['end_time'])->gt($start);
                });

            if ($existing) {
                $existing->metadata = $this->mergeTableCartMetadata(
                    $existing->metadata ?? [],
                    $metadata,
                    $table,
                    $start,
                    $end,
                );
                $existing->save();

                return redirect()->route('cart.index')->with('status', 'Added to your existing table in the cart.');
            }

            CartItem::query()->create([
                'user_id' => $request->user()->id,
                'bookable_item_id' => $bookableItem->id,
                'quantity' => 1,
                'metadata' => $metadata,
            ]);
        } else {
            $cart = session('cart_items', []);
            $merged = false;

            foreach ($cart as $index => $line) {
                $meta = $line['metadata'] ?? [];

                if (($meta['type'] ?? null) !== 'table'
                    || (int) ($meta['table_id'] ?? 0) !== $table->id
                    || empty($meta['start_time'])
                    || empty($meta['end_time'])) {
                    continue;
                }

                if (! Carbon::parse($meta['start_time'])->lt($end) || ! Carbon::parse($meta['end_time'])->gt($start)) {
                    continue;
                }

                $cart[$index]['metadata'] = $this->mergeTableCartMetadata($meta, $metadata, $table, $start, $end);
                $merged = true;
                break;
            }

            if (! $merged) {
                $cart[] = [
                    'bookable_item_id' => $bookableItem->id,
                    'quantity' => 1,
                    'metadata' => $metadata,
                ];
            }

            session(['cart_items' => $cart]);
        }

        return redirect()->route('cart.index')->with('status', 'Table added to your cart.');
    }

    /**
     * Merge a new table/food selection into an identical cart line (same table,
     * same start time) or reject it when the windows merely overlap.
     *
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    private function mergeTableCartMetadata(array $existing, array $incoming, DiningTable $table, Carbon $start, Carbon $end): array
    {
        $existingStart = Carbon::parse($existing['start_time']);

        if (! $existingStart->equalTo($start)) {
            throw ValidationException::withMessages([
                'table_id' => 'Table '.$table->number.' is already in your cart for an overlapping time. Please remove it from the cart or choose another table or time.',
            ]);
        }

        $mergedItems = [];

        foreach (array_merge($existing['menu_items'] ?? [], $incoming['menu_items'] ?? []) as $row) {
            $id = (int) $row['id'];

            if (! isset($mergedItems[$id])) {
                $mergedItems[$id] = $row;

                continue;
            }

            $quantity = (int) $mergedItems[$id]['qty'] + (int) $row['qty'];

            if ($quantity > 50) {
                throw ValidationException::withMessages([
                    'quantity' => 'You can add at most 50 of each item for one table booking.',
                ]);
            }

            $mergedItems[$id]['qty'] = $quantity;
            $mergedItems[$id]['line_total'] = $quantity * (int) $mergedItems[$id]['unit_price'];
        }

        $foodTotal = collect($mergedItems)->sum('line_total');
        $tablePrice = (int) ($incoming['table_price'] ?? $existing['table_price'] ?? 0);

        $existing['menu_items'] = array_values($mergedItems);
        $existing['food_total'] = $foodTotal;
        $existing['table_price'] = $tablePrice;
        $existing['price'] = $tablePrice + $foodTotal;
        $existing['guests'] = max((int) ($existing['guests'] ?? 1), (int) ($incoming['guests'] ?? 1));
        $existing['notes'] = filled($incoming['notes'] ?? null) ? $incoming['notes'] : ($existing['notes'] ?? null);

        return $existing;
    }

    public function remove(Request $request, BookableItem $item): RedirectResponse
    {
        if ($request->user()) {
            CartItem::query()->where('user_id', $request->user()->id)->where('bookable_item_id', $item->id)->delete();
        } else {
            $cart = session('cart_items', []);
            $cart = array_filter($cart, fn ($line) => ($line['bookable_item_id'] ?? null) != $item->id);
            session(['cart_items' => array_values($cart)]);
        }

        return back()->with('status', 'Item removed from cart.');
    }

    public function checkout(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            session(['url.intended' => route('cart.index')]);

            return redirect()->route('login')->with('status', 'Please sign in or create an account to proceed to checkout.');
        }

        $cart = $this->getCartItems($request);
        abort_if($cart->isEmpty(), 422, 'Your cart is empty.');

        foreach ($cart as $line) {
            if (! $line->item || ! $line->item->is_active || ! $line->item->section?->active) {
                return back()->with('status', 'One or more items are no longer available.');
            }
            if ($line->item->section->isMembersOnly() && ! $user->hasMemberAccess()) {
                return back()->with('status', 'One or more items require active membership.');
            }
        }

        $stripeSectionQuotes = [];

        $order = DB::transaction(function () use ($user, $cart, &$stripeSectionQuotes) {
            $planId = $user->membership?->plan_id ?: $user->membership?->membership_category_id;
            $totals = ['original_amount' => 0, 'discount_amount' => 0, 'final_amount' => 0];
            $primarySectionId = $cart->first()->item->section_id;
            $primaryDiscountType = null;
            $primaryDiscountValue = 0;

            $order = Order::query()->create([
                'user_id' => $user->id,
                'plan_id' => $planId,
                'section_id' => $primarySectionId,
                'status' => 'pending',
                'original_amount' => 0,
                'discount_amount' => 0,
                'final_amount' => 0,
            ]);

            foreach ($cart->groupBy(fn ($line) => $line->item->section_id) as $sectionId => $lines) {
                $section = $lines->first()->item->section;
                $subtotal = $lines->sum(function ($line) {
                    $meta = $line->metadata ?? [];
                    if (isset($meta['price'])) {
                        return (int) $meta['price'];
                    }

                    return (int) $line->item->price * (int) $line->quantity;
                });
                $quote = $this->sectionPricing->quote($user, $section, $subtotal);
                $stripeSectionQuotes[(int) $sectionId] = $quote;
                if (! ($quote['allowed'] ?? true)) {
                    throw ValidationException::withMessages(['cart' => $quote['reason'] ?? 'Unable to price cart.']);
                }
                $ratio = $subtotal > 0 ? (($quote['final_amount'] ?? $subtotal) / $subtotal) : 1;
                foreach ($lines as $line) {
                    $meta = $line->metadata ?? [];
                    $lineOriginal = isset($meta['price']) ? (int) $meta['price'] : (int) $line->item->price * (int) $line->quantity;
                    $lineFinal = (int) round($lineOriginal * $ratio);

                    $booking = null;

                    if (($meta['type'] ?? '') === 'hall') {
                        $hall = Hall::query()->findOrFail($meta['hall_id']);
                        $booking = app(BookingService::class)->request($user, 'hall', $hall->id, [
                            'start' => Carbon::parse($meta['start_time']),
                            'end' => Carbon::parse($meta['end_time']),
                            'guests' => $meta['guests'] ?? 1,
                            'notes' => $meta['notes'] ?? null,
                        ]);
                    } elseif (($meta['type'] ?? '') === 'event') {
                        $event = Event::query()->findOrFail($meta['event_id']);
                        $booking = app(BookingService::class)->request($user, 'event', $event->id, [
                            'start' => $event->starts_at,
                            'end' => $event->ends_at,
                            'guests' => $meta['tickets'] ?? 1,
                        ]);
                    } elseif (($meta['type'] ?? '') === 'table') {
                        $table = DiningTable::query()->findOrFail($meta['table_id']);
                        $booking = app(BookingService::class)->request($user, 'table', $table->id, [
                            'start' => Carbon::parse($meta['start_time']),
                            'end' => Carbon::parse($meta['end_time']),
                            'guests' => (int) ($meta['guests'] ?? 1),
                            'notes' => $meta['notes'] ?? null,
                        ]);

                        if (! empty($meta['menu_items'])) {
                            $foodOrder = FoodOrder::query()->create([
                                'user_id' => $user->id,
                                'booking_id' => $booking->id,
                                'type' => 'personal',
                                'status' => FoodOrder::REQUESTED,
                                'requested_for' => $booking->start_time,
                                'dietary_notes' => $meta['notes'] ?? null,
                                'location' => 'Table '.$table->number,
                                'price_locked' => (int) ($meta['food_total'] ?? 0),
                                'expires_at' => now()->addHours(72),
                            ]);

                            foreach ($meta['menu_items'] as $row) {
                                $foodOrder->items()->create([
                                    'menu_item_id' => (int) $row['id'],
                                    'quantity' => (int) $row['qty'],
                                    'unit_price' => (int) $row['unit_price'],
                                ]);
                            }
                        }
                    }

                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'bookable_item_id' => $line->bookable_item_id,
                        'booking_id' => $booking?->id,
                        'section_id' => $line->item->section_id,
                        'name' => $line->item->name,
                        'unit_price' => (int) $line->item->price,
                        'quantity' => (int) $line->quantity,
                        'original_amount' => $lineOriginal,
                        'discount_amount' => max(0, $lineOriginal - $lineFinal),
                        'final_amount' => $lineFinal,
                    ]);
                }
                $totals['original_amount'] += (int) $quote['original_amount'];
                $totals['discount_amount'] += (int) $quote['discount_amount'];
                $totals['final_amount'] += (int) $quote['final_amount'];
                $primaryDiscountType = $quote['discount_type'] ?? $primaryDiscountType;
                $primaryDiscountValue = (int) ($quote['discount_value'] ?? $primaryDiscountValue);
            }

            $order->update($totals + ['discount_type' => $primaryDiscountType, 'discount_value' => $primaryDiscountValue]);

            return $order->refresh();
        });

        // Clear cart
        if ($user) {
            CartItem::query()->where('user_id', $user->id)->delete();
        }
        session()->forget('cart_items');

        if ((int) $order->final_amount <= 0) {
            app(OrderPaymentService::class)->fulfillPaidOrder($order);

            return redirect()->route('cart.index')->with('status', 'Order confirmed (no payment required).');
        }

        if (! config('cashier.secret')) {
            return redirect()->route('cart.index')->with('status', 'Stripe is not configured. Order '.$order->reference.' created as pending.');
        }

        $session = Cashier::stripe()->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $user->email,
            'line_items' => $this->stripeLineItems($order, $cart, $stripeSectionQuotes),
            'success_url' => route('cart.success').'?session_id={CHECKOUT_SESSION_ID}&order='.$order->id,
            'cancel_url' => route('cart.index'),
            'metadata' => ['type' => 'order', 'order_id' => (string) $order->id],
        ]);

        $order->update(['stripe_session_id' => $session->id]);

        return redirect($session->url);
    }

    /**
     * Build detailed Stripe Checkout line items mirroring the cart: the table
     * itself plus each food/drink item, hall hours and event tickets, each
     * with date/time/guest details. Section discounts from checkout are
     * allocated across the components so the amounts sum exactly to the
     * order total, with any rounding difference absorbed by the largest
     * component in the section.
     *
     * @param  array<int, array<string, mixed>>  $sectionQuotes
     * @return array<int, array{price_data: array{currency: string, product_data: array<string, string>, unit_amount: int}, quantity: int}>
     */
    private function stripeLineItems(Order $order, Collection $cart, array $sectionQuotes): array
    {
        $fallback = [[
            'price_data' => [
                'currency' => 'gbp',
                'product_data' => ['name' => 'Section order '.$order->reference],
                'unit_amount' => (int) $order->final_amount,
            ],
            'quantity' => 1,
        ]];

        /** @var array<int, array<int, array{name: string, description: string, quantity: int, amount: int}>> $componentsBySection */
        $componentsBySection = [];

        foreach ($cart as $line) {
            $meta = $line->metadata ?? [];
            $type = (string) ($meta['type'] ?? '');
            $sectionId = (int) ($line->item?->section_id ?? 0);
            $components = [];

            if ($type === 'table') {
                $tableName = (string) ($line->item?->name ?: 'Table');
                $start = isset($meta['start_time']) ? Carbon::parse($meta['start_time'])->setTimezone('Europe/London') : null;

                $when = collect([
                    $start?->format('D, j F Y'),
                    $start?->format('g:i A'),
                    isset($meta['guests']) ? ((int) $meta['guests']).' '.Str::plural('guest', (int) $meta['guests']) : null,
                    ! empty($meta['notes']) ? 'Notes: '.$meta['notes'] : null,
                ])->filter()->implode(' · ');

                $components[] = [
                    'name' => $tableName,
                    'description' => $when,
                    'quantity' => 1,
                    'amount' => (int) ($meta['table_price'] ?? 0),
                ];

                foreach (($meta['menu_items'] ?? []) as $row) {
                    $category = filled($row['category_name'] ?? null) ? $row['category_name'].' for '.$tableName : 'For '.$tableName;

                    $components[] = [
                        'name' => (string) ($row['name'] ?? 'Menu item'),
                        'description' => $category,
                        'quantity' => max(1, (int) ($row['qty'] ?? 1)),
                        'amount' => (int) ($row['line_total'] ?? ((int) ($row['unit_price'] ?? 0) * (int) ($row['qty'] ?? 1))),
                    ];
                }
            } elseif ($type === 'hall') {
                $slotSelections = $meta['slot_selections'] ?? [];
                $start = isset($meta['start_time']) ? Carbon::parse($meta['start_time']) : null;
                $end = isset($meta['end_time']) ? Carbon::parse($meta['end_time']) : null;
                $hours = max(1, (int) $line->quantity);

                $when = collect([
                    isset($meta['booking_date']) ? Carbon::parse($meta['booking_date'])->format('D, j F Y') : null,
                    ! empty($slotSelections)
                        ? implode(', ', array_map(strval(...), $slotSelections))
                        : (($start && $end) ? $start->format('g:i A').' – '.$end->format('g:i A') : null),
                    $hours.' '.Str::plural('hour', $hours),
                    isset($meta['guests']) ? ((int) $meta['guests']).' '.Str::plural('guest', (int) $meta['guests']) : null,
                    ! empty($meta['notes']) ? 'Notes: '.$meta['notes'] : null,
                ])->filter()->implode(' · ');

                $components[] = [
                    'name' => (string) ($line->item?->name ?: 'Meeting room'),
                    'description' => $when,
                    'quantity' => $hours,
                    'amount' => isset($meta['price']) ? (int) $meta['price'] : (int) ($line->item?->price ?? 0) * $hours,
                ];
            } elseif ($type === 'event') {
                $tickets = max(1, (int) ($meta['tickets'] ?? $line->quantity));

                $when = collect([
                    isset($meta['starts_at']) ? Carbon::parse($meta['starts_at'])->format('D, j F Y, g:i A') : null,
                    $tickets.' '.Str::plural('ticket', $tickets),
                ])->filter()->implode(' · ');

                $components[] = [
                    'name' => (string) ($line->item?->name ?: 'Event ticket'),
                    'description' => $when,
                    'quantity' => $tickets,
                    'amount' => isset($meta['price']) ? (int) $meta['price'] : (int) ($line->item?->price ?? 0) * $tickets,
                ];
            } else {
                $quantity = max(1, (int) $line->quantity);

                $components[] = [
                    'name' => (string) ($line->item?->name ?: 'Item'),
                    'description' => $line->item?->relationLoaded('section') ? (string) ($line->item->section?->name ?? '') : '',
                    'quantity' => $quantity,
                    'amount' => isset($meta['price']) ? (int) $meta['price'] : (int) ($line->item?->price ?? 0) * $quantity,
                ];
            }

            $componentsBySection[$sectionId] = array_merge($componentsBySection[$sectionId] ?? [], $components);
        }

        $lineItems = [];
        $total = 0;

        foreach ($sectionQuotes as $sectionId => $quote) {
            $components = $componentsBySection[(int) $sectionId] ?? [];

            if ($components === []) {
                continue;
            }

            $finalAmount = (int) ($quote['final_amount'] ?? 0);
            $rawTotal = array_sum(array_column($components, 'amount'));
            $ratio = $rawTotal > 0 ? $finalAmount / $rawTotal : 1;

            foreach ($components as $index => $component) {
                $components[$index]['final_amount'] = (int) round($component['amount'] * $ratio);
            }

            $difference = $finalAmount - array_sum(array_column($components, 'final_amount'));

            if ($difference !== 0) {
                $largestIndex = 0;

                foreach ($components as $index => $component) {
                    if ($component['amount'] > $components[$largestIndex]['amount']) {
                        $largestIndex = $index;
                    }
                }

                $components[$largestIndex]['final_amount'] += $difference;
            }

            foreach ($components as $component) {
                $componentFinal = (int) $component['final_amount'];

                if ($componentFinal <= 0) {
                    continue;
                }

                $quantity = max(1, (int) $component['quantity']);
                $name = $component['name'];

                if ($quantity > 1 && $componentFinal % $quantity === 0) {
                    $stripeQuantity = $quantity;
                    $unitAmount = intdiv($componentFinal, $quantity);
                } elseif ($quantity > 1) {
                    $stripeQuantity = 1;
                    $unitAmount = $componentFinal;
                    $name = $quantity.' × '.$name;
                } else {
                    $stripeQuantity = 1;
                    $unitAmount = $componentFinal;
                }

                $productData = ['name' => Str::limit(trim($name), 250, '')];

                if (filled($component['description'])) {
                    $productData['description'] = Str::limit($component['description'], 600, '');
                }

                $lineItems[] = [
                    'price_data' => [
                        'currency' => 'gbp',
                        'product_data' => $productData,
                        'unit_amount' => $unitAmount,
                    ],
                    'quantity' => $stripeQuantity,
                ];
                $total += $unitAmount * $stripeQuantity;
            }
        }

        if ($lineItems === [] || $total !== (int) $order->final_amount) {
            return $fallback;
        }

        return $lineItems;
    }

    public function success(Request $request): RedirectResponse
    {
        $sessionId = (string) $request->query('session_id', '');
        $orderId = $request->integer('order');

        if ($sessionId !== '' && $orderId > 0 && $request->user() && config('cashier.secret')) {
            try {
                $session = Cashier::stripe()->checkout->sessions->retrieve($sessionId);
                $sessionOrderId = (int) ($session->metadata->order_id ?? 0);

                if (($session->payment_status ?? null) === 'paid' && $sessionOrderId === $orderId) {
                    $order = Order::query()->whereKey($orderId)->where('user_id', $request->user()->id)->first();

                    if ($order) {
                        app(OrderPaymentService::class)->fulfillPaidOrder($order, $session->id ?? $sessionId);
                    }
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('cart.index')->with('status', 'Thank you. Your payment is being confirmed.');
    }

    public function services(Request $request): View
    {
        $query = BookableItem::query()->with('section')
            ->where('is_active', true)
            ->whereHas('section', fn ($q) => $q->where('active', true));

        if (! $request->user()?->canGetMemberRates()) {
            $query->whereHas('section', fn ($q) => $q->where('access_type', 'open'));
        }

        return view('account.cart.services', [
            'items' => $query->orderBy('section_id')->orderBy('name')->get()->groupBy('section.name'),
        ]);
    }
}
