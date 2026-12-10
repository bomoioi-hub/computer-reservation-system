<?php

namespace App\Domain\Inventory;

use App\Domain\Support\DomainException;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Schedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Mesin inventori kapasitas.
 *
 * Seluruh mutasi:
 *  1. dijalankan di dalam transaksi database,
 *  2. mengunci baris inventori (SELECT ... FOR UPDATE) sebelum membaca sisa kapasitas,
 *  3. memakai UPDATE atomik bersyarat sebagai pengaman kedua agar kapasitas tidak pernah negatif,
 *  4. dicatat di inventory_transactions.
 */
class InventoryService
{
    public function createForSchedule(Schedule $schedule): Inventory
    {
        return Inventory::query()->firstOrCreate(
            ['schedule_id' => $schedule->id],
            ['total_capacity' => $schedule->capacity]
        );
    }

    /** Kunci baris inventori. Harus dipanggil di dalam DB::transaction. */
    public function lock(int $scheduleId): Inventory
    {
        $this->assertInTransaction();
        $inventory = Inventory::query()->where('schedule_id', $scheduleId)->lockForUpdate()->first();

        if (! $inventory) {
            throw new DomainException('Inventori untuk jadwal ini belum tersedia.', 'inventory_missing');
        }

        return $inventory;
    }

    /** Pegang kapasitas sementara (status booking belum dibayar). */
    public function hold(Inventory $inventory, int $qty, ?int $bookingId = null): void
    {
        $this->guardQty($qty);
        if ($inventory->available() < $qty) {
            throw new DomainException(
                "Kapasitas tidak mencukupi. Tersisa {$inventory->available()} dari {$qty} yang diminta.",
                'insufficient_capacity', 409
            );
        }

        $affected = DB::table('inventories')
            ->where('id', $inventory->id)
            ->whereRaw('(total_capacity - held_capacity - reserved_capacity - used_capacity - blocked_capacity) >= ?', [$qty])
            ->update(['held_capacity' => DB::raw('held_capacity + '.(int) $qty), 'version' => DB::raw('version + 1'), 'updated_at' => now()]);

        if ($affected !== 1) {
            throw new DomainException('Kapasitas baru saja habis dipesan pengguna lain.', 'insufficient_capacity', 409);
        }

        $this->record($inventory, 'hold', $qty, $bookingId);
    }

    public function releaseHold(Inventory $inventory, int $qty, ?int $bookingId = null, string $notes = ''): void
    {
        $this->move($inventory, 'held_capacity', null, $qty, 'release_hold', $bookingId, $notes);
    }

    /** held -> reserved (pembayaran terkonfirmasi). */
    public function confirm(Inventory $inventory, int $qty, ?int $bookingId = null): void
    {
        $this->move($inventory, 'held_capacity', 'reserved_capacity', $qty, 'confirm', $bookingId);
    }

    public function releaseReserved(Inventory $inventory, int $qty, ?int $bookingId = null, string $notes = ''): void
    {
        $this->move($inventory, 'reserved_capacity', null, $qty, 'release_reserved', $bookingId, $notes);
    }

    /** Pegang langsung sebagai reserved (dipakai saat reschedule booking yang sudah terkonfirmasi). */
    public function reserveDirect(Inventory $inventory, int $qty, ?int $bookingId = null): void
    {
        $this->hold($inventory, $qty, $bookingId);
        $inventory->refresh();
        $this->confirm($inventory, $qty, $bookingId);
    }

    /** reserved -> used (check-in). */
    public function markUsed(Inventory $inventory, int $qty, ?int $bookingId = null): void
    {
        $this->move($inventory, 'reserved_capacity', 'used_capacity', $qty, 'use', $bookingId);
    }

    public function block(Inventory $inventory, int $qty, string $notes = ''): void
    {
        $this->guardQty($qty);
        if ($inventory->available() < $qty) {
            throw new DomainException('Kapasitas yang tersedia tidak cukup untuk diblokir.', 'insufficient_capacity');
        }
        $inventory->increment('blocked_capacity', $qty);
        $this->record($inventory, 'block', $qty, null, $notes);
    }

    public function unblock(Inventory $inventory, int $qty, string $notes = ''): void
    {
        $this->move($inventory, 'blocked_capacity', null, $qty, 'unblock', null, $notes);
    }

    /** Ubah total kapasitas; tidak boleh lebih kecil dari kapasitas yang sudah terpakai. */
    public function adjustTotal(Inventory $inventory, int $newTotal, string $notes = ''): void
    {
        $committed = $inventory->held_capacity + $inventory->reserved_capacity + $inventory->used_capacity + $inventory->blocked_capacity;
        if ($newTotal < $committed) {
            throw new DomainException("Total kapasitas tidak boleh kurang dari kapasitas terpakai ({$committed}).", 'invalid_capacity');
        }
        $delta = $newTotal - $inventory->total_capacity;
        $inventory->update(['total_capacity' => $newTotal, 'version' => $inventory->version + 1]);
        $inventory->schedule()->update(['capacity' => $newTotal]);
        $this->record($inventory, 'adjust', $delta, null, $notes);
    }

    private function move(Inventory $inventory, string $from, ?string $to, int $qty, string $type, ?int $bookingId, string $notes = ''): void
    {
        $this->guardQty($qty);
        $updates = [$from => DB::raw("{$from} - ".(int) $qty), 'version' => DB::raw('version + 1'), 'updated_at' => now()];
        if ($to) {
            $updates[$to] = DB::raw("{$to} + ".(int) $qty);
        }

        $affected = DB::table('inventories')->where('id', $inventory->id)->where($from, '>=', $qty)->update($updates);
        if ($affected !== 1) {
            throw new DomainException("Mutasi inventori ({$type}) tidak valid: saldo {$from} tidak mencukupi.", 'inventory_integrity');
        }

        $this->record($inventory, $type, $qty, $bookingId, $notes);
    }

    private function record(Inventory $inventory, string $type, int $qty, ?int $bookingId, string $notes = ''): void
    {
        $inventory->refresh();
        InventoryTransaction::query()->create([
            'inventory_id' => $inventory->id,
            'booking_id' => $bookingId,
            'type' => $type,
            'quantity' => $qty,
            'snapshot' => $inventory->snapshot(),
            'user_id' => Auth::id(),
            'notes' => $notes ?: null,
        ]);
    }

    private function guardQty(int $qty): void
    {
        if ($qty < 1) {
            throw new DomainException('Jumlah harus minimal 1.', 'invalid_quantity');
        }
    }

    private function assertInTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException('Operasi inventori wajib dijalankan di dalam transaksi database.');
        }
    }
}
