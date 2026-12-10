<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventory extends Model
{
    protected $fillable = [
        'schedule_id', 'total_capacity', 'held_capacity', 'reserved_capacity', 'used_capacity', 'blocked_capacity', 'version',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    /** Kapasitas tersedia = total - (temporarily held + reserved + used + blocked). */
    public function available(): int
    {
        return max(0, $this->total_capacity - $this->held_capacity - $this->reserved_capacity
            - $this->used_capacity - $this->blocked_capacity);
    }

    public function occupancyPercent(): float
    {
        if ($this->total_capacity === 0) {
            return 0.0;
        }

        return round(($this->reserved_capacity + $this->used_capacity + $this->held_capacity) / $this->total_capacity * 100, 1);
    }

    public function snapshot(): array
    {
        return $this->only(['total_capacity', 'held_capacity', 'reserved_capacity', 'used_capacity', 'blocked_capacity']);
    }
}
