<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\Hall;
use App\Models\TableCategory;
use App\Models\User;
use App\Services\BookingService;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HallTableAndInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_hall_and_table_mutual_exclusivity(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create([
            'name' => 'The Boardroom',
            'slug' => 'boardroom',
            'capacity' => 20,
            'capacity_seated' => 18,
            'min_hours' => 1,
            'active' => true,
        ]);
        $category = TableCategory::create([
            'name' => 'Standard Table',
            'standard_price' => 5000,
        ]);
        $table = DiningTable::create([
            'number' => 'T1',
            'hall_id' => $hall->id,
            'capacity' => 4,
            'table_category_id' => $category->id,
            'active' => true,
        ]);

        $start = now()->addDays(2)->setHour(10)->setMinute(0)->second(0);
        $end = $start->copy()->addHours(2);

        $bookingService = app(BookingService::class);

        // Book the hall
        $hallBooking = $bookingService->request($user, 'hall', $hall->id, [
            'start' => $start,
            'end' => $end,
        ]);

        $this->assertNotNull($hallBooking);

        // Attempting to book the table in the same hall during overlapping time should conflict
        $this->expectException(ValidationException::class);

        $bookingService->request($user, 'table', $table->id, [
            'start' => $start,
            'end' => $end,
        ]);
    }

    public function test_invitation_quota_and_deletion_release(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create([
            'name' => 'The Boardroom',
            'slug' => 'boardroom',
            'capacity' => 20,
            'capacity_seated' => 2,
            'min_hours' => 1,
            'active' => true,
        ]);
        $booking = Booking::create([
            'user_id' => $user->id,
            'bookingable_type' => Hall::class,
            'bookingable_id' => $hall->id,
            'status' => 'confirmed',
            'start_time' => now()->addDay(),
            'end_time' => now()->addDay()->addHours(3),
            'guests' => 2,
            'price_locked' => 1000,
            'original_amount' => 1000,
            'final_amount' => 1000,
        ]);

        $invitationService = app(InvitationService::class);

        $this->assertEquals(2, $invitationService->maxCapacity($booking));
        $this->assertTrue($invitationService->canSendInvitation($booking));

        $inv1 = $invitationService->createInvitation($booking, [
            'invitee_name' => 'Alice',
            'invitee_email' => 'alice@example.com',
            'channel' => 'email',
        ]);

        $inv2 = $invitationService->createInvitation($booking, [
            'invitee_name' => 'Bob',
            'invitee_email' => 'bob@example.com',
            'channel' => 'email',
        ]);

        // Quota is now full (2/2)
        $this->assertFalse($invitationService->canSendInvitation($booking));

        // Delete Bob's invitation -> should release quota
        $invitationService->deleteInvitation($inv2);

        $this->assertTrue($invitationService->canSendInvitation($booking));
    }
}
