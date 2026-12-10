# System Architecture

## Lapisan Aplikasi

CRS Platform dibangun di atas Laravel 13 dengan pola MVC yang diperkuat lapisan domain. Controller (`app/Http/Controllers`) hanya bertugas memvalidasi input, memeriksa otorisasi, dan memanggil layanan domain; seluruh aturan bisnis berada di `app/Domain`. Pemisahan ini membuat antarmuka web dan REST API memakai logika yang persis sama, sehingga aturan seperti "tiket hanya terbit setelah lunas" tidak mungkin berbeda antara kedua kanal.

```mermaid
flowchart TB
    subgraph Presentasi
        W[Web Blade + Bootstrap 5]:::p
        API[REST API v1 · Sanctum]:::p
    end
    subgraph HTTP
        MW[Middleware: EnsureInstalled · Maintenance · Active · can:permission · module:kode · throttle]
        C[Controllers · Form validation]
    end
    subgraph Domain[app/Domain — Generic CRS Core]
        RS[ReservationService] --- SM[BookingStateMachine]
        INV[InventoryService · ScheduleService]
        PR[PricingEngine → PriceQuote snapshot]
        PAY[PaymentService] --- GM[PaymentGatewayManager] --- AD[(Adapter: Cash · ManualTransfer · Sandbox)]
        TK[TicketService · QR · PDF]
        RF[CancellationService · RescheduleService · RefundService]
        SUP[SettingsService · AuditLogger · NumberGenerator · Money]
    end
    subgraph Ext[Domain Extensions]
        DE[DomainExtension · InventoryResolver · DocumentIssuer]
        X1[Airline · Hotel · Bus · Train · Travel — Planned]
    end
    DB[(MySQL / MariaDB)]
    Q[[Queue · Scheduler]]
    W --> MW --> C --> Domain
    API --> MW
    Domain --> DB
    Ext -. memakai kontrak .-> Domain
    Q --> RS
    classDef p fill:#eef2ff,stroke:#4f46e5
```

## Komponen Inti

`ReservationService` membuat booking dalam satu transaksi: mengunci inventori setiap jadwal berurutan berdasarkan ID, menghitung harga, menyimpan snapshot harga, memegang kapasitas, lalu memindahkan status Draft ke PendingPayment dengan batas waktu pembayaran. `InventoryService` adalah satu-satunya pintu mutasi kapasitas; metodenya menolak dipanggil di luar transaksi database dan menggunakan `UPDATE … WHERE (total − held − reserved − used − blocked) >= qty` sebagai pengaman kedua setelah `SELECT … FOR UPDATE`. `PricingEngine` menghitung harga secara deterministik dalam lima lapisan (harga dasar, penyesuaian harga satuan, diskon/promosi, biaya layanan, pajak) dan menghasilkan `PriceQuote` yang disimpan utuh. `PaymentService` mengelola idempotensi, pencegahan pembayaran ganda, verifikasi manual, dan callback; ia tidak mengetahui gateway apa pun selain melalui kontrak `PaymentGateway`. `TicketService` menerbitkan tiket per pax atau voucher per item, memvalidasi QR sekali pakai, dan menerbitkan ulang tiket dengan menaikkan nomor generasi.

## Pola Extensibility

Ada dua titik perluasan utama. Pertama, adapter pembayaran: gateway baru cukup mengimplementasikan `App\Domain\Payment\Contracts\PaymentGateway` dan didaftarkan di `config/crs.php` pada kunci `payment.adapters`. Kedua, domain extension: modul industri mengimplementasikan `DomainExtension` dan opsional `InventoryResolver` (untuk kursi/kamar spesifik) serta `DocumentIssuer` (untuk PNR, e-ticket, flight coupon, boarding pass). Extension memiliki tabel sendiri dan memetakan entitasnya ke inti — entitas yang dijual menjadi `services`, keberangkatan/malam menjadi `schedules` dengan `inventories` — sehingga kapasitas agregat tetap dijaga oleh mesin inti. Extension hanya di-*boot* bila statusnya `installed` dan diaktifkan Super Admin.

## Proses Latar Belakang

Laravel Scheduler menjalankan `crs:expire-bookings` setiap menit untuk mengedaluwarsakan booking yang melewati batas bayar dan mengembalikan kapasitasnya, `crs:backup` setiap hari pukul 01.30, serta pekerja antrean untuk pengiriman email. Di Windows XAMPP, scheduler dipicu melalui Task Scheduler (lihat Manual Instalasi).

## Keamanan Berlapis

Otorisasi ditegakkan di backend pada tiga tingkat: middleware `can:<permission>` di setiap rute, middleware `module:<kode>` untuk modul yang dapat dinonaktifkan, dan cakupan data (`Booking::visibleTo`) yang membatasi pelanggan pada booking miliknya, agen pada booking agennya, dan staf bercabang pada cabangnya. Menyembunyikan menu hanya bersifat kosmetik; akses langsung ke URL tetap ditolak dengan HTTP 403 atau 404.
