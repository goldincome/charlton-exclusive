<?php

namespace App\Services;

use App\Models\AppConfig;
use App\Models\Booking;
use App\Models\BookingInvitation;
use App\Models\BookingInvitationFoodItem;
use App\Models\DiningTable;
use App\Models\Hall;
use App\Models\Invoice;
use App\Models\InvoiceLineItem;
use App\Models\MenuItem;
use App\Models\Payment;
use App\Models\VatRate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    /**
     * Get capacity limit for a booking (hall capacity_seated / capacity or table capacity).
     */
    public function maxCapacity(Booking $booking): int
    {
        $resource = $booking->bookingable;
        if (! $resource) {
            return $booking->guests;
        }

        if ($booking->bookingable_type === Hall::class) {
            return (int) ($resource->capacity_seated ?: $resource->capacity ?: $booking->guests);
        }

        if ($booking->bookingable_type === DiningTable::class) {
            return (int) ($resource->capacity ?: $booking->guests);
        }

        return $booking->guests;
    }

    public function canSendInvitation(Booking $booking): bool
    {
        // Expiry check: if booked end time has elapsed, cannot send invitations
        if ($booking->end_time && now()->gt($booking->end_time)) {
            return false;
        }

        // Active invitations count (pending or accepted)
        $activeCount = $booking->invitations()->whereIn('status', ['pending', 'accepted'])->count();
        $max = $this->maxCapacity($booking);

        return $activeCount < $max;
    }

    public function createInvitation(Booking $booking, array $data): BookingInvitation
    {
        if (! $this->canSendInvitation($booking)) {
            throw ValidationException::withMessages([
                'invitation' => $booking->end_time && now()->gt($booking->end_time)
                    ? 'The booking time has elapsed. You cannot send more invitations.'
                    : 'Maximum capacity limit reached for this booking.',
            ]);
        }

        // Check channel enabled & calculate charge
        $channel = $data['channel'] ?? 'email';
        $enabledConfig = AppConfig::where('key', 'channel_'.$channel.'_enabled')->value('value');
        if ($enabledConfig !== null && $enabledConfig === 'false') {
            throw ValidationException::withMessages(['channel' => 'Selected messaging channel is disabled by admin.']);
        }

        $token = Str::random(32);
        $code = strtoupper(Str::random(6));

        $invitation = BookingInvitation::create([
            'booking_id' => $booking->id,
            'invitee_name' => $data['invitee_name'],
            'invitee_email' => $data['invitee_email'] ?? null,
            'invitee_phone' => $data['invitee_phone'] ?? null,
            'channel' => $channel,
            'token' => $token,
            'code' => $code,
            'status' => 'pending',
        ]);

        return $invitation;
    }

    public function deleteInvitation(BookingInvitation $invitation): void
    {
        // Deleting unaccepted or cancelled/suspended invitation frees up quota
        $invitation->delete();
    }

    public function acceptInvitation(BookingInvitation $invitation, array $foodSelections = []): void
    {
        $booking = $invitation->booking;
        if ($booking->end_time && now()->gt($booking->end_time)) {
            throw ValidationException::withMessages(['time' => 'The time for this booking has elapsed. This invitation can no longer be accepted.']);
        }

        if ($invitation->status === 'suspended') {
            throw ValidationException::withMessages(['status' => 'This invitation has been suspended by the booker.']);
        }

        $invitation->update([
            'status' => 'accepted',
            'attendance_confirmed_at' => now(),
        ]);

        if (! empty($foodSelections)) {
            foreach ($foodSelections as $itemData) {
                $menuItem = MenuItem::findOrFail($itemData['menu_item_id']);
                $qty = (int) ($itemData['quantity'] ?? 1);
                BookingInvitationFoodItem::create([
                    'booking_invitation_id' => $invitation->id,
                    'menu_item_id' => $menuItem->id,
                    'quantity' => $qty,
                    'unit_price' => $menuItem->price,
                    // invoice_id will be assigned when the owner generates an invoice
                ]);
            }
        }
    }

    public function generateFoodInvoice(Booking $booking): ?Invoice
    {
        // Gather all food items across accepted invitations that do NOT have an invoice_id yet
        $unbilledItems = BookingInvitationFoodItem::query()
            ->whereHas('invitation', fn ($q) => $q->where('booking_id', $booking->id)->where('status', 'accepted'))
            ->whereNull('invoice_id')
            ->get();

        if ($unbilledItems->isEmpty()) {
            return null;
        }

        $subtotal = $unbilledItems->sum(fn ($item) => $item->quantity * $item->unit_price);
        $vatRate = VatRate::where('product_type', 'food')->value('rate') ?? 20.00;
        $vatAmount = (int) round($subtotal * ($vatRate / 100));
        $totalAmount = $subtotal + $vatAmount;

        $invoice = Invoice::create([
            'user_id' => $booking->user_id,
            'invoiceable_type' => Booking::class,
            'invoiceable_id' => $booking->id,
            'status' => 'unpaid',
            'subtotal' => $subtotal,
            'vat_amount' => $vatAmount,
            'total_amount' => $totalAmount,
            'due_at' => now()->addDays(7),
        ]);

        foreach ($unbilledItems as $item) {
            $item->update(['invoice_id' => $invoice->id]);
            InvoiceLineItem::create([
                'invoice_id' => $invoice->id,
                'description' => 'Invitee Food: '.($item->menuItem?->name ?? 'Menu Item').' (Qty: '.$item->quantity.')',
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'total_price' => $item->quantity * $item->unit_price,
            ]);
        }

        return $invoice;
    }

    public function markInvoicePaid(Invoice $invoice, User $admin): void
    {
        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // Record payment
        Payment::create([
            'user_id' => $invoice->user_id,
            'invoice_id' => $invoice->id,
            'amount' => $invoice->total_amount,
            'currency' => 'GBP',
            'gateway' => 'manual_venue',
            'status' => 'completed',
            'transaction_id' => 'MANUAL-'.strtoupper(Str::random(10)),
        ]);
    }
}
