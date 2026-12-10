<?php

namespace Tests\Feature;

use App\Domain\Pricing\PricingEngine;
use App\Domain\Support\SettingsService;
use App\Models\PricingRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_layered_pricing_order(): void
    {
        // Sabtu, agar aturan hari berlaku
        $schedule = $this->schedule(10, ['base_price' => 100000], now()->next('Saturday')->setTime(9, 0)->toDateTimeString());
        PricingRule::query()->create(['name' => 'Weekend +20%', 'service_id' => $schedule->service_id, 'type' => 'day_of_week', 'adjustment' => 'percent', 'value' => 20, 'days_of_week' => [6, 7], 'priority' => 10, 'is_active' => true]);
        PricingRule::query()->create(['name' => 'Promo', 'type' => 'promotion', 'adjustment' => 'percent', 'value' => 10, 'promo_code' => 'HEMAT', 'priority' => 10, 'is_active' => true]);
        PricingRule::query()->create(['name' => 'Fee', 'type' => 'service_fee', 'adjustment' => 'fixed', 'value' => 2500, 'priority' => 10, 'is_active' => true]);
        PricingRule::query()->create(['name' => 'PPN', 'type' => 'tax', 'adjustment' => 'percent', 'value' => 11, 'priority' => 10, 'is_active' => true]);
        PricingRule::query()->create(['name' => 'Nonaktif', 'type' => 'discount', 'adjustment' => 'percent', 'value' => 50, 'priority' => 1, 'is_active' => false]);

        $q = app(PricingEngine::class)->quote($schedule->load('service'), 2, 'hemat');
        $this->assertSame('120000.00', $q->unitPrice);
        $this->assertSame('240000.00', $q->subtotal);
        $this->assertSame('24000.00', $q->discount);
        $this->assertSame('5000.00', $q->fee);
        $this->assertSame('24310.00', $q->tax);      // 11% × (216000 + 5000)
        $this->assertSame('245310.00', $q->total);

        $noPromo = app(PricingEngine::class)->quote($schedule, 2, 'SALAH');
        $this->assertSame('0.00', $noPromo->discount);
    }

    public function test_dynamic_pricing_by_occupancy(): void
    {
        $schedule = $this->schedule(10, ['base_price' => 50000]);
        PricingRule::query()->create(['name' => 'Ramai', 'service_id' => $schedule->service_id, 'type' => 'dynamic', 'adjustment' => 'percent', 'value' => 10, 'min_occupancy_percent' => 50, 'priority' => 10, 'is_active' => true]);
        $engine = app(PricingEngine::class);
        $this->assertSame('50000.00', $engine->quote($schedule->fresh(['service', 'inventory']), 1)->unitPrice);
        $this->book($schedule, 5);
        $this->assertSame('55000.00', $engine->quote($schedule->fresh(['service', 'inventory']), 1)->unitPrice);
    }

    public function test_global_tax_setting_applies_when_no_tax_rule(): void
    {
        app(SettingsService::class)->set(['tax_percent' => '10']);
        $schedule = $this->schedule(10, ['base_price' => 100000]);
        $this->assertSame('110000.00', app(PricingEngine::class)->quote($schedule->load('service'), 1)->total);
    }

    public function test_booking_keeps_price_snapshot_after_price_change(): void
    {
        $schedule = $this->schedule(10, ['base_price' => 100000]);
        $booking = $this->book($schedule, 2);
        $schedule->service->update(['base_price' => 999999]);
        PricingRule::query()->create(['name' => 'Naik', 'type' => 'category', 'adjustment' => 'percent', 'value' => 50, 'priority' => 1, 'is_active' => true]);

        $booking->refresh();
        $this->assertSame('200000.00', (string) $booking->grand_total);
        $this->assertSame('100000.00', (string) $booking->items->first()->unit_price);
        $this->assertSame('100000.00', $booking->pricing_snapshot['items'][0]['unit_price']);
    }
}
