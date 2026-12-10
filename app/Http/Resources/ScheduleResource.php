<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'code' => $this->code, 'service' => $this->service?->code,
            'starts_at' => $this->starts_at?->toIso8601String(), 'ends_at' => $this->ends_at?->toIso8601String(),
            'capacity' => $this->capacity, 'available' => $this->inventory?->available() ?? 0,
            'base_price' => $this->service?->base_price, 'status' => $this->status,
        ];
    }
}
