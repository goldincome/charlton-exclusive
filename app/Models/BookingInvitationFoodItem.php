<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingInvitationFoodItem extends Model
{
    protected $fillable = [
        'booking_invitation_id',
        'menu_item_id',
        'quantity',
        'unit_price',
        'invoice_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'integer',
    ];

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(BookingInvitation::class, 'booking_invitation_id');
    }

    public function menuItem(): BelongsTo
    {
        // withTrashed keeps deleted items resolvable on historical invitations.
        return $this->belongsTo(MenuItem::class)->withTrashed();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
