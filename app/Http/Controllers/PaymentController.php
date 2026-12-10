<?php

namespace App\Http\Controllers;

use App\Domain\Payment\PaymentGatewayManager;
use App\Domain\Payment\PaymentService;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::query()->with(['booking.customer', 'creator'])
            ->whereIn('booking_id', Booking::query()->visibleTo($request->user())->select('id'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status), fn ($q) => $q->orderByRaw("status = 'awaiting_verification' desc"))
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->method))
            ->latest('id')->paginate(25)->withQueryString();

        return view('payments.index', ['payments' => $payments, 'methods' => PaymentGatewayManager::METHODS]);
    }

    public function store(Request $request, Booking $booking, PaymentService $payments)
    {
        $this->authorizeBooking($booking);
        $data = $request->validate([
            'method' => ['required', 'string'],
            'amount' => ['nullable', 'numeric', 'min:1'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);
        // Tunai hanya boleh dicatat oleh petugas (bukan pelanggan/agen).
        if ($data['method'] === 'cash') {
            abort_unless($request->user()->can('bookings.view_all'), 403, 'Pembayaran tunai hanya dapat dicatat oleh petugas.');
        }
        $payment = $payments->create($booking, $data['method'], isset($data['amount']) ? (string) $data['amount'] : null, 'web:'.$request->user()->id.':'.$data['idempotency_key']);

        return back()->with('success', 'Pembayaran '.$payment->reference.' dibuat ('.$payment->status.').');
    }

    public function proof(Request $request, Payment $payment, PaymentService $payments)
    {
        $this->authorizeBooking($payment->booking);
        $request->validate(['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.config('crs.uploads.proof_max_kb')]]);
        $payments->submitProof($payment, $request->file('proof'));

        return back()->with('success', 'Bukti pembayaran diunggah. Menunggu verifikasi Finance.');
    }

    public function showProof(Payment $payment)
    {
        $this->authorizeBooking($payment->booking);
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path, null, ['Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox"]);
    }

    public function verify(Request $request, Payment $payment, PaymentService $payments)
    {
        $this->authorizeBooking($payment->booking);
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'notes' => ['nullable', 'required_if:decision,reject', 'string', 'max:255']]);
        $payments->verify($payment, $data['decision'] === 'approve', $data['notes'] ?? null);

        return back()->with('success', $data['decision'] === 'approve' ? 'Pembayaran disetujui.' : 'Pembayaran ditolak.');
    }
}
