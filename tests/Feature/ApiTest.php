<?php

namespace Tests\Feature;

use App\Domain\Inventory\ScheduleService;
use App\Domain\Payment\PaymentService;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function token($user): string
    {
        return $this->postJson('/api/v1/auth/token', ['email' => $user->email, 'password' => 'password', 'device_name' => 'test'])
            ->assertCreated()->json('data.token');
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/v1/services')->assertUnauthorized();
        $this->postJson('/api/v1/auth/token', ['email' => 'x@y.z', 'password' => 'no', 'device_name' => 'a'])->assertUnauthorized();
    }

    public function test_full_reservation_flow_via_api(): void
    {
        $officer = $this->user(Role::RESERVATION_OFFICER);
        $ticketing = $this->user(Role::TICKETING_OFFICER);
        $schedule = $this->schedule(5);
        $customer = $this->customer();
        $h = ['Authorization' => 'Bearer '.$this->token($officer)];

        $this->getJson('/api/v1/services', $h)->assertOk()->assertJsonPath('data.0.code', $schedule->service->code);
        $this->getJson('/api/v1/availability?service='.$schedule->service->code.'&qty=2', $h)->assertOk()->assertJsonPath('data.0.available', 5);
        $this->postJson('/api/v1/quote', ['schedule_id' => $schedule->id, 'quantity' => 2], $h)->assertOk()->assertJsonPath('data.total', '200000.00');

        $body = ['customer_id' => $customer->id, 'items' => [['schedule_id' => $schedule->id, 'quantity' => 2]]];
        $this->postJson('/api/v1/bookings', $body, $h)->assertStatus(400); // tanpa Idempotency-Key
        $ref = $this->postJson('/api/v1/bookings', $body, $h + ['Idempotency-Key' => 'k-1'])->assertCreated()->json('data.reference');
        $this->postJson('/api/v1/bookings', $body, $h + ['Idempotency-Key' => 'k-1'])->assertOk()->assertJsonPath('data.reference', $ref);

        $this->postJson("/api/v1/bookings/{$ref}/payments", ['method' => 'cash'], $h + ['Idempotency-Key' => 'pay-1'])
            ->assertCreated()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.booking_status', 'confirmed');

        $this->app['auth']->forgetGuards();
        $th = ['Authorization' => 'Bearer '.$this->token($ticketing)];
        $tickets = $this->postJson("/api/v1/bookings/{$ref}/tickets", [], $th)->assertCreated()->json('data.tickets');
        $this->assertCount(2, $tickets);
        $this->postJson('/api/v1/tickets/validate', ['token' => $tickets[0]['qr_token']], $th)->assertOk()->assertJsonPath('data.valid', true);
        $this->postJson('/api/v1/tickets/validate', ['token' => $tickets[0]['qr_token']], $th)->assertStatus(409)->assertJsonPath('error.code', 'already_used');
        $this->app['auth']->forgetGuards();
        $this->getJson("/api/v1/bookings/{$ref}", $h)->assertOk()->assertJsonPath('data.status', 'checked_in');
    }

    public function test_permission_and_data_scope_enforced_in_api(): void
    {
        $alice = $this->user(Role::CUSTOMER);
        $bob = $this->user(Role::CUSTOMER);
        $booking = $this->book($this->schedule(), 1, $bob->customer);
        $h = ['Authorization' => 'Bearer '.$this->token($alice)];
        $this->getJson("/api/v1/bookings/{$booking->reference}", $h)->assertNotFound();
        $this->getJson('/api/v1/customers', $h)->assertForbidden();
        $this->postJson("/api/v1/bookings/{$booking->reference}/tickets", [], $h)->assertForbidden();
    }

    public function test_cancel_reschedule_refund_endpoints(): void
    {
        $officer = $this->user(Role::RESERVATION_OFFICER);
        $h = ['Authorization' => 'Bearer '.$this->token($officer)];
        $schedule = $this->schedule(5);
        $alt = app(ScheduleService::class)->create($schedule->service, ['starts_at' => now()->addDays(9)->toDateTimeString()]);
        $booking = $this->book($schedule, 1);
        app(PaymentService::class)->create($booking, 'cash');

        $this->postJson("/api/v1/bookings/{$booking->reference}/reschedule", ['booking_item_id' => $booking->items->first()->id, 'schedule_id' => $alt->id], $h)->assertOk();
        $this->postJson("/api/v1/bookings/{$booking->reference}/cancel", ['reason' => 'API'], $h)->assertOk()->assertJsonPath('data.refundable_amount', '100000.00');
        $this->postJson("/api/v1/bookings/{$booking->reference}/refunds", [], $h)->assertCreated()->assertJsonPath('data.status', 'requested');
    }

    public function test_revoked_and_inactive_tokens(): void
    {
        $user = $this->user(Role::MANAGER);
        $token = $this->token($user);
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])->assertOk();
        $user->update(['is_active' => false]);
        $this->app['auth']->forgetGuards(); // setiap request nyata me-resolve user baru
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])->assertForbidden();
    }
}
