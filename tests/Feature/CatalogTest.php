<?php

namespace Tests\Feature;

use App\Domain\Inventory\ScheduleService;
use App\Domain\Support\DomainException;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Service Test & Schedule Test. */
class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_crud_with_validation(): void
    {
        $admin = $this->user();
        $cat = ServiceCategory::query()->create(['code' => 'TOUR', 'name' => 'Tur']);
        $payload = ['code' => 'tur-01', 'name' => 'Tur Kota', 'service_category_id' => $cat->id, 'base_price' => 150000, 'default_capacity' => 20,
            'default_duration_minutes' => 120, 'fulfillment_type' => 'ticket', 'max_per_booking' => 5, 'status' => 'active', 'rules_text' => "Aturan A\nAturan B"];
        $this->actingAs($admin)->post('/services', $payload)->assertRedirect('/services');
        $this->assertDatabaseHas('services', ['code' => 'TUR-01', 'name' => 'Tur Kota']);
        $this->actingAs($admin)->post('/services', $payload)->assertSessionHasErrors('code'); // kode unik
        $this->actingAs($admin)->post('/services', ['base_price' => -1] + $payload)->assertSessionHasErrors();
    }

    public function test_service_with_history_is_deactivated_not_deleted(): void
    {
        $admin = $this->user();
        $schedule = $this->schedule();
        $this->actingAs($admin)->delete('/services/'.$schedule->service_id)->assertSessionHas('success');
        $this->assertDatabaseHas('services', ['id' => $schedule->service_id, 'status' => 'inactive']);
    }

    public function test_single_schedule_creates_inventory(): void
    {
        $schedule = $this->schedule(25);
        $this->assertSame(25, $this->inventoryOf($schedule)->total_capacity);
        $this->assertSame(25, $this->inventoryOf($schedule)->available());
    }

    public function test_recurring_schedule_generation(): void
    {
        $service = $this->service();
        $from = now()->next('Monday')->toDateString();
        $to = now()->next('Monday')->addDays(13)->toDateString();
        $created = app(ScheduleService::class)->createRecurring($service, $from, $to, [1, 3, 5], ['08:00', '14:00']);
        $this->assertCount(12, $created); // 2 minggu × 3 hari × 2 jam
        $this->assertSame(12, Schedule::query()->whereNotNull('recurrence_group')->has('inventory')->count());
    }

    public function test_recurring_via_http_rejects_invalid_time(): void
    {
        $service = $this->service();
        $this->actingAs($this->user())->post('/schedules', ['mode' => 'recurring', 'service_id' => $service->id, 'from' => now()->toDateString(),
            'to' => now()->addDays(3)->toDateString(), 'days' => [1, 2, 3, 4, 5, 6, 7], 'times' => '25:99'])->assertSessionHas('error');
    }

    public function test_schedule_with_active_bookings_cannot_be_cancelled(): void
    {
        $schedule = $this->schedule();
        $this->book($schedule);
        $this->actingAs($this->user(Role::MANAGER))->put("/schedules/{$schedule->id}/status", ['status' => 'cancelled'])->assertSessionHas('error');
        $this->assertSame('open', $schedule->fresh()->status);
    }

    public function test_closed_schedule_is_not_bookable(): void
    {
        $schedule = $this->schedule();
        $schedule->update(['status' => 'closed']);
        $this->expectException(DomainException::class);
        $this->book($schedule);
    }
}
