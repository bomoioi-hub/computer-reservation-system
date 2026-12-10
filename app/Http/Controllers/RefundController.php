<?php

namespace App\Http\Controllers;

use App\Domain\Refund\RefundService;
use App\Models\Booking;
use App\Models\Refund;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function index(Request $request)
    {
        $refunds = Refund::query()->with(['booking.customer'])
            ->whereIn('booking_id', Booking::query()->visibleTo($request->user())->select('id'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')->paginate(25)->withQueryString();

        return view('refunds.index', compact('refunds'));
    }

    public function store(Request $request, Booking $booking, RefundService $refunds)
    {
        $this->authorizeBooking($booking);
        $data = $request->validate(['amount' => ['nullable', 'numeric', 'min:1'], 'reason' => ['nullable', 'string', 'max:255']]);
        $refund = $refunds->request($booking, isset($data['amount']) ? (string) $data['amount'] : null, $data['reason'] ?? null);

        return back()->with('success', 'Refund '.$refund->reference.' diajukan.');
    }

    public function approve(Request $request, Refund $refund, RefundService $refunds)
    {
        $this->authorizeBooking($refund->booking);
        $data = $request->validate(['amount' => ['nullable', 'numeric', 'min:1'], 'notes' => ['nullable', 'string', 'max:255']]);
        $refunds->approve($refund, isset($data['amount']) ? (string) $data['amount'] : null, $data['notes'] ?? null);

        return back()->with('success', 'Refund disetujui.');
    }

    public function reject(Request $request, Refund $refund, RefundService $refunds)
    {
        $this->authorizeBooking($refund->booking);
        $data = $request->validate(['notes' => ['required', 'string', 'max:255']]);
        $refunds->reject($refund, $data['notes']);

        return back()->with('success', 'Refund ditolak.');
    }

    public function execute(Request $request, Refund $refund, RefundService $refunds)
    {
        $this->authorizeBooking($refund->booking);
        $data = $request->validate(['execution_reference' => ['nullable', 'string', 'max:100']]);
        $refunds->execute($refund, $data['execution_reference'] ?? null);

        return back()->with('success', 'Refund dieksekusi.');
    }
}
