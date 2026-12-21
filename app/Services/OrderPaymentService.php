<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\CartItem;
use App\Models\DiningTable;
use App\Models\FoodOrder;
use App\Models\Hall;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SectionUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderPaymentService
{
    public function __construct(
        private BookingService $bookings,
        private SlotManager $slots,
    ) {}

    /**
     * Mark a cart order paid, record its section usage and automatically
     * confirm any linked table booking (and its food orders) unless another
     * confirmed booking clashes with its date/time. Idempotent: safe to call
     * from both the Stripe webhook and the browser return from Stripe.
     *
     * @return bool True when this call transitioned the order to paid.
     */
    public function fulfillPaidOrder(Order $order, ?string $stripeSessionId = null): bool
    {
        $transitioned = DB::transaction(function () use ($order, $stripeSessionId): bool {
            $lockedOrder = Order::query()
                ->with('items.item')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $wasPaid = $lockedOrder->status === 'paid';

            if (! $wasPaid) {
                $lockedOrder->update([
                    'status' => 'paid',
                    'stripe_session_id' => $stripeSessionId ?? $lockedOrder->stripe_session_id,
                ]);

                CartItem::query()->where('user_id', $lockedOrder->user_id)->delete();

                try {
                    foreach ($lockedOrder->items->groupBy('section_id') as $sectionId => $items) {
                        if (! $sectionId) {
                            continue;
                        }

                        SectionUsage::query()->updateOrCreate(
                            ['usable_type' => Order::class, 'usable_id' => $lockedOrder->id, 'section_id' => (int) $sectionId],
                            [
                                'user_id' => $lockedOrder->user_id,
                                'plan_id' => $lockedOrder->plan_id,
                                'original_amount' => (int) $items->sum('original_amount'),
                                'discount_amount' => (int) $items->sum('discount_amount'),
                                'final_amount' => (int) $items->sum('final_amount'),
                                'discount_type' => $lockedOrder->discount_type,
                                'discount_value' => (int) $lockedOrder->discount_value,
                                'used_at' => now(),
                                'metadata' => ['reference' => $lockedOrder->reference],
                            ]
                        );
                    }
                } catch (\Throwable $e) {
                    Log::warning('Order section usage recording failed', ['order_id' => $lockedOrder->id, 'error' => $e->getMessage()]);
                }
            }

            $claimedBookingIds = [];

            foreach ($lockedOrder->items as $item) {
                $booking = $this->resolveBooking($item, $lockedOrder, $claimedBookingIds);

                if (! $booking) {
                    continue;
                }

                $claimedBookingIds[] = $booking->id;

                if ($booking->bookingable_type !== DiningTable::class) {
                    continue;
                }

                $this->confirmTableBookingIfNoClash($booking, $lockedOrder);
            }

            return ! $wasPaid;
        });

        $order->refresh();

        return $transitioned;
    }

    /**
     * Resolve the booking created for an order item. New order items carry
     * booking_id directly; older rows are matched to the buyer's requested
     * booking for the same bookable source created around the order.
     *
     * @param  array<int, int>  $claimedBookingIds
     */
    private function resolveBooking(OrderItem $item, Order $order, array $claimedBookingIds): ?Booking
    {
        if ($item->booking_id) {
            $booking = Booking::query()->find($item->booking_id);

            if ($booking) {
                return $booking;
            }
        }

        $bookable = $item->item;

        if (! $bookable?->source_type || ! $bookable->source_id) {
            return null;
        }

        return Booking::query()
            ->where('user_id', $order->user_id)
            ->where('bookingable_type', $bookable->source_type)
            ->where('bookingable_id', $bookable->source_id)
            ->whereIn('status', [Booking::REQUESTED, Booking::APPROVED])
            ->whereNotIn('id', $claimedBookingIds)
            ->when($order->created_at, fn ($query) => $query
                ->where('created_at', '>=', $order->created_at->copy()->subMinutes(10))
                ->where('created_at', '<=', $order->created_at->copy()->addDay()))
            ->orderBy('created_at')
            ->orderBy('id')
            ->first();
    }

    private function confirmTableBookingIfNoClash(Booking $booking, Order $order): bool
    {
        $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->first();

        if (! $lockedBooking || ! in_array($lockedBooking->status, [Booking::REQUESTED, Booking::APPROVED], true)) {
            return false;
        }

        $table = DiningTable::query()->find($lockedBooking->bookingable_id);

        if (! $table) {
            return false;
        }

        if ($this->hasConfirmedClash($lockedBooking, $table)) {
            Log::warning('Paid table booking left for admin review due to a date/time clash.', [
                'booking_id' => $lockedBooking->id,
                'table_id' => $table->id,
                'order_id' => $order->id,
                'order_reference' => $order->reference,
            ]);

            return false;
        }

        $this->bookings->confirm($lockedBooking);

        $lockedBooking->foodOrders()
            ->where('status', FoodOrder::REQUESTED)
            ->update([
                'status' => FoodOrder::CONFIRMED,
                'approved_at' => now(),
            ]);

        AuditLog::query()->create([
            'user_id' => null,
            'action' => 'booking.auto_confirmed',
            'auditable_type' => Booking::class,
            'auditable_id' => $lockedBooking->id,
            'old_values' => ['status' => Booking::REQUESTED],
            'new_values' => [
                'status' => Booking::CONFIRMED,
                'order_id' => $order->id,
                'order_reference' => $order->reference,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return true;
    }

    /**
     * Whether another firm booking (confirmed/checked-in, or holding the
     * same reserved slots) overlaps this booking's window for the table or
     * its hall. The booking itself is excluded.
     */
    private function hasConfirmedClash(Booking $booking, DiningTable $table): bool
    {
        $bookingClash = Booking::query()
            ->whereKeyNot($booking->id)
            ->whereIn('status', [Booking::CONFIRMED, Booking::CHECKED_IN])
            ->where('start_time', '<', $booking->end_time)
            ->where('end_time', '>', $booking->start_time)
            ->where(function ($query) use ($table): void {
                $query->where(function ($query) use ($table): void {
                    $query->where('bookingable_type', DiningTable::class)
                        ->where('bookingable_id', $table->id);
                });

                if ($table->hall_id) {
                    $query->orWhere(function ($query) use ($table): void {
                        $query->where('bookingable_type', Hall::class)
                            ->where('bookingable_id', $table->hall_id);
                    });
                }
            })
            ->exists();

        if ($bookingClash) {
            return true;
        }

        return BookingSlot::query()
            ->where('booking_id', '!=', $booking->id)
            ->whereIn('slot_start', $this->slots->slotsFor($booking->start_time, $booking->end_time))
            ->exists();
    }
}
