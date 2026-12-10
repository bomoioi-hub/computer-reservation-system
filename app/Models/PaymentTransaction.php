<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['payment_id', 'type', 'amount', 'status', 'external_reference', 'payload'];

    protected $casts = ['payload' => 'array'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
