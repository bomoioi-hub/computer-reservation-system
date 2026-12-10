<?php

namespace Tests\Feature;

use App\Domain\Inventory\InventoryService;
use App\Domain\Support\DomainException;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_hold_confirm_use_and_release_accounting(): void
    {
        $schedule = $this->schedule(10);
        $svc = app(InventoryService::class);
        DB::transaction(function () use ($svc, $schedule) {
            $svc->hold($svc->lock($schedule->id), 4);
            $svc->confirm($svc->lock($schedule->id), 3);
            $svc->markUsed($svc->lock($schedule->id), 2);
            $svc->releaseHold($svc->lock($schedule->id), 1);
            $svc->block($svc->lock($schedule->id), 2);
        });
        $inv = $this->inventoryOf($schedule);
        $this->assertSame([0, 1, 2, 2], [$inv->held_capacity, $inv->reserved_capacity, $inv->used_capacity, $inv->blocked_capacity]);
        $this->assertSame(5, $inv->available());
        $this->assertSame(5, $inv->transactions()->count());
    }

    public function test_overbooking_is_rejected(): void
    {
        $schedule = $this->schedule(2);
        $this->book($schedule, 2);
        $this->expectException(DomainException::class);
        $this->book($schedule, 1);
    }

    public function test_cannot_release_more_than_held_so_capacity_never_negative(): void
    {
        $schedule = $this->schedule(5);
        $svc = app(InventoryService::class);
        $this->expectException(DomainException::class);
        DB::transaction(fn () => $svc->releaseHold($svc->lock($schedule->id), 1));
    }

    public function test_total_capacity_cannot_go_below_committed(): void
    {
        $schedule = $this->schedule(5);
        $this->book($schedule, 3);
        $this->actingAs($this->user(Role::MANAGER))->post('/inventory/'.$this->inventoryOf($schedule)->id.'/adjust', ['action' => 'set_total', 'quantity' => 2])->assertSessionHas('error');
        $this->assertSame(5, $this->inventoryOf($schedule)->total_capacity);
    }
}
