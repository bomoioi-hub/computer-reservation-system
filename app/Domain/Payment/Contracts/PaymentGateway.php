<?php

namespace App\Domain\Payment\Contracts;

use App\Models\Payment;

/**
 * Kontrak adapter pembayaran. Gateway baru cukup mengimplementasikan interface ini
 * dan didaftarkan di config/crs.php -> payment.adapters tanpa mengubah Reservation Engine.
 */
interface PaymentGateway
{
    /** Kode unik adapter, mis. "manual_transfer". */
    public function code(): string;

    public function label(): string;

    /** true jika adapter hanya simulasi (sandbox/mock) — wajib ditampilkan jelas di UI. */
    public function isSandbox(): bool;

    /** Apakah pembayaran langsung lunas saat dibuat (mis. tunai di kasir). */
    public function capturesImmediately(): bool;

    /** Apakah pembayaran butuh verifikasi manual oleh Finance (mis. bukti transfer). */
    public function requiresManualVerification(): bool;

    /**
     * Inisiasi pembayaran: kembalikan instruksi untuk pelanggan (nomor VA, payload QR, URL redirect, dll).
     *
     * @return array{external_reference:?string, instructions:array}
     */
    public function initiate(Payment $payment): array;

    /**
     * Verifikasi callback/webhook. Kembalikan status final ('paid'|'failed') atau null jika tanda tangan tidak sah.
     */
    public function verifyCallback(array $payload, ?string $signature): ?string;

    /** Eksekusi refund ke saluran asal. Kembalikan referensi eksekusi. */
    public function refund(Payment $payment, string $amount): string;
}
