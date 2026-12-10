<?php

namespace App\Domain\Support;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis (kapasitas habis, transisi ilegal, pembayaran ganda, dll).
 * Ditangani oleh handler global: web -> flash error, API -> JSON 422.
 */
class DomainException extends RuntimeException
{
    public function __construct(string $message, public readonly string $errorCode = 'domain_error', public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
