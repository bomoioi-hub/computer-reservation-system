<?php

namespace App\Domain\Refund;

use App\Domain\Payment\PaymentGatewayManager;
use App\Domain\Reservation\BookingStateMachine;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Domain\Support\Money;
use App\Domain\Support\NumberGenerator;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Refund Engine: request -> approve/reject (Finance) -> execute.
 * Nilai refund tidak boleh melebihi refundable_amount pembatalan dikurangi refund yang sudah berjalan.
 */
class RefundService
{
    public function __construct(
        private BookingStateMachine $states,
        private NumberGenerator $numbers,
        private PaymentGatewayManager $gateways,
    ) {}

    public function request(Booking $booking, ?string $amount = null, ?string $reason = null): Refund
    {
        $refund = DB::transaction(function () use ($booking, $amount, $reason) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($booking->status !== BookingStatus::Cancelled) {
                throw new DomainException('Refund hanya dapat diajukan untuk booking yang sudah dibatalkan.', 'not_cancelled');
            }
            $limit = $this->remainingRefundable($booking);
            if (Money::cmp($limit, '0') <= 0) {
                throw new DomainException('Tidak ada dana yang dapat direfund untuk booking ini.', 'nothing_refundable');
            }
            $amount = $amount === null ? $limit : Money::add($amount);
            if (Money::cmp($amount, '0') <= 0 || Money::cmp($amount, $limit) > 0) {
                throw new DomainException("Nominal refund tidak valid. Maksimal {$limit}.", 'invalid_refund_amount');
            }

            $refund = Refund::query()->create([
                'reference' => $this->numbers->make('refund_number_format', 'refunds', 'reference'),
                'booking_id' => $booking->id,
                'cancellation_id' => $booking->cancellation?->id,
                'amount_requested' => $amount,
                'status' => 'requested',
                'reason' => $reason,
                'requested_by' => Auth::id(),
            ]);
            $this->states->transition($booking, BookingStatus::RefundRequested, 'Pengajuan refund '.$refund->reference);

            return $refund;
        });
        AuditLogger::log('refund.requested', $refund, [], ['amount' => $refund->amount_requested]);

        return $refund;
    }

    public function approve(Refund $refund, ?string $amount = null, ?string $notes = null): Refund
    {
        DB::transaction(function () use ($refund, $amount, $notes) {
            $refund = Refund::query()->lockForUpdate()->findOrFail($refund->id);
            if ($refund->status !== 'requested') {
                throw new DomainException('Refund tidak dalam status diajukan.', 'refund_invalid_state');
            }
            $amount = $amount === null ? (string) $refund->amount_requested : Money::add($amount);
            if (Money::cmp($amount, '0') <= 0 || Money::cmp($amount, $refund->amount_requested) > 0) {
                throw new DomainException('Nominal disetujui harus > 0 dan tidak melebihi nominal pengajuan.', 'invalid_refund_amount');
            }
            $refund->update(['status' => 'approved', 'amount_approved' => $amount, 'decision_notes' => $notes,
                'approved_by' => Auth::id(), 'approved_at' => now()]);
        });
        AuditLogger::log('refund.approved', $refund, [], ['amount' => $refund->fresh()->amount_approved]);

        return $refund->fresh();
    }

    public function reject(Refund $refund, string $notes): Refund
    {
        DB::transaction(function () use ($refund, $notes) {
            $refund = Refund::query()->lockForUpdate()->findOrFail($refund->id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($refund->booking_id);
            if ($refund->status !== 'requested') {
                throw new DomainException('Refund tidak dalam status diajukan.', 'refund_invalid_state');
            }
            $refund->update(['status' => 'rejected', 'decision_notes' => $notes, 'approved_by' => Auth::id(), 'approved_at' => now()]);
            $this->states->transition($booking, BookingStatus::Cancelled, 'Refund ditolak: '.$notes);
        });
        AuditLogger::log('refund.rejected', $refund, [], ['notes' => $notes]);

        return $refund->fresh();
    }

    public function execute(Refund $refund, ?string $executionReference = null): Refund
    {
        DB::transaction(function () use ($refund, $executionReference) {
            $refund = Refund::query()->lockForUpdate()->findOrFail($refund->id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($refund->booking_id);
            if ($refund->status !== 'approved') {
                throw new DomainException('Refund harus disetujui sebelum dieksekusi.', 'refund_invalid_state');
            }
            if (Money::cmp($refund->amount_approved, $booking->refundableBalance()) > 0) {
                throw new DomainException('Nominal refund melebihi dana yang pernah dibayar.', 'invalid_refund_amount');
            }

            $payment = $booking->payments()->where('status', Payment::STATUS_PAID)->latest('paid_at')->first();
            $reference = $executionReference ?: ($payment ? $this->gateways->for($payment->method)->refund($payment, (string) $refund->amount_approved) : 'MANUAL');

            $refund->update(['status' => 'executed', 'execution_reference' => $reference, 'executed_by' => Auth::id(), 'executed_at' => now()]);
            $booking->refunded_total = Money::add($booking->refunded_total, $refund->amount_approved);
            $booking->save();
            if ($payment) {
                $payment->transactions()->create(['type' => 'refund', 'amount' => $refund->amount_approved, 'status' => 'executed', 'external_reference' => $reference, 'payload' => ['refund' => $refund->reference]]);
            }
            $this->states->transition($booking, BookingStatus::Refunded, 'Refund '.$refund->reference.' dieksekusi');
        });
        AuditLogger::log('refund.executed', $refund);

        return $refund->fresh();
    }

    public function remainingRefundable(Booking $booking): string
    {
        $base = $booking->cancellation?->refundable_amount ?? $booking->refundableBalance();
        $committed = Refund::query()->where('booking_id', $booking->id)->whereIn('status', ['requested', 'approved', 'executed'])
            ->get()->reduce(fn ($c, $r) => Money::add($c, $r->amount_approved ?? $r->amount_requested), '0');

        return Money::max0(Money::sub($base, $committed));
    }
}
