<?php

namespace App\Domain\Reservation;

/**
 * Status booking beserta transisi yang sah.
 * Seluruh perubahan status WAJIB melalui BookingStateMachine agar tidak ada transisi ilegal.
 */
enum BookingStatus: string
{
    case Draft = 'draft';
    case PendingPayment = 'pending_payment';
    case PaymentVerification = 'payment_verification';
    case Confirmed = 'confirmed';
    case Ticketed = 'ticketed';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case RefundRequested = 'refund_requested';
    case Refunded = 'refunded';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::PendingPayment, self::Cancelled],
            self::PendingPayment => [self::PaymentVerification, self::Confirmed, self::Cancelled, self::Expired],
            self::PaymentVerification => [self::Confirmed, self::PendingPayment, self::Cancelled],
            self::Confirmed => [self::Ticketed, self::Cancelled],
            // Ticketed -> Confirmed hanya dipakai saat reschedule (tiket lama dibatalkan, perlu terbit ulang).
            self::Ticketed => [self::CheckedIn, self::Confirmed, self::Cancelled],
            self::CheckedIn => [self::Completed],
            self::Cancelled => [self::RefundRequested],
            // Refund ditolak -> kembali ke Cancelled.
            self::RefundRequested => [self::Refunded, self::Cancelled],
            self::Completed, self::Expired, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingPayment => 'Menunggu Pembayaran',
            self::PaymentVerification => 'Verifikasi Pembayaran',
            self::Confirmed => 'Terkonfirmasi',
            self::Ticketed => 'Tiket Terbit',
            self::CheckedIn => 'Check-in',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
            self::RefundRequested => 'Refund Diajukan',
            self::Refunded => 'Refund Selesai',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::PendingPayment, self::PaymentVerification, self::RefundRequested => 'warning',
            self::Confirmed, self::Ticketed => 'primary',
            self::CheckedIn, self::Completed => 'success',
            self::Cancelled, self::Expired => 'danger',
            self::Refunded => 'info',
        };
    }

    /** Status di mana kapasitas masih dipegang (held). */
    public static function holdingStatuses(): array
    {
        return [self::Draft->value, self::PendingPayment->value, self::PaymentVerification->value];
    }

    /** Status yang dihitung sebagai penjualan sah (untuk laporan pendapatan). */
    public static function revenueStatuses(): array
    {
        return [self::Confirmed->value, self::Ticketed->value, self::CheckedIn->value, self::Completed->value];
    }
}
