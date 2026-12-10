<?php

namespace App\Domain\Pricing;

/**
 * Hasil perhitungan harga satu baris booking. Seluruh nilai string desimal 2 digit.
 * Disimpan sebagai snapshot di booking agar perubahan harga kemudian tidak memengaruhi transaksi lama.
 */
final class PriceQuote
{
    /** @param list<array{type:string,name:string,amount:string,rule_id:?int}> $lines */
    public function __construct(
        public readonly int $quantity,
        public readonly string $basePrice,
        public readonly string $unitPrice,
        public readonly string $subtotal,
        public readonly string $discount,
        public readonly string $fee,
        public readonly string $tax,
        public readonly string $total,
        public readonly array $lines,
        public readonly ?string $promoCode = null,
    ) {}

    public function toArray(): array
    {
        return [
            'quantity' => $this->quantity,
            'base_price' => $this->basePrice,
            'unit_price' => $this->unitPrice,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'fee' => $this->fee,
            'tax' => $this->tax,
            'total' => $this->total,
            'lines' => $this->lines,
            'promo_code' => $this->promoCode,
            'calculated_at' => now()->toIso8601String(),
        ];
    }
}
