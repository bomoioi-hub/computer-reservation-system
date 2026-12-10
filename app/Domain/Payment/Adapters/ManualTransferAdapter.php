<?php

namespace App\Domain\Payment\Adapters;

use App\Domain\Payment\Contracts\PaymentGateway;
use App\Domain\Support\SettingsService;
use App\Models\Payment;

/** Transfer bank manual: pelanggan mengunggah bukti, Finance memverifikasi. */
class ManualTransferAdapter implements PaymentGateway
{
    public function __construct(private SettingsService $settings) {}

    public function code(): string
    {
        return 'bank_transfer';
    }

    public function label(): string
    {
        return 'Transfer Bank (Verifikasi Manual)';
    }

    public function isSandbox(): bool
    {
        return false;
    }

    public function capturesImmediately(): bool
    {
        return false;
    }

    public function requiresManualVerification(): bool
    {
        return true;
    }

    public function initiate(Payment $payment): array
    {
        return ['external_reference' => null, 'instructions' => [
            'text' => 'Transfer sesuai nominal lalu unggah bukti transfer.',
            'accounts' => (string) $this->settings->get('bank_transfer_accounts'),
            'amount' => $payment->amount,
            'reference' => $payment->reference,
        ]];
    }

    public function verifyCallback(array $payload, ?string $signature): ?string
    {
        return null;
    }

    public function refund(Payment $payment, string $amount): string
    {
        return 'MANUAL-TRF-'.$payment->reference;
    }
}
