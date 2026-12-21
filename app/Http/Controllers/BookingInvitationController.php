<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingInvitation;
use App\Models\BookingInvitationFoodItem;
use App\Models\MenuItem;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingInvitationController extends Controller
{
    public function __construct(
        private InvitationService $invitationService,
    ) {}

    public function index(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load(['invitations.foodItems.menuItem', 'invitations.foodItems.invoice', 'invoices']);

        $maxCapacity = $this->invitationService->maxCapacity($booking);
        $activeCount = $booking->invitations()->whereIn('status', ['pending', 'accepted'])->count();

        // Unbilled food items total
        $unbilledFoodTotal = BookingInvitationFoodItem::query()
            ->whereHas('invitation', fn ($q) => $q->where('booking_id', $booking->id)->where('status', 'accepted'))
            ->whereNull('invoice_id')
            ->get()
            ->sum(fn ($item) => $item->quantity * $item->unit_price);

        $menuItems = MenuItem::where('active', true)->get();

        return view('account.bookings.invitations', [
            'booking' => $booking,
            'maxCapacity' => $maxCapacity,
            'activeCount' => $activeCount,
            'canSend' => $this->invitationService->canSendInvitation($booking),
            'unbilledFoodTotal' => $unbilledFoodTotal,
            'menuItems' => $menuItems,
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);

        $data = $request->validate([
            'invitee_name' => ['required', 'string', 'max:255'],
            'invitee_email' => ['nullable', 'email', 'max:255'],
            'invitee_phone' => ['nullable', 'string', 'max:50'],
            'channel' => ['required', 'string', 'in:email,whatsapp,sms'],
        ]);

        $this->invitationService->createInvitation($booking, $data);

        return back()->with('status', 'Invitation sent successfully!');
    }

    public function destroy(Booking $booking, BookingInvitation $invitation): RedirectResponse
    {
        $this->authorize('update', $booking);

        if ($invitation->booking_id !== $booking->id) {
            abort(404);
        }

        $this->invitationService->deleteInvitation($invitation);

        return back()->with('status', 'Invitation removed and quota freed up.');
    }

    public function suspend(Booking $booking, BookingInvitation $invitation): RedirectResponse
    {
        $this->authorize('update', $booking);
        if ($invitation->booking_id !== $booking->id) {
            abort(404);
        }

        $invitation->update([
            'status' => 'suspended',
            'suspended_at' => now(),
        ]);

        return back()->with('status', 'Invitation suspended.');
    }

    public function generateInvoice(Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);

        $invoice = $this->invitationService->generateFoodInvoice($booking);

        if (! $invoice) {
            return back()->with('error', 'No unbilled invitee food items found.');
        }

        return redirect()->route('account.invoices.show', $invoice)
            ->with('status', 'Invitee food invoice generated successfully.');
    }
}
