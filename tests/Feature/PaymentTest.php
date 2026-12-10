<?php

namespace Tests\Feature;

use App\Domain\Payment\Adapters\SandboxGatewayAdapter;
use App\Domain\Payment\PaymentService;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Support\DomainException;
use App\Domain\Support\SettingsService;
use App\Models\Agent;
use App\Models\Payment;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_payment_confirms_booking_and_moves_inventory_to_reserved(): void
    {
        $schedule = $this->schedule(5);
        $booking = $this->book($schedule, 2);
        $payment = app(PaymentService::class)->create($booking, 'cash');
        $this->assertSame('paid', $payment->status);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $inv = $this->inventoryOf($schedule);
        $this->assertSame([0, 2], [$inv->held_capacity, $inv->reserved_capacity]);
    }

    public function test_bank_transfer_proof_and_finance_verification(): void
    {
        Storage::fake('local');
        $customer = $this->user(Role::CUSTOMER);
        $finance = $this->user(Role::FINANCE_OFFICER);
        $booking = $this->book($this->schedule(), 1, $customer->customer);

        $this->actingAs($customer)->post("/bookings/{$booking->reference}/payments", ['method' => 'bank_transfer', 'idempotency_key' => 'p1'])->assertSessionHas('success');
        $payment = Payment::query()->firstOrFail();
        $this->actingAs($customer)->post("/payments/{$payment->id}/proof", ['proof' => UploadedFile::fake()->image('bukti.jpg')])->assertSessionHas('success');
        $this->assertSame(BookingStatus::PaymentVerification, $booking->fresh()->status);

        $this->actingAs($customer)->post("/payments/{$payment->id}/verify", ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($finance)->post("/payments/{$payment->id}/verify", ['decision' => 'approve'])->assertSessionHas('success');
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_rejected_proof_returns_booking_to_pending_payment(): void
    {
        Storage::fake('local');
        $booking = $this->book($this->schedule());
        $svc = app(PaymentService::class);
        $p = $svc->create($booking, 'bank_transfer');
        $svc->submitProof($p, UploadedFile::fake()->image('b.png'));
        $this->actingAs($this->user(Role::FINANCE_OFFICER));
        $svc->verify($p, false, 'Nominal tidak sesuai');
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertSame('failed', $p->fresh()->status);
    }

    public function test_customer_cannot_record_cash(): void
    {
        $customer = $this->user(Role::CUSTOMER);
        $booking = $this->book($this->schedule(), 1, $customer->customer);
        $this->actingAs($customer)->post("/bookings/{$booking->reference}/payments", ['method' => 'cash', 'idempotency_key' => 'x'])->assertForbidden();
    }

    public function test_duplicate_open_payment_and_overpayment_are_prevented(): void
    {
        $booking = $this->book($this->schedule());
        $svc = app(PaymentService::class);
        $svc->create($booking, 'bank_transfer');
        try {
            $svc->create($booking, 'bank_transfer');
            $this->fail('Pembayaran terbuka kedua seharusnya ditolak');
        } catch (DomainException $e) {
            $this->assertSame('open_payment_exists', $e->errorCode);
        }
        $booking2 = $this->book($this->schedule());
        $this->expectException(DomainException::class);
        $svc->create($booking2, 'cash', '999999999');
    }

    public function test_same_idempotency_key_returns_same_payment(): void
    {
        $booking = $this->book($this->schedule());
        $a = app(PaymentService::class)->create($booking, 'cash', null, 'same-key');
        $b = app(PaymentService::class)->create($booking, 'cash', null, 'same-key');
        $this->assertSame($a->id, $b->id);
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_partial_payments_until_fully_paid(): void
    {
        $booking = $this->book($this->schedule(10, ['base_price' => 100000]), 1);
        app(PaymentService::class)->create($booking, 'cash', '40000');
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        app(PaymentService::class)->create($booking, 'cash', '60000');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_sandbox_gateway_callback_signature_and_idempotency(): void
    {
        app(SettingsService::class)->set(['payment_callback_secret' => 'secret-for-tests-123']);
        $booking = $this->book($this->schedule());
        $payment = app(PaymentService::class)->create($booking, 'qris');
        $this->assertTrue($payment->instructions['sandbox']);
        $payload = ['external_reference' => $payment->external_reference, 'status' => 'paid', 'amount' => (string) $payment->amount];

        $this->postJson('/api/v1/payments/callback/sandbox', $payload, ['X-Signature' => 'palsu'])->assertStatus(401);
        $sig = SandboxGatewayAdapter::sign('secret-for-tests-123', $payment->external_reference, 'paid', (string) $payment->amount);
        $this->postJson('/api/v1/payments/callback/sandbox', $payload, ['X-Signature' => $sig])->assertOk()->assertJsonPath('data.status', 'paid');
        $this->postJson('/api/v1/payments/callback/sandbox', $payload, ['X-Signature' => $sig])->assertOk(); // duplikat aman
        $this->assertSame('100000.00', (string) $booking->fresh()->paid_total);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_agent_commission_created_on_confirmation(): void
    {
        $agent = Agent::query()->create(['code' => 'A1', 'name' => 'Agen', 'commission_rate' => 5]);
        $booking = $this->book($this->schedule(10, ['base_price' => 200000]), 1, null, ['agent_id' => $agent->id]);
        app(PaymentService::class)->create($booking, 'cash');
        $this->assertDatabaseHas('commissions', ['booking_id' => $booking->id, 'amount' => 10000, 'status' => 'pending']);
    }

    public function test_payment_on_expired_booking_is_rejected(): void
    {
        $booking = $this->book($this->schedule());
        $this->travel(2)->hours();
        $this->expectException(DomainException::class);
        app(PaymentService::class)->create($booking, 'cash');
    }
}
