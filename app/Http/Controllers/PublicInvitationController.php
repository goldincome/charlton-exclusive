<?php

namespace App\Http\Controllers;

use App\Models\BookingInvitation;
use App\Models\MenuItem;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicInvitationController extends Controller
{
    public function __construct(
        private InvitationService $invitationService,
    ) {}

    public function show(string $token): View
    {
        $invitation = BookingInvitation::with(['booking.bookingable', 'booking.user', 'foodItems.menuItem'])->where('token', $token)->firstOrFail();

        $booking = $invitation->booking;
        $timeExpired = $booking->end_time && now()->gt($booking->end_time);

        $menuItems = MenuItem::where('active', true)->get();

        return view('public.invitation.show', [
            'invitation' => $invitation,
            'booking' => $booking,
            'timeExpired' => $timeExpired,
            'menuItems' => $menuItems,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = BookingInvitation::where('token', $token)->firstOrFail();

        $data = $request->validate([
            'food_items' => ['nullable', 'array'],
            'food_items.*.menu_item_id' => ['required_with:food_items', 'exists:menu_items,id'],
            'food_items.*.quantity' => ['required_with:food_items', 'integer', 'min:1'],
        ]);

        try {
            $this->invitationService->acceptInvitation($invitation, $data['food_items'] ?? []);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('public.invitations.show', $token)
            ->with('status', 'Attendance confirmed successfully! Access code: '.$invitation->code);
    }
}
