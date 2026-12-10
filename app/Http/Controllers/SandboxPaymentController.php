<?php

namespace App\Http\Controllers;

use App\Domain\Payment\Adapters\SandboxGatewayAdapter;
use App\Domain\Payment\PaymentService;
use App\Domain\Support\SettingsService;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Halaman SIMULASI pembayaran untuk adapter sandbox (VA/QRIS/Gateway).
 * Hanya tersedia saat payment_gateway_mode = sandbox. Callback dikirim melalui jalur
 * yang sama dengan webhook nyata (verifikasi HMAC), sehingga alurnya ikut teruji.
 */
class SandboxPaymentController extends Controller
{
    public function __construct(private SettingsService $settings) {}

    public function show(string $reference)
    {
        abort_unless($this->settings->get('payment_gateway_mode') === 'sandbox', 404);
        $payment = Payment::query()->where('external_reference', $reference)->with('booking')->firstOrFail();
        $this->authorizeBooking($payment->booking);

        return view('payments.sandbox', compact('payment'));
    }

    public function simulate(Request $request, string $reference, PaymentService $payments)
    {
        abort_unless($this->settings->get('payment_gateway_mode') === 'sandbox', 404);
        $payment = Payment::query()->where('external_reference', $reference)->with('booking')->firstOrFail();
        $this->authorizeBooking($payment->booking);
        $status = $request->input('status') === 'failed' ? 'failed' : 'paid';

        $secret = (string) $this->settings->get('payment_callback_secret');
        if ($secret === '') {
            $secret = Str::random(40);
            $this->settings->set(['payment_callback_secret' => $secret], 'payment');
        }
        $payload = ['external_reference' => $reference, 'status' => $status, 'amount' => (string) $payment->amount];
        $payments->handleCallback($payload, SandboxGatewayAdapter::sign($secret, $reference, $status, (string) $payment->amount));

        return redirect()->route('bookings.show', $payment->booking)->with('success', 'Simulasi callback sandbox: '.$status.'.');
    }
}
