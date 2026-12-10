<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $fillable = ['reference', 'booking_id', 'cancellation_id', 'amount_requested', 'amount_approved', 'status', 'reason', 'decision_notes', 'execution_reference', 'requested_by', 'approved_by', 'executed_by', 'approved_at', 'executed_at'];

    protected $casts = ['amount_requested' => 'decimal:2', 'amount_approved' => 'decimal:2', 'approved_at' => 'datetime', 'executed_at' => 'datetime'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function cancellation(): BelongsTo
    {
        return $this->belongsTo(Cancellation::class);
    }
}
