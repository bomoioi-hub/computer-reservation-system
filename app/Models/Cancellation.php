<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cancellation extends Model
{
    protected $fillable = ['booking_id', 'previous_status', 'reason', 'paid_amount', 'fee', 'refundable_amount', 'cancelled_by'];

    protected $casts = ['paid_amount' => 'decimal:2', 'fee' => 'decimal:2', 'refundable_amount' => 'decimal:2'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
