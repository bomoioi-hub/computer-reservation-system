<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /** Profil pelanggan: kontak, preferensi, riwayat reservasi & pembayaran. */
    public function show(Request $request, Customer $customer)
    {
        $bookings = Booking::query()->visibleTo($request->user())->where('customer_id', $customer->id);

        return view('customers.show', [
            'customer' => $customer,
            'bookings' => (clone $bookings)->with('items.service')->latest('id')->paginate(15),
            'payments' => Payment::query()->whereIn('booking_id', (clone $bookings)->select('id'))->latest('id')->limit(20)->get(),
            'totals' => ['count' => (clone $bookings)->count(), 'paid' => (float) (clone $bookings)->sum('paid_total'), 'refunded' => (float) (clone $bookings)->sum('refunded_total')],
        ]);
    }
}
