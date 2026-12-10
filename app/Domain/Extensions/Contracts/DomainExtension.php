<?php

namespace App\Domain\Extensions\Contracts;

/**
 * Kontrak modul industri (Airline, Hotel, Bus, Train, Travel, ...).
 *
 * Extension TIDAK mengubah tabel inti. Ia menyimpan data khususnya di tabel sendiri
 * (prefix kode modul, mis. airline_*) dan memetakan entitasnya ke Generic CRS Core:
 *  - entitas yang dijual  -> services (+ service_categories)
 *  - keberangkatan/malam  -> schedules (+ inventories)
 *  - kursi/kamar spesifik -> InventoryResolver milik extension (opsional)
 *  - dokumen industri     -> DocumentIssuer milik extension (mis. PNR, e-ticket, flight coupon)
 */
interface DomainExtension
{
    /** Kode unik, sama dengan modules.code (mis. "ext-airline"). */
    public function code(): string;

    public function name(): string;

    public function description(): string;

    /** 'installed' | 'planned' | 'not_installed'. Hanya 'installed' yang boleh diaktifkan. */
    public function status(): string;

    /** Daftar entitas/tabel yang direncanakan, untuk dokumentasi & tampilan Planned. */
    public function plannedEntities(): array;

    /** Path migrasi khusus extension (dipanggil hanya bila status installed). */
    public function migrationPath(): ?string;

    /** Daftarkan route/menu/listener extension. Tidak dipanggil bila belum terpasang. */
    public function boot(): void;
}
