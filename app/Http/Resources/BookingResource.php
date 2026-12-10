<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'customer' => $this->whenLoaded('customer', fn () => $this->customer->only(['code', 'name', 'email'])),
            'currency' => $this->currency,
            'totals' => [
                'subtotal' => $this->subtotal, 'discount' => $this->discount_total, 'fee' => $this->fee_total,
                'tax' => $this->tax_total, 'grand_total' => $this->grand_total, 'paid' => $this->paid_total,
                'refunded' => $this->refunded_total, 'outstanding' => $this->outstanding(),
            ],
            'expires_at' => $this->expires_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'id' => $i->id, 'service' => $i->service?->code, 'schedule_id' => $i->schedule_id,
                'starts_at' => $i->schedule?->starts_at?->toIso8601String(), 'quantity' => $i->quantity,
                'unit_price' => $i->unit_price, 'line_total' => $i->line_total, 'inventory_state' => $i->inventory_state,
            ])),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map->only(['reference', 'method', 'amount', 'status', 'paid_at'])),
            'tickets' => $this->whenLoaded('tickets', fn () => $this->tickets->map->only(['number', 'holder_name', 'status'])),
            'vouchers' => $this->whenLoaded('vouchers', fn () => $this->vouchers->map->only(['code', 'pax', 'status'])),
            'refunds' => $this->whenLoaded('refunds', fn () => $this->refunds->map->only(['reference', 'status', 'amount_requested', 'amount_approved'])),
            'history' => $this->whenLoaded('histories', fn () => $this->histories->map->only(['from_status', 'to_status', 'reason', 'created_at'])),
            'pricing_snapshot' => $this->pricing_snapshot,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
