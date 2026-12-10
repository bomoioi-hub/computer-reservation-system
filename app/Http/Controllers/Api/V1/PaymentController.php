<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payment\PaymentService;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /** POST /api/v1/bookings/{ref}/payments — header Idempotency-Key wajib. */
    public function store(Request $request, Booking $booking, PaymentService $payments)
    {
        $this->authorizeBooking($booking);
        $key = $request->header('Idempotency-Key');
        if (! $key) {
            return response()->json(['error' => ['code' => 'idempotency_key_required', 'message' => 'Header Idempotency-Key wajib.']], 400);
        }
        $data = $request->validate(['method' => ['required', 'string'], 'amount' => ['nullable', 'numeric', 'min:1']]);
        abort_if($data['method'] === 'cash' && ! $request->user()->can('bookings.view_all'), 403, 'Tunai hanya oleh petugas.');
        $payment = $payments->create($booking, $data['method'], isset($data['amount']) ? (string) $data['amount'] : null, 'api:'.$request->user()->id.':'.$key);

        return response()->json(['data' => $this->present($payment)], $payment->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Payment $payment)
    {
        $this->authorizeBooking($payment->booking);

        return response()->json(['data' => $this->present($payment)]);
    }

    /** Webhook gateway. Tanda tangan HMAC pada header X-Signature. */
    public function callback(Request $request, string $gateway, PaymentService $payments)
    {
        $payment = $payments->handleCallback($request->only(['external_reference', 'status', 'amount']), $request->header('X-Signature'));

        return response()->json(['data' => ['reference' => $payment->reference, 'status' => $payment->status]]);
    }

    private function present(Payment $payment): array
    {
        return $payment->only(['reference', 'method', 'gateway', 'amount', 'currency', 'status', 'external_reference', 'instructions', 'paid_at'])
            + ['booking' => $payment->booking->reference, 'booking_status' => $payment->booking->fresh()->status->value];
    }
}
