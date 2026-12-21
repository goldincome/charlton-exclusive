<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FoodOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FoodOrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $bookingId = $request->integer('booking_id') ?: null;

        $orders = FoodOrder::query()
            ->with(['user', 'booking.bookingable', 'items.menuItem'])
            ->when($bookingId, fn ($query) => $query->where('booking_id', $bookingId))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('requested_for')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $linkedBooking = $bookingId
            ? $orders->getCollection()->first()?->booking
            : null;

        return view('admin.food-orders.index', [
            'orders' => $orders,
            'status' => $status,
            'statuses' => $this->statuses(),
            'counts' => FoodOrder::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'linkedBooking' => $linkedBooking,
        ]);
    }

    public function show(FoodOrder $foodOrder): View
    {
        return view('admin.food-orders.show', [
            'order' => $foodOrder->load([
                'user',
                'booking.bookingable',
                'booking.user',
                'items.menuItem.category',
            ]),
            'statuses' => $this->statuses(),
        ]);
    }

    public function updateStatus(Request $request, FoodOrder $foodOrder): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in($this->statuses())],
        ]);

        $attributes = ['status' => $data['status']];

        if (in_array($data['status'], [FoodOrder::APPROVED, FoodOrder::CONFIRMED, FoodOrder::FULFILLED], true) && ! $foodOrder->approved_at) {
            $attributes['approved_at'] = now();
        }

        $foodOrder->update($attributes);

        return back()->with('status', 'Food order '.$foodOrder->reference.' marked as '.$data['status'].'.');
    }

    /**
     * @return array<int, string>
     */
    private function statuses(): array
    {
        return [
            FoodOrder::REQUESTED,
            FoodOrder::APPROVED,
            FoodOrder::CONFIRMED,
            FoodOrder::FULFILLED,
            FoodOrder::REJECTED,
            FoodOrder::CANCELLED,
            FoodOrder::EXPIRED,
        ];
    }
}
