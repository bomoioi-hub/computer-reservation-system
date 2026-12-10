<?php

namespace App\Domain\Refund;

use App\Domain\Payment\PaymentService;
use App\Domain\Reservation\BookingStateMachine;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Reservation\ReservationService;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Domain\Support\Money;
use App\Domain\Support\SettingsService;
use App\Domain\Ticketing\TicketService;
use App\Models\Booking;
use App\Models\Cancellation;
use App\Models\Commission;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Pembatalan booking: melepas kapasitas, membatalkan tiket, membatalkan pembayaran terbuka,
 * membatalkan komisi, dan menghitung nilai yang dapat direfund. Data lama tidak dihapus.
 */
class CancellationService
{
    private const CANCELLABLE = [
        BookingStatus::Draft, BookingStatus::PendingPayment, BookingStatus::PaymentVerification,
        BookingStatus::Confirmed, BookingStatus::Ticketed,
    ];

    public function __construct(
        private ReservationService $reservations,
        private BookingStateMachine $states,
        private TicketService $tickets,
        private PaymentService $payments,
        private SettingsService $settings,
    ) {}

    public function cancel(Booking $booking, string $reason): Cancellation
    {
        $cancellation = DB::transaction(function () use ($booking, $reason) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if (! in_array($booking->status, self::CANCELLABLE, true)) {
                throw new DomainException('Booking dengan status '.$booking->status->label().' tidak dapat dibatalkan.', 'not_cancellable');
            }

            $previous = $booking->status;
            $this->reservations->releaseInventory($booking, 'Dibatalkan: '.$reason);
            $this->tickets->cancelAll($booking);
            $this->payments->cancelOpenPayments($booking);
            Commission::query()->where('booking_id', $booking->id)->update(['status' => 'void']);

            $paid = $booking->refundableBalance();
            $fee = Money::percent($paid, $this->settings->get('cancellation_fee_percent', 0));
            $cancellation = Cancellation::query()->create([
                'booking_id' => $booking->id,
                'previous_status' => $previous->value,
                'reason' => $reason,
                'paid_amount' => $paid,
                'fee' => $fee,
                'refundable_amount' => Money::max0(Money::sub($paid, $fee)),
                'cancelled_by' => Auth::id(),
            ]);

            $this->states->transition($booking, BookingStatus::Cancelled, $reason);

            return $cancellation;
        });

        AuditLogger::log('booking.cancelled', $booking, [], ['reason' => $reason, 'refundable' => $cancellation->refundable_amount]);

        return $cancellation;
    }
}
