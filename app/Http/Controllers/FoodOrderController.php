<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\FoodOrder;
use App\Models\Hall;
use App\Models\MenuItem;
use App\Services\PricingService;
use App\Services\SectionUsageRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class FoodOrderController extends Controller
{
    public function __construct(private PricingService $pricing, private SectionUsageRecorder $sectionUsage) {}

    public function index(Request $request): View
    {
        return view('account.food-orders.index', [
            'orders' => $request->user()->foodOrders()->with('items.menuItem')->latest()->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('account.food-orders.create', [
            'items' => MenuItem::query()->active()->with('category')->orderBy('name')->get(),
            'hallBookings' => auth()->user()->bookings()
                ->where('status', Booking::CONFIRMED)
                ->where('bookingable_type', Hall::class)
                ->where('start_time', '>=', now())
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:personal,party'],
            'requested_for' => ['required', 'date', 'after:now'],
            'dietary_notes' => ['nullable', 'string', 'max:1000'],
            'dietary_consent' => ['accepted'],
            'location' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $order = DB::transaction(function () use ($request, $data) {
            $order = FoodOrder::query()->create([
                'user_id' => $request->user()->id,
                'booking_id' => $data['booking_id'] ?? null,
                'type' => $data['type'],
                'status' => FoodOrder::REQUESTED,
                'requested_for' => $data['requested_for'],
                'dietary_notes' => $data['dietary_notes'] ?? null,
                'location' => $data['location'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? null,
                'expires_at' => now()->addHours(72),
            ]);

            foreach ($data['items'] as $row) {
                $item = MenuItem::query()->findOrFail($row['id']);
                $order->items()->create([
                    'menu_item_id' => $item->id,
                    'quantity' => (int) $row['qty'],
                    'unit_price' => $item->price,
                ]);
            }

            $linked = $order->booking_id ? Booking::query()->find($order->booking_id) : null;
            $order->load('user.membership');
            $quote = $this->pricing->foodOrderQuote($order, $linked);
            $order->update(['price_locked' => $quote['final_amount']]);

            try {
                $this->sectionUsage->recordFoodOrder($order, $quote);
            } catch (\Throwable $e) {
                Log::warning('Food order section usage recording failed', ['food_order_id' => $order->id, 'error' => $e->getMessage()]);
            }

            return $order;
        });

        return redirect()->route('account.food-orders.show', $order)
            ->with('status', 'Your food order request has been sent for approval.');
    }

    public function show(FoodOrder $foodOrder): View
    {
        abort_unless($foodOrder->user_id === auth()->id() || auth()->user()->isStaffLike(), 403);

        return view('account.food-orders.show', [
            'order' => $foodOrder->load(['items.menuItem', 'booking']),
        ]);
    }

    public function createForBooking(Request $request, Booking $booking): View
    {
        $this->ensureDiningBooking($request, $booking);

        return view('account.bookings.food', [
            'booking' => $booking->load(['bookingable', 'foodOrders.items.menuItem']),
            'items' => MenuItem::query()->active()->with('category')->orderBy('name')->get(),
        ]);
    }

    public function storeForBooking(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureDiningBooking($request, $booking);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.qty' => ['nullable', 'integer', 'min:0', 'max:50'],
            'dietary_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $selected = collect($data['items'])
            ->filter(fn (array $row): bool => (int) ($row['qty'] ?? 0) > 0)
            ->values();

        if ($selected->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Choose at least one item before adding food to this table.']);
        }

        $order = DB::transaction(function () use ($request, $booking, $data, $selected) {
            $table = $booking->bookingable;

            $order = FoodOrder::query()->create([
                'user_id' => $request->user()->id,
                'booking_id' => $booking->id,
                'type' => 'personal',
                'status' => FoodOrder::REQUESTED,
                'requested_for' => $booking->start_time,
                'dietary_notes' => $data['dietary_notes'] ?? null,
                'location' => $table instanceof DiningTable ? 'Table '.$table->number : null,
                'expires_at' => now()->addHours(72),
            ]);

            foreach ($selected as $row) {
                $item = MenuItem::query()->findOrFail($row['id']);

                $order->items()->create([
                    'menu_item_id' => $item->id,
                    'quantity' => (int) $row['qty'],
                    'unit_price' => (int) $item->price,
                ]);
            }

            $order->load('user.membership');
            $quote = $this->pricing->foodOrderQuote($order, null);
            $order->update(['price_locked' => $quote['final_amount']]);

            try {
                $this->sectionUsage->recordFoodOrder($order, $quote);
            } catch (\Throwable $e) {
                Log::warning('Food order section usage recording failed', ['food_order_id' => $order->id, 'error' => $e->getMessage()]);
            }

            return $order;
        });

        return redirect()->route('account.food-orders.show', $order)
            ->with('status', 'Food items added to your table. The club will confirm your order.');
    }

    private function ensureDiningBooking(Request $request, Booking $booking): void
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        abort_unless($booking->bookingable_type === DiningTable::class, 404);
        abort_if(in_array($booking->status, [
            Booking::CANCELLED,
            Booking::REJECTED,
            Booking::EXPIRED,
            Booking::NO_SHOW,
        ], true), 403);
    }
}
