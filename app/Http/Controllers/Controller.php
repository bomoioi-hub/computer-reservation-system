<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /** Pastikan user hanya mengakses booking dalam cakupan datanya (cabang/customer/agent). */
    protected function authorizeBooking(Booking $booking): void
    {
        abort_unless(Booking::query()->visibleTo(Auth::user())->whereKey($booking->id)->exists(), 404);
    }

    protected function authorizePermission(string $permission): void
    {
        abort_unless(Auth::user()?->can($permission), 403);
    }
}
