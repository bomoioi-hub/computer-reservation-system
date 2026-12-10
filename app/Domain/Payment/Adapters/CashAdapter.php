<?php

namespace App\Domain\Payment\Adapters;

use App\Domain\Payment\Contracts\PaymentGateway;
use App\Models\Payment;

/** Pembayaran tunai di kasir: langsung lunas, dicatat oleh petugas. */
class CashAdapter implements PaymentGateway
{
    public function code(): string
    {
        return 'cash';
    }

    public function label(): string
    {
        return 'Tunai (Kasir)';
    }

    public function isSandbox(): bool
    {
        return false;
    }

    public function capturesImmediately(): bool
    {
        return true;
    }

    public function requiresManualVerification(): bool
    {
        return false;
    }

    public function initiate(Payment $payment): array
    {
        return ['external_reference' => null, 'instructions' => ['text' => 'Pembayaran tunai diterima oleh kasir.']];
    }

    public function verifyCallback(array $payload, ?string $signature): ?string
    {
        return null; // tidak ada callback untuk tunai
    }

    public function refund(Payment $payment, string $amount): string
    {
        return 'CASH-REFUND-'.$payment->reference;
    }
}
