<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PricingRule extends Model
{
    public const TYPES = ['category', 'date_range', 'seasonal', 'day_of_week', 'dynamic', 'discount', 'promotion', 'tax', 'service_fee'];

    protected $fillable = ['name', 'service_id', 'service_category_id', 'type', 'adjustment', 'value', 'starts_on', 'ends_on', 'days_of_week', 'min_occupancy_percent', 'promo_code', 'priority', 'is_active'];

    protected $casts = ['days_of_week' => 'array', 'starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean', 'value' => 'decimal:4'];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }
}
