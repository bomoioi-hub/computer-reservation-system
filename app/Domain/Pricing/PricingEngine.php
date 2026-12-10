<?php

namespace App\Domain\Pricing;

use App\Domain\Support\Money;
use App\Domain\Support\SettingsService;
use App\Models\Inventory;
use App\Models\PricingRule;
use App\Models\Schedule;
use Illuminate\Support\Collection;

/**
 * Mesin harga berlapis (urutan deterministik):
 *  1. Base price layanan.
 *  2. Penyesuaian harga satuan: category -> date_range -> seasonal -> day_of_week -> dynamic (okupansi),
 *     diurutkan berdasarkan priority (kecil lebih dulu). adjustment: percent | fixed | set.
 *  3. Diskon & promosi (promosi butuh kode promo) atas subtotal.
 *  4. Service fee atas (subtotal - diskon).
 *  5. Pajak atas (subtotal - diskon + fee); ditambah pajak global dari pengaturan bila tidak ada aturan tax.
 */
class PricingEngine
{
    private const UNIT_TYPES = ['category', 'date_range', 'seasonal', 'day_of_week', 'dynamic'];

    public function __construct(private SettingsService $settings) {}

    public function quote(Schedule $schedule, int $quantity, ?string $promoCode = null, ?Inventory $inventory = null): PriceQuote
    {
        $service = $schedule->service;
        $date = $schedule->starts_at;
        $inventory ??= $schedule->inventory;
        $promoCode = $promoCode ? strtoupper(trim($promoCode)) : null;

        $rules = $this->applicableRules($service->id, $service->service_category_id, $date->toDateString(), (int) $date->dayOfWeekIso);
        $lines = [];

        // Lapisan 2: harga satuan
        $unit = (string) $service->base_price;
        foreach ($rules->whereIn('type', self::UNIT_TYPES) as $rule) {
            if ($rule->type === 'dynamic' && ! $this->occupancyMatches($rule, $inventory)) {
                continue;
            }
            $before = $unit;
            $unit = Money::max0($this->apply($unit, $rule));
            $lines[] = $this->line($rule, Money::sub($unit, $before), 'unit');
        }

        $subtotal = Money::mul($unit, $quantity);

        // Lapisan 3: diskon & promosi
        $discount = '0.00';
        foreach ($rules->whereIn('type', ['discount', 'promotion']) as $rule) {
            if ($rule->type === 'promotion' && (! $promoCode || strtoupper((string) $rule->promo_code) !== $promoCode)) {
                continue;
            }
            $amount = $this->deduction(Money::sub($subtotal, $discount), $rule, $quantity);
            $discount = Money::add($discount, $amount);
            $lines[] = $this->line($rule, '-'.$amount, 'discount');
        }
        $discount = Money::cmp($discount, $subtotal) > 0 ? $subtotal : $discount;
        $afterDiscount = Money::sub($subtotal, $discount);

        // Lapisan 4: service fee
        $fee = '0.00';
        foreach ($rules->where('type', 'service_fee') as $rule) {
            $amount = $rule->adjustment === 'percent' ? Money::percent($afterDiscount, $rule->value) : Money::mul($rule->value, $quantity);
            $fee = Money::add($fee, $amount);
            $lines[] = $this->line($rule, $amount, 'fee');
        }

        // Lapisan 5: pajak
        $taxBase = Money::add($afterDiscount, $fee);
        $tax = '0.00';
        $taxRules = $rules->where('type', 'tax');
        if ($taxRules->isEmpty() && (float) $this->settings->get('tax_percent', 0) > 0) {
            $tax = Money::percent($taxBase, $this->settings->get('tax_percent'));
            $lines[] = ['type' => 'tax', 'name' => 'Pajak ('.$this->settings->get('tax_percent').'%)', 'amount' => $tax, 'rule_id' => null, 'layer' => 'tax'];
        }
        foreach ($taxRules as $rule) {
            $amount = $rule->adjustment === 'percent' ? Money::percent($taxBase, $rule->value) : Money::mul($rule->value, $quantity);
            $tax = Money::add($tax, $amount);
            $lines[] = $this->line($rule, $amount, 'tax');
        }

        return new PriceQuote(
            quantity: $quantity,
            basePrice: Money::add($service->base_price),
            unitPrice: $unit,
            subtotal: $subtotal,
            discount: $discount,
            fee: $fee,
            tax: $tax,
            total: Money::add($afterDiscount, $fee, $tax),
            lines: $lines,
            promoCode: $promoCode,
        );
    }

    /** @return Collection<int, PricingRule> */
    private function applicableRules(int $serviceId, int $categoryId, string $date, int $isoDay): Collection
    {
        return PricingRule::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('service_id', $serviceId)
                ->orWhere('service_category_id', $categoryId)
                ->orWhere(fn ($q) => $q->whereNull('service_id')->whereNull('service_category_id')))
            ->where(fn ($q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $date))
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date))
            ->orderBy('priority')->orderBy('id')
            ->get()
            ->filter(fn (PricingRule $r) => empty($r->days_of_week) || in_array($isoDay, array_map('intval', $r->days_of_week), true))
            ->values();
    }

    private function apply(string $unit, PricingRule $rule): string
    {
        return match ($rule->adjustment) {
            'set' => Money::add($rule->value),
            'fixed' => Money::add($unit, $rule->value),
            default => Money::add($unit, Money::percent($unit, $rule->value)),
        };
    }

    private function deduction(string $base, PricingRule $rule, int $qty): string
    {
        $amount = $rule->adjustment === 'percent' ? Money::percent($base, abs((float) $rule->value)) : Money::mul(abs((float) $rule->value), $qty);

        return Money::cmp($amount, $base) > 0 ? $base : $amount;
    }

    private function occupancyMatches(PricingRule $rule, ?Inventory $inventory): bool
    {
        return $inventory && $rule->min_occupancy_percent !== null && $inventory->occupancyPercent() >= $rule->min_occupancy_percent;
    }

    private function line(PricingRule $rule, string $amount, string $layer): array
    {
        return ['type' => $rule->type, 'name' => $rule->name, 'amount' => $amount, 'rule_id' => $rule->id, 'layer' => $layer];
    }
}
