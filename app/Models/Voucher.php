<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    protected $fillable = ['code', 'booking_id', 'booking_item_id', 'generation', 'qr_token', 'pax', 'status', 'issued_by', 'issued_at', 'used_at', 'cancelled_at'];

    protected $casts = ['issued_at' => 'datetime', 'used_at' => 'datetime', 'cancelled_at' => 'datetime'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(BookingItem::class, 'booking_item_id');
    }
}
