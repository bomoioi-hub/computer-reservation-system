<?php

namespace App\Domain\Reservation;

use App\Domain\Support\DomainException;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use Illuminate\Support\Facades\Auth;

/**
 * Satu-satunya pintu perubahan status booking. Setiap transisi divalidasi dan dicatat.
 */
class BookingStateMachine
{
    public function transition(Booking $booking, BookingStatus $to, ?string $reason = null, ?int $userId = null): Booking
    {
        $from = $booking->status;

        if (! $from->canTransitionTo($to)) {
            throw new DomainException(
                "Perubahan status dari '{$from->label()}' ke '{$to->label()}' tidak diizinkan.",
                'illegal_transition'
            );
        }

        $attributes = ['status' => $to];
        match ($to) {
            BookingStatus::Confirmed => $attributes['confirmed_at'] = $booking->confirmed_at ?? now(),
            BookingStatus::Cancelled => $attributes['cancelled_at'] = $booking->cancelled_at ?? now(),
            BookingStatus::Completed => $attributes['completed_at'] = now(),
            default => null,
        };
        if (! in_array($to->value, BookingStatus::holdingStatuses(), true)) {
            $attributes['expires_at'] = null;
        }

        $booking->forceFill($attributes)->save();

        BookingStatusHistory::query()->create([
            'booking_id' => $booking->id,
            'from_status' => $from->value,
            'to_status' => $to->value,
            'user_id' => $userId ?? Auth::id(),
            'reason' => $reason,
        ]);

        return $booking;
    }

    /** Catat status awal (tanpa from_status). */
    public function initial(Booking $booking, ?string $reason = null): void
    {
        BookingStatusHistory::query()->create([
            'booking_id' => $booking->id,
            'from_status' => null,
            'to_status' => $booking->status->value,
            'user_id' => Auth::id(),
            'reason' => $reason,
        ]);
    }
}
