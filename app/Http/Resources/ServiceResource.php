<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'code' => $this->code, 'name' => $this->name, 'description' => $this->description,
            'category' => $this->category?->only(['code', 'name']), 'location' => $this->location?->only(['code', 'name', 'city']),
            'base_price' => $this->base_price, 'fulfillment_type' => $this->fulfillment_type, 'max_per_booking' => $this->max_per_booking,
            'rules' => $this->rules ?? [], 'status' => $this->status,
        ];
    }
}
