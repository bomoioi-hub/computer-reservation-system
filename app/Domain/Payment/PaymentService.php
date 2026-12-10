<?php

namespace App\Domain\Payment;

use App\Domain\Reservation\BookingStateMachine;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Reservation\ReservationService;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Domain\Support\Money;
use App\Domain\Support\NumberGenerator;
use App\Domain\Support\SettingsService;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\PaymentVerification;
use App\Notifications\NotificationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Payment Engine. Menjamin:
 *  - idempotensi (idempotency_key unik per percobaan bayar),
 *  - tidak ada lebih dari satu pembayaran terbuka per booking,
 *  - nominal tidak melebihi sisa tagihan (mencegah pembayaran ganda/lebih bayar),
 *  - callback yang sama diproses sekali saja.
 */
class PaymentService
{
    public function __construct(
        private PaymentGatewayManager $gateways,
        private ReservationService $reservations,
        private BookingStateMachine $states,
        private NumberGenerator $numbers,
        private NotificationService $notifications,
    ) {}

    public function create(Booking $booking, string $method, ?string $amount = null, ?string $idempotencyKey = null): Payment
    {
        $idempotencyKey ??= (string) Str::uuid();
        if ($existing = Payment::query()->where('idempotency_key', $idempotencyKey)->first()) {
            return $existing;
        }
        if (! array_key_exists($method, $this->gateways->enabledMethods())) {
            throw new DomainException('Metode pembayaran tidak diaktifkan.', 'method_disabled');
        }
        $adapter = $this->gateways->for($method);

        $payment = DB::transaction(function () use ($booking, $method, $amount, $idempotencyKey, $adapter) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== BookingStatus::PendingPayment) {
                throw new DomainException('Booking tidak dalam status menunggu pembayaran.', 'not_payable');
            }
            if ($booking->expires_at && $booking->expires_at->isPast()) {
                throw new DomainException('Batas waktu pembayaran booking telah lewat.', 'booking_expired');
            }
            if ($booking->payments()->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_AWAITING_VERIFICATION])->exists()) {
                throw new DomainException('Masih ada pembayaran yang belum selesai untuk booking ini.', 'open_payment_exists', 409);
            }

            $outstanding = $booking->outstanding();
            $amount = $amount === null ? $outstanding : Money::add($amount);
            if (Money::cmp($amount, '0') <= 0 || Money::cmp($amount, $outstanding) > 0) {
                throw new DomainException('Nominal pembayaran harus lebih dari 0 dan tidak melebihi sisa tagihan ('.$outstanding.').', 'invalid_amount');
            }

            $payment = Payment::query()->create([
                'reference' => $this->numbers->make('payment_number_format', 'payments', 'reference'),
                'booking_id' => $booking->id,
                'method' => $method,
                'gateway' => $adapter->code(),
                'amount' => $amount,
                'currency' => $booking->currency,
                'status' => Payment::STATUS_PENDING,
                'idempotency_key' => $idempotencyKey,
                'created_by' => Auth::id(),
            ]);

            $init = $adapter->initiate($payment);
            $payment->update(['external_reference' => $init['external_reference'], 'instructions' => $init['instructions']]);
            $this->transaction($payment, 'initiate', $payment->status, $init);

            if ($adapter->capturesImmediately()) {
                $this->markPaid($payment, $booking, 'Pembayaran '.$adapter->label());
            }

            return $payment;
        });

        AuditLogger::log('payment.created', $payment, [], $payment->only(['reference', 'method', 'amount', 'status']));
        $fresh = $payment->fresh();
        $fresh->wasRecentlyCreated = true;

        return $fresh;
    }

    /** Pelanggan/petugas mengunggah bukti transfer -> menunggu verifikasi Finance. */
    public function submitProof(Payment $payment, UploadedFile $file): Payment
    {
        $path = $file->store('payment-proofs', 'local');

        DB::transaction(function () use ($payment, $path) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);
            if ($payment->status !== Payment::STATUS_PENDING || ! $this->gateways->for($payment->method)->requiresManualVerification()) {
                throw new DomainException('Bukti pembayaran tidak dapat diunggah untuk pembayaran ini.', 'proof_not_allowed');
            }
            $payment->update(['proof_path' => $path, 'status' => Payment::STATUS_AWAITING_VERIFICATION]);
            $this->transaction($payment, 'capture', $payment->status, ['proof' => basename($path)]);
            $this->states->transition($booking, BookingStatus::PaymentVerification, 'Bukti pembayaran diunggah');
        });

        return $payment->fresh();
    }

    public function verify(Payment $payment, bool $approve, ?string $notes = null): Payment
    {
        DB::transaction(function () use ($payment, $approve, $notes) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);
            if ($payment->status !== Payment::STATUS_AWAITING_VERIFICATION) {
                throw new DomainException('Pembayaran ini tidak sedang menunggu verifikasi.', 'not_awaiting_verification');
            }

            PaymentVerification::query()->create([
                'payment_id' => $payment->id, 'verified_by' => Auth::id(),
                'decision' => $approve ? 'approved' : 'rejected', 'notes' => $notes,
            ]);

            if ($approve) {
                $this->markPaid($payment, $booking, 'Pembayaran diverifikasi Finance');
            } else {
                $payment->update(['status' => Payment::STATUS_FAILED]);
                $this->transaction($payment, 'capture', Payment::STATUS_FAILED, ['notes' => $notes]);
                // Kembali menunggu pembayaran dengan batas waktu baru.
                $booking->expires_at = now()->addMinutes(max(1, app(SettingsService::class)->int('booking_expiration_minutes', 60)));
                $this->states->transition($booking, BookingStatus::PendingPayment, 'Bukti pembayaran ditolak: '.($notes ?: '-'));
            }
        });

        AuditLogger::log($approve ? 'payment.verified' : 'payment.rejected', $payment, [], ['notes' => $notes]);

        return $payment->fresh();
    }

    /** Callback gateway (webhook). Aman dipanggil berulang kali (idempoten). */
    public function handleCallback(array $payload, ?string $signature): Payment
    {
        $payment = Payment::query()->where('external_reference', $payload['external_reference'] ?? '')->first();
        if (! $payment) {
            throw new DomainException('Pembayaran tidak ditemukan.', 'payment_not_found', 404);
        }
        $result = $this->gateways->for($payment->method)->verifyCallback($payload, $signature);
        if ($result === null) {
            throw new DomainException('Tanda tangan callback tidak sah.', 'invalid_signature', 401);
        }

        return DB::transaction(function () use ($payment, $payload, $result) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $this->transaction($payment, 'callback', $result, $payload);

            if ($payment->status === Payment::STATUS_PAID || ! $payment->isOpen()) {
                return $payment; // sudah diproses: abaikan callback duplikat
            }
            if ($result === 'paid' && Money::cmp($payload['amount'] ?? '0', $payment->amount) !== 0) {
                throw new DomainException('Nominal callback tidak sesuai.', 'amount_mismatch');
            }

            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);
            if ($result === 'paid') {
                if ($booking->status !== BookingStatus::PendingPayment) {
                    // Booking sudah kedaluwarsa/batal: catat sebagai pembayaran yang perlu dikembalikan.
                    $payment->update(['status' => Payment::STATUS_PAID, 'paid_at' => now()]);
                    $booking->update(['paid_total' => Money::add($booking->paid_total, $payment->amount)]);
                    AuditLogger::log('payment.late_paid', $payment, [], ['booking_status' => $booking->status->value]);

                    return $payment;
                }
                $this->markPaid($payment, $booking, 'Callback gateway: lunas');
            } else {
                $payment->update(['status' => Payment::STATUS_FAILED]);
            }

            return $payment->fresh();
        });
    }

    public function cancelOpenPayments(Booking $booking): void
    {
        $booking->payments()->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_AWAITING_VERIFICATION])
            ->update(['status' => Payment::STATUS_CANCELLED]);
    }

    private function markPaid(Payment $payment, Booking $booking, string $reason): void
    {
        $payment->update(['status' => Payment::STATUS_PAID, 'paid_at' => now()]);
        $this->transaction($payment, 'capture', Payment::STATUS_PAID, ['amount' => $payment->amount]);

        $booking->paid_total = Money::add($booking->paid_total, $payment->amount);
        $booking->save();

        if ($booking->isFullyPaid()) {
            $this->reservations->confirmPaid($booking, $reason);
        } elseif ($booking->status === BookingStatus::PaymentVerification) {
            // Pembayaran parsial: kembali menunggu sisa pembayaran.
            $this->states->transition($booking, BookingStatus::PendingPayment, 'Pembayaran parsial diterima');
        }

        $this->notifications->paymentReceived($payment);
    }

    private function transaction(Payment $payment, string $type, string $status, array $payload = []): void
    {
        PaymentTransaction::query()->create([
            'payment_id' => $payment->id, 'type' => $type, 'amount' => $payment->amount,
            'status' => $status, 'external_reference' => $payment->external_reference, 'payload' => $payload,
        ]);
    }
}
