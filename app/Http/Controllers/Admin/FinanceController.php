<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Reservation\BookingStatus;
use App\Domain\Support\Money;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Commission;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard Finance: pembayaran, pending, refund, settlement per metode, dan rekonsiliasi.
 * Rekonsiliasi membandingkan paid_total booking dengan jumlah pembayaran berstatus paid.
 */
class FinanceController extends Controller
{
    public function __invoke(Request $request)
    {
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = ($request->date('to') ?? now())->endOfDay();
        $visible = Booking::query()->visibleTo($request->user())->select('id');

        $paid = Payment::query()->whereIn('booking_id', $visible)->where('status', Payment::STATUS_PAID)->whereBetween('paid_at', [$from, $to]);
        $refundsExec = Refund::query()->whereIn('booking_id', $visible)->where('status', 'executed')->whereBetween('executed_at', [$from, $to]);

        // Rekonsiliasi: booking yang paid_total tidak sama dengan total pembayaran lunasnya.
        $mismatch = DB::table('bookings')
            ->leftJoin(DB::raw("(SELECT booking_id, SUM(amount) s FROM payments WHERE status = 'paid' GROUP BY booking_id) p"), 'p.booking_id', '=', 'bookings.id')
            ->whereRaw('ABS(bookings.paid_total - COALESCE(p.s, 0)) > 0.009')
            ->when($request->user()->isBranchScoped(), fn ($q) => $q->where('bookings.branch_id', $request->user()->branch_id))
            ->select('bookings.reference', 'bookings.paid_total', DB::raw('COALESCE(p.s, 0) as payments_sum'))->limit(50)->get();

        return view('finance.index', [
            'from' => $from, 'to' => $to,
            'stats' => [
                'received' => (float) (clone $paid)->sum('amount'),
                'count' => (clone $paid)->count(),
                'pending' => Payment::query()->whereIn('booking_id', $visible)->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_AWAITING_VERIFICATION])->sum('amount'),
                'awaiting' => Payment::query()->whereIn('booking_id', $visible)->where('status', Payment::STATUS_AWAITING_VERIFICATION)->count(),
                'refunded' => (float) (clone $refundsExec)->sum('amount_approved'),
                'refund_queue' => Refund::query()->whereIn('booking_id', $visible)->whereIn('status', ['requested', 'approved'])->count(),
                'commission' => (float) Commission::query()->whereIn('booking_id', $visible)->where('status', 'pending')->sum('amount'),
                'late_paid' => Booking::query()->visibleTo($request->user())->whereIn('status', [BookingStatus::Expired->value])->where('paid_total', '>', 0)->count(),
            ],
            'settlement' => (clone $paid)->select('method', DB::raw('count(*) c'), DB::raw('SUM(amount) total'))->groupBy('method')->get(),
            'daily' => (clone $paid)->select(DB::raw('DATE(paid_at) d'), DB::raw('SUM(amount) total'))->groupBy('d')->orderBy('d')->get(),
            'awaiting' => Payment::query()->with('booking.customer')->whereIn('booking_id', $visible)->where('status', Payment::STATUS_AWAITING_VERIFICATION)->latest('id')->limit(10)->get(),
            'refunds' => Refund::query()->with('booking.customer')->whereIn('booking_id', $visible)->whereIn('status', ['requested', 'approved'])->latest('id')->limit(10)->get(),
            'mismatch' => $mismatch,
            'net' => Money::sub((clone $paid)->sum('amount'), (clone $refundsExec)->sum('amount_approved')),
        ]);
    }
}
