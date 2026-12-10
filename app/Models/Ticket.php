<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = [
        'number', 'booking_id', 'booking_item_id', 'sequence', 'generation', 'holder_name', 'qr_token', 'status',
        'reissued_from_id', 'issued_by', 'validated_by', 'issued_at', 'used_at', 'cancelled_at',
    ];

    protected $casts = ['issued_at' => 'datetime', 'used_at' => 'datetime', 'cancelled_at' => 'datetime'];

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(BookingItem::class, 'booking_item_id');
    }

    public function reissuedFrom(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'reissued_from_id');
    }
}
