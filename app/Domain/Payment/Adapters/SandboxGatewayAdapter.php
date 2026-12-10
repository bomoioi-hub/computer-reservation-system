<?php

namespace App\Domain\Payment\Adapters;

use App\Domain\Payment\Contracts\PaymentGateway;
use App\Domain\Support\SettingsService;
use App\Models\Payment;
use Illuminate\Support\Str;

/**
 * ADAPTER SANDBOX (SIMULASI) untuk Virtual Account, QRIS, dan Payment Gateway.
 *
 * Tidak terhubung ke bank/PJP mana pun. Dipakai untuk pengembangan dan pengujian alur callback.
 * Callback disimulasikan melalui endpoint /api/v1/payments/callback/{gateway} dengan tanda tangan
 * HMAC-SHA256 memakai `payment_callback_secret`. Ganti dengan adapter resmi (Midtrans, Xendit, dll)
 * yang mengimplementasikan PaymentGateway sebelum dipakai produksi.
 */
class SandboxGatewayAdapter implements PaymentGateway
{
    public function __construct(private SettingsService $settings, private string $method = 'payment_gateway') {}

    public function code(): string
    {
        return 'sandbox_'.$this->method;
    }

    public function label(): string
    {
        return match ($this->method) {
            'virtual_account' => 'Virtual Account (SANDBOX)',
            'qris' => 'QRIS (SANDBOX)',
            default => 'Payment Gateway (SANDBOX)',
        };
    }

    public function isSandbox(): bool
    {
        return true;
    }

    public function capturesImmediately(): bool
    {
        return false;
    }

    public function requiresManualVerification(): bool
    {
        return false;
    }

    public function initiate(Payment $payment): array
    {
        $ext = 'SBX-'.strtoupper(Str::random(12));
        $instructions = match ($this->method) {
            'virtual_account' => ['va_number' => '8808'.str_pad((string) $payment->id, 12, '0', STR_PAD_LEFT), 'bank' => 'SANDBOX BANK'],
            'qris' => ['qr_string' => '00020101021226SANDBOX'.$ext.'5303360540'.$payment->amount.'6304SBX0'],
            default => ['redirect_url' => url('/sandbox/pay/'.$ext)],
        };

        return ['external_reference' => $ext, 'instructions' => $instructions + [
            'sandbox' => true,
            'note' => 'SIMULASI — tidak ada dana nyata yang berpindah.',
        ]];
    }

    public function verifyCallback(array $payload, ?string $signature): ?string
    {
        $secret = (string) $this->settings->get('payment_callback_secret');
        if ($secret === '' || $signature === null) {
            return null;
        }
        $expected = hash_hmac('sha256', ($payload['external_reference'] ?? '').'|'.($payload['status'] ?? '').'|'.($payload['amount'] ?? ''), $secret);
        if (! hash_equals($expected, $signature)) {
            return null;
        }

        return ($payload['status'] ?? '') === 'paid' ? 'paid' : 'failed';
    }

    public static function sign(string $secret, string $externalRef, string $status, string $amount): string
    {
        return hash_hmac('sha256', "{$externalRef}|{$status}|{$amount}", $secret);
    }

    public function refund(Payment $payment, string $amount): string
    {
        return 'SBX-REFUND-'.strtoupper(Str::random(10));
    }
}
