<?php

namespace Tests\Feature;

use App\Domain\Reservation\BookingStateMachine;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Support\DomainException;
use App\Domain\Support\SettingsService;
use App\Models\Booking;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_creates_booking_through_ui_flow(): void
    {
        $officer = $this->user(Role::RESERVATION_OFFICER);
        $schedule = $this->schedule(10);
        $this->actingAs($officer)->get('/bookings/new?schedule='.$schedule->id)->assertOk()->assertSee($schedule->service->name);
        $this->actingAs($officer)->postJson('/bookings/quote', ['schedule_id' => $schedule->id, 'quantity' => 3])->assertOk()->assertJsonPath('total', '300000.00');

        $res = $this->actingAs($officer)->post('/bookings', [
            'schedule_id' => $schedule->id, 'quantity' => 3, 'new_customer_name' => 'Rina', 'new_customer_email' => 'rina@test.local',
            'participants' => [['name' => 'Rina'], ['name' => 'Budi'], ['name' => '']], 'idempotency_key' => 'abc-123',
        ]);
        $booking = Booking::query()->latest('id')->firstOrFail();
        $res->assertRedirect('/bookings/'.$booking->reference);
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertNotNull($booking->expires_at);
        $this->assertSame(3, $this->inventoryOf($schedule)->held_capacity);
        $this->assertSame(['draft', 'pending_payment'], $booking->histories->pluck('to_status')->all());
        $this->assertCount(2, $booking->items->first()->participants);
    }

    public function test_same_idempotency_key_does_not_duplicate_booking(): void
    {
        $officer = $this->user(Role::RESERVATION_OFFICER);
        $schedule = $this->schedule(10);
        $customer = $this->customer();
        $payload = ['schedule_id' => $schedule->id, 'quantity' => 1, 'customer_id' => $customer->id, 'idempotency_key' => 'double-click'];
        $this->actingAs($officer)->post('/bookings', $payload);
        $this->actingAs($officer)->post('/bookings', $payload);
        $this->assertSame(1, Booking::query()->count());
        $this->assertSame(1, $this->inventoryOf($schedule)->held_capacity);
    }

    public function test_customer_can_only_book_for_self_and_see_own_bookings(): void
    {
        $alice = $this->user(Role::CUSTOMER);
        $bob = $this->user(Role::CUSTOMER);
        $schedule = $this->schedule();
        $this->actingAs($alice)->post('/bookings', ['schedule_id' => $schedule->id, 'quantity' => 1, 'customer_id' => $bob->customer->id, 'idempotency_key' => 'k1']);
        $booking = Booking::query()->firstOrFail();
        $this->assertSame($alice->customer->id, $booking->customer_id); // customer_id dari request diabaikan
        $this->actingAs($bob)->get('/bookings/'.$booking->reference)->assertNotFound();
        $this->actingAs($alice)->get('/bookings/'.$booking->reference)->assertOk();
    }

    public function test_max_per_booking_enforced(): void
    {
        $schedule = $this->schedule(50, ['max_per_booking' => 2]);
        $this->expectException(DomainException::class);
        $this->book($schedule, 3);
    }

    public function test_expired_booking_releases_inventory(): void
    {
        app(SettingsService::class)->set(['booking_expiration_minutes' => '15']);
        $schedule = $this->schedule(5);
        $booking = $this->book($schedule, 2);
        $this->assertSame(3, $this->inventoryOf($schedule)->available());

        $this->travel(16)->minutes();
        $this->artisan('crs:expire-bookings')->assertSuccessful();
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(5, $this->inventoryOf($schedule)->available());
        $this->assertSame('released', $booking->items()->first()->inventory_state);
    }

    public function test_illegal_status_transition_is_rejected(): void
    {
        $booking = $this->book($this->schedule());
        $this->expectException(DomainException::class);
        app(BookingStateMachine::class)->transition($booking, BookingStatus::Completed);
    }

    public function test_state_machine_definition_has_no_exit_from_terminal_states(): void
    {
        foreach ([BookingStatus::Completed, BookingStatus::Expired, BookingStatus::Refunded] as $terminal) {
            $this->assertSame([], $terminal->allowedTransitions());
        }
        $this->assertFalse(BookingStatus::PendingPayment->canTransitionTo(BookingStatus::Ticketed));
    }

    public function test_booking_list_filters(): void
    {
        $officer = $this->user(Role::RESERVATION_OFFICER);
        $b = $this->book($this->schedule());
        $this->actingAs($officer)->get('/bookings?status=pending_payment&q='.$b->reference)->assertOk()->assertSee($b->reference);
        $this->actingAs($officer)->get('/bookings?status=completed')->assertOk()->assertDontSee($b->reference);
    }
}
