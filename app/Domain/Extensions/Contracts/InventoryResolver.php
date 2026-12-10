<?php

namespace App\Domain\Extensions\Contracts;

use App\Models\BookingItem;

/**
 * Opsional: extension yang mengelola unit spesifik (kursi pesawat/bus/kereta, nomor kamar)
 * menerapkan kontrak ini. Kapasitas agregat tetap dijaga InventoryService inti; resolver
 * hanya memilih/mengunci unit spesifik di tabel extension di dalam transaksi yang sama.
 */
interface InventoryResolver
{
    /** @return list<string> kode unit yang tersedia untuk jadwal tertentu */
    public function availableUnits(int $scheduleId): array;

    /** Kunci unit spesifik untuk item booking. Wajib dipanggil di dalam DB::transaction. */
    public function assignUnits(BookingItem $item, array $unitCodes): void;

    public function releaseUnits(BookingItem $item): void;
}
