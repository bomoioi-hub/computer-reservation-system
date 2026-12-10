<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reschedule extends Model
{
    protected $fillable = ['booking_id', 'booking_item_id', 'from_schedule_id', 'to_schedule_id', 'fee', 'reason', 'status', 'processed_by'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function fromSchedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'from_schedule_id');
    }

    public function toSchedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'to_schedule_id');
    }
}
