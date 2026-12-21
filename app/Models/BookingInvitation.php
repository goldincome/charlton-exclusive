<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingInvitation extends Model
{
    protected $fillable = [
        'booking_id',
        'invitee_name',
        'invitee_email',
        'invitee_phone',
        'channel',
        'token',
        'code',
        'qr_code_path',
        'status',
        'attendance_confirmed_at',
        'suspended_at',
    ];

    protected $casts = [
        'attendance_confirmed_at' => 'datetime',
        'suspended_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function foodItems(): HasMany
    {
        return $this->hasMany(BookingInvitationFoodItem::class);
    }
}
