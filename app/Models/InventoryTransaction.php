<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['inventory_id', 'booking_id', 'type', 'quantity', 'snapshot', 'user_id', 'notes'];

    protected $casts = ['snapshot' => 'array'];

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }
}
