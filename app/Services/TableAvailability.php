<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\DiningTable;
use App\Models\Hall;
use App\Models\SiteHour;
use Illuminate\Support\Carbon;

class TableAvailability
{
    public function __construct(private SlotManager $slots) {}

    /**
     * Whether the club is open for the whole [start, end] window (London time).
     * When no opening hours are configured for that weekday, we do not block.
     */
    public function isWithinOpeningHours(Carbon $startLondon, Carbon $endLondon): bool
    {
        $siteHour = SiteHour::openingHoursFor($startLondon);

        if (! $siteHour) {
            return true;
        }

        if (! $siteHour->is_open) {
            return false;
        }

        $opens = Carbon::parse($startLondon->toDateString().' '.$siteHour->opens_at);
        $closes = Carbon::parse($endLondon->toDateString().' '.$siteHour->closes_at);

        return $startLondon->gte($opens) && $endLondon->lte($closes);
    }

    public function openingHoursMessage(Carbon $startLondon): string
    {
        $siteHour = SiteHour::openingHoursFor($startLondon);

        if ($siteHour && ! $siteHour->is_open) {
            return 'The club is closed on this day. Please choose another date.';
        }

        if ($siteHour) {
            return 'Bookings must fit within opening hours ('.$siteHour->opens_at.'–'.$siteHour->closes_at.').';
        }

        return 'Bookings must be made during opening hours.';
    }

    /**
     * True when an existing booking (or its reserved slots) overlaps the
     * requested window for this table — including a booking of its hall.
     */
    public function hasBookingClash(DiningTable $table, Carbon $startUtc, Carbon $endUtc): bool
    {
        $startUtc = Carbon::parse($startUtc)->utc();
        $endUtc = Carbon::parse($endUtc)->utc();

        $overlaps = function ($query) use ($startUtc, $endUtc) {
            return $query->whereIn('status', [
                Booking::REQUESTED,
                Booking::APPROVED,
                Booking::CONFIRMED,
                Booking::CHECKED_IN,
            ])
                ->where('start_time', '<', $endUtc)
                ->where('end_time', '>', $startUtc)
                ->exists();
        };

        $tableClash = Booking::query()
            ->where('bookingable_type', DiningTable::class)
            ->where('bookingable_id', $table->id)
            ->tap($overlaps)
            ->exists();

        if ($tableClash) {
            return true;
        }

        if ($table->hall_id) {
            $hallClash = Booking::query()
                ->where('bookingable_type', Hall::class)
                ->where('bookingable_id', $table->hall_id)
                ->tap($overlaps)
                ->exists();

            if ($hallClash) {
                return true;
            }
        }

        // Reserved 30-minute slots (guards bookings made on slot boundaries).
        return $this->slots->conflicts('table', $table->id, $this->slots->slotsFor($startUtc, $endUtc))->isNotEmpty();
    }
}
