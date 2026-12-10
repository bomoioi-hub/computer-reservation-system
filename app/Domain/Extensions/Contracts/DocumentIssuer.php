<?php

namespace App\Domain\Extensions\Contracts;

use App\Models\Booking;

/**
 * Opsional: penerbit dokumen khusus industri (PNR + e-ticket + flight coupon untuk Airline,
 * confirmation voucher untuk Hotel, boarding pass untuk Bus/Kereta). Dipanggil setelah
 * TicketService inti menyatakan booking boleh diterbitkan (terkonfirmasi & lunas).
 */
interface DocumentIssuer
{
    /** @return array<string,mixed> ringkasan dokumen yang diterbitkan */
    public function issue(Booking $booking): array;

    public function void(Booking $booking): void;
}
