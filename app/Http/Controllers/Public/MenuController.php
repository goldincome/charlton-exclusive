<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\TableAvailability;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MenuController extends Controller
{
    public function __construct(private TableAvailability $availability) {}

    public function index(): View
    {
        $categories = MenuCategory::query()
            ->where('active', true)
            ->whereHas('items', fn ($query) => $query->where('active', true))
            ->with([
                'items' => fn ($query) => $query
                    ->where('active', true)
                    ->orderBy('name')
                    ->with('allergenFlags'),
            ])
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        return view('public.menu.index', [
            'categories' => $categories,
            'allergens' => MenuItem::ALLERGENS,
        ]);
    }

    public function show(MenuItem $item): View
    {
        abort_unless($item->active, 404);

        $item->loadMissing(['category', 'allergenFlags']);

        $tables = DiningTable::query()
            ->where('active', true)
            ->with(['category', 'hall', 'images'])
            ->orderBy('number')
            ->get();

        $related = MenuItem::query()
            ->active()
            ->whereKeyNot($item->id)
            ->where('menu_category_id', $item->menu_category_id)
            ->with('category')
            ->orderBy('name')
            ->take(4)
            ->get();

        return view('public.menu.show', [
            'item' => $item,
            'tables' => $tables,
            'related' => $related,
        ]);
    }

    public function availability(Request $request, MenuItem $item): JsonResponse
    {
        abort_unless($item->active, 404);

        $data = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
        ]);

        $startLondon = Carbon::parse($data['date'].' '.$data['time'], 'Europe/London');
        $endLondon = $startLondon->copy()->addHours(2);
        $start = $startLondon->copy()->utc();
        $end = $endLondon->copy()->utc();

        $withinHours = $this->availability->isWithinOpeningHours($startLondon, $endLondon);

        $tables = DiningTable::query()
            ->where('active', true)
            ->with(['category', 'hall'])
            ->orderBy('number')
            ->get();

        $results = $tables->map(function (DiningTable $table) use ($start, $end, $withinHours, $request): array {
            $reason = null;
            $available = $withinHours;

            if (! $available) {
                $reason = 'closed';
            } elseif ($this->availability->hasBookingClash($table, $start, $end)) {
                $available = false;
                $reason = 'booked';
            } elseif ($this->cartTableOverlap($request, $table, $start, $end)) {
                $available = false;
                $reason = 'in_cart';
            }

            return [
                'id' => $table->id,
                'slug' => $table->slug,
                'number' => $table->number,
                'capacity' => $table->capacity,
                'price' => (int) ($table->category?->standard_price ?? 0),
                'available' => $available,
                'reason' => $reason,
            ];
        });

        return response()->json([
            'date' => $data['date'],
            'time' => $data['time'],
            'start_time' => $start->toDateTimeString(),
            'end_time' => $end->toDateTimeString(),
            'within_opening_hours' => $withinHours,
            'message' => $withinHours
                ? 'Choose a table that is available at this time.'
                : $this->availability->openingHoursMessage($startLondon),
            'tables' => $results,
        ]);
    }

    private function cartTableOverlap(Request $request, DiningTable $table, Carbon $start, Carbon $end): bool
    {
        $overlapsCartWindow = function (array $meta) use ($table, $start, $end): bool {
            if (($meta['type'] ?? null) !== 'table' || (int) ($meta['table_id'] ?? 0) !== $table->id) {
                return false;
            }

            if (empty($meta['start_time']) || empty($meta['end_time'])) {
                return false;
            }

            $cartStart = Carbon::parse($meta['start_time']);
            $cartEnd = Carbon::parse($meta['end_time']);

            // An exact repeat of the same cart line can be merged, so it is
            // not reported as a clash here.
            if ($cartStart->equalTo($start)) {
                return false;
            }

            return $cartStart->lt($end) && $cartEnd->gt($start);
        };

        if ($request->user()) {
            return CartItem::query()
                ->where('user_id', $request->user()->id)
                ->get()
                ->contains(fn (CartItem $line): bool => $overlapsCartWindow($line->metadata ?? []));
        }

        return collect(session('cart_items', []))
            ->contains(fn (array $line): bool => $overlapsCartWindow($line['metadata'] ?? []));
    }
}
