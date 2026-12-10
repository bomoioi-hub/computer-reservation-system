<?php

namespace Tests\Feature;

use App\Domain\Inventory\ScheduleService;
use App\Domain\Payment\PaymentService;
use App\Domain\Refund\CancellationService;
use App\Domain\Refund\RefundService;
use App\Domain\Refund\RescheduleService;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Support\DomainException;
use App\Domain\Support\SettingsService;
use App\Domain\Ticketing\TicketService;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Cancellation Test, Reschedule Test, Refund Test. */
class CancellationRescheduleRefundTest extends TestCase
{
    use RefreshDatabase;

    private function ticketed(int $qty = 2)
    {
        $schedule = $this->schedule(10);
        $booking = $this->book($schedule, $qty);
        app(PaymentService::class)->create($booking, 'cash');
        app(TicketService::class)->issue($booking);

        return [$booking->fresh(), $schedule];
    }

    public function test_cancel_unpaid_booking_releases_hold(): void
    {
        $schedule = $this->schedule(5);
        $booking = $this->book($schedule, 3);
        $c = app(CancellationService::class)->cancel($booking, 'Batal');
        $this->assertSame('0.00', (string) $c->refundable_amount);
        $this->assertSame(5, $this->inventoryOf($schedule)->available());
        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function test_cancel_ticketed_booking_voids_tickets_keeps_history(): void
    {
        app(SettingsService::class)->set(['cancellation_fee_percent' => '10']);
        [$booking, $schedule] = $this->ticketed(2);
        $c = app(CancellationService::class)->cancel($booking, 'Sakit');
        $this->assertSame('180000.00', (string) $c->refundable_amount); // 200000 − 10%
        $this->assertSame(10, $this->inventoryOf($schedule)->available());
        $this->assertSame(['cancelled'], $booking->tickets()->pluck('status')->unique()->values()->all());
        $this->assertDatabaseHas('payments', ['booking_id' => $booking->id, 'status' => 'paid']); // transaksi lama tidak dihapus
    }

    public function test_completed_booking_cannot_be_cancelled(): void
    {
        [$booking] = $this->ticketed(1);
        app(TicketService::class)->validate($booking->tickets()->first()->qr_token);
        $this->expectException(DomainException::class);
        app(CancellationService::class)->cancel($booking->fresh(), 'telat');
    }

    public function test_reschedule_moves_capacity_and_requires_reissue(): void
    {
        [$booking, $from] = $this->ticketed(2);
        $to = app(ScheduleService::class)->create($from->service, ['starts_at' => now()->addDays(5)->setTime(9, 0)->toDateTimeString(), 'capacity' => 3]);
        app(RescheduleService::class)->reschedule($booking, $booking->items->first(), $to, 'Ganti tanggal');

        $this->assertSame(0, $this->inventoryOf($from)->reserved_capacity);
        $this->assertSame(2, $this->inventoryOf($to)->reserved_capacity);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(0, $booking->tickets()->where('status', 'issued')->count());
        $this->assertSame('100000.00', (string) $booking->items()->first()->unit_price); // harga terkunci
        app(TicketService::class)->issue($booking->fresh());
        $this->assertSame(2, $booking->tickets()->where('status', 'issued')->count());
    }

    public function test_reschedule_to_full_schedule_or_other_service_fails(): void
    {
        [$booking, $from] = $this->ticketed(2);
        $full = app(ScheduleService::class)->create($from->service, ['starts_at' => now()->addDays(6)->toDateTimeString(), 'capacity' => 1]);
        try {
            app(RescheduleService::class)->reschedule($booking, $booking->items->first(), $full);
            $this->fail('Seharusnya gagal: kapasitas tidak cukup');
        } catch (DomainException) {
        }
        $this->assertSame(2, $this->inventoryOf($from)->reserved_capacity); // rollback
        $other = $this->schedule(10);
        $this->expectException(DomainException::class);
        app(RescheduleService::class)->reschedule($booking, $booking->items->first(), $other);
    }

    public function test_refund_request_approve_execute(): void
    {
        [$booking] = $this->ticketed(1);
        app(CancellationService::class)->cancel($booking, 'Batal');
        $finance = $this->user(Role::FINANCE_OFFICER);
        $this->actingAs($finance);
        $svc = app(RefundService::class);

        try {
            $svc->request($booking->fresh(), '999999');
            $this->fail('Refund melebihi batas seharusnya ditolak');
        } catch (DomainException) {
        }
        $refund = $svc->request($booking->fresh(), '100000', 'Batal');
        $this->assertSame(BookingStatus::RefundRequested, $booking->fresh()->status);
        $this->expectExceptionOnExecuteBeforeApprove($svc, $refund);
        $svc->approve($refund, '90000');
        $svc->execute($refund->fresh(), 'TRF-001');
        $this->assertSame(BookingStatus::Refunded, $booking->fresh()->status);
        $this->assertSame('90000.00', (string) $booking->fresh()->refunded_total);
    }

    private function expectExceptionOnExecuteBeforeApprove(RefundService $svc, $refund): void
    {
        try {
            $svc->execute($refund);
            $this->fail('Eksekusi sebelum approve seharusnya ditolak');
        } catch (DomainException $e) {
            $this->assertSame('refund_invalid_state', $e->errorCode);
        }
    }

    public function test_refund_rejection_returns_to_cancelled_and_can_be_requested_again(): void
    {
        [$booking] = $this->ticketed(1);
        app(CancellationService::class)->cancel($booking, 'Batal');
        $svc = app(RefundService::class);
        $refund = $svc->request($booking->fresh());
        $svc->reject($refund, 'Dokumen kurang');
        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame('100000.00', $svc->remainingRefundable($booking->fresh()));
    }

    public function test_unpaid_cancelled_booking_has_nothing_to_refund(): void
    {
        $booking = $this->book($this->schedule());
        app(CancellationService::class)->cancel($booking, 'x');
        $this->expectException(DomainException::class);
        app(RefundService::class)->request($booking->fresh());
    }
}
