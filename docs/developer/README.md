# Developer Manual

Dokumen ini ditujukan bagi pengembang yang ingin memahami, memperluas, menguji, atau berkontribusi pada CRS Platform. Bacalah terlebih dahulu dokumen analisis di `docs/analisis` (SRS, proses bisnis, arsitektur, ERD, design system) karena manual ini merujuk pada konsep di sana.

## Struktur Kode

| Lokasi | Isi |
|---|---|
| `app/Domain/Reservation` | `BookingStatus` (enum + transisi sah), `BookingStateMachine`, `ReservationService` |
| `app/Domain/Inventory` | `InventoryService` (penguncian baris & mutasi atomik), `ScheduleService` (jadwal tunggal/berulang) |
| `app/Domain/Pricing` | `PricingEngine` dan `PriceQuote` (snapshot) |
| `app/Domain/Payment` | Kontrak `PaymentGateway`, adapter `Cash`, `ManualTransfer`, `SandboxGateway`, `PaymentGatewayManager`, `PaymentService` |
| `app/Domain/Ticketing` | `TicketService` (tiket, voucher, QR, validasi, reissue) |
| `app/Domain/Refund` | `CancellationService`, `RescheduleService`, `RefundService` |
| `app/Domain/Extensions` | Kontrak `DomainExtension`, `InventoryResolver`, `DocumentIssuer`, registri, dan deskriptor ekstensi Planned |
| `app/Domain/Analytics` | `DemandForecaster` (baseline + backtest) |
| `app/Domain/Support` | `SettingsService`, `AuditLogger`, `NumberGenerator`, `Money`, `PermissionCatalog`, `DomainException` |
| `app/Http/Controllers` | Controller web; `Admin/*` untuk Control Center dan katalog; `Api/V1/*` untuk REST API |
| `app/Http/Middleware` | `EnsureInstalled`, `InstallerLocked`, `MaintenanceMode`, `EnsureUserIsActive`, `ModuleEnabled`, `SecurityHeaders` |
| `resources/views` | Blade + Bootstrap 5 tanpa build step; komponen di `components/` |
| `public/vendor` | Aset pihak ketiga yang disertakan (lihat `THIRD_PARTY_NOTICES.md`) |
| `config/crs.php` | Registri extension, adapter pembayaran, status integrasi, batas unggahan |

## Menyiapkan Lingkungan Pengembangan

```bash
git clone https://github.com/bomoioi-hub/computer-reservation-system.git
cd computer-reservation-system
composer install
cp .env.example .env && php artisan key:generate
# isi DB_* di .env lalu:
php artisan migrate --seed
php artisan db:seed --class=DemoDataSeeder   # opsional: data fiktif 12 minggu + jadwal 14 hari ke depan
echo "CRS_FORCE_INSTALLED=true" >> .env       # lewati wizard di mesin pengembang
php artisan serve
```

Data contoh membuat akun demo untuk setiap peran dengan password `password` (misalnya `admin@crs.test`, `reservasi@crs.test`, `finance@crs.test`, `ticketing@crs.test`, `customer@crs.test`). Akun Super Admin tidak dibuat oleh seeder; buat melalui wizard atau `php artisan tinker`. Jangan pernah memakai data contoh di produksi.

## Aturan Inti yang Wajib Dijaga

Semua perubahan status booking harus melalui `BookingStateMachine::transition()`. Semua mutasi kapasitas harus melalui `InventoryService` di dalam `DB::transaction` setelah `lock()`; bila mengunci lebih dari satu inventori, kunci berurutan berdasarkan `schedule_id` untuk mencegah *deadlock*. Nilai uang dihitung memakai `App\Domain\Support\Money` (aritmetika sen, bebas galat *floating point*, tanpa bcmath). Pelanggaran aturan bisnis dilempar sebagai `DomainException` yang otomatis menjadi pesan *flash* di web atau JSON `{"error": {"code", "message"}}` di API. Jangan menghapus transaksi keuangan; ubah statusnya. Setiap rute baru wajib memiliki middleware `can:<permission>` dan, bila datanya terkait booking, memanggil `authorizeBooking()` agar cakupan data cabang/pelanggan/agen berlaku.

## Menambah Permission atau Peran

Tambahkan entri pada `PermissionCatalog::PERMISSIONS` dan, bila perlu, pada `defaultsFor()`. Jalankan `php artisan db:seed --class=RolePermissionSeeder`; seeder menambahkan permission baru tanpa menimpa kustomisasi peran yang sudah dibuat Super Admin.

## Menambah Payment Gateway Nyata

Buat kelas yang mengimplementasikan `App\Domain\Payment\Contracts\PaymentGateway`. Metode `initiate()` memanggil API penyedia dan mengembalikan `external_reference` beserta instruksi (nomor VA, string QR, atau URL redirect); `verifyCallback()` memverifikasi tanda tangan webhook dan mengembalikan `paid`, `failed`, atau `null` bila tidak sah; `refund()` mengeksekusi pengembalian dana. Daftarkan kelas tersebut di `config/crs.php`, misalnya `'payment' => ['adapters' => ['qris' => App\Payments\XenditQrisAdapter::class]]`. Simpan kredensial melalui System Settings (kunci di `SettingsService::ENCRYPTED_KEYS` dienkripsi otomatis), bukan di kode. Ubah status integrasi di `config/crs.php` menjadi aktif hanya setelah adapter diuji terhadap sandbox resmi penyedia.

## Membangun Domain Extension

Sebuah extension, misalnya Airline, terdiri dari kelas yang mengimplementasikan `DomainExtension` dengan `status()` bernilai `installed`, migrasi tabel khusus (`airlines`, `airports`, `aircraft_seats`, `pnrs`, `e_tickets`, `flight_coupons`, dan seterusnya) yang dikembalikan oleh `migrationPath()`, serta `boot()` yang mendaftarkan rute dan menu. Rute penerbangan dipetakan ke `services`, jadwal penerbangan ke `schedules` + `inventories` sehingga kapasitas agregat tetap dijaga mesin inti. Kursi spesifik dikelola oleh implementasi `InventoryResolver` yang mengunci baris kursi di dalam transaksi yang sama dengan `ReservationService`. PNR, e-ticket, dan flight coupon diterbitkan oleh implementasi `DocumentIssuer` setelah `TicketService` menyatakan booking terkonfirmasi dan lunas; ketiganya disimpan terpisah sesuai praktik industri penerbangan. Adapter GDS/NDC ditempatkan di dalam extension dan tidak boleh menyalin kode proprietary. Daftarkan kelas di `config/crs.php` → `extensions`, jalankan `ModuleSeeder`, lalu aktifkan dari Module Manager.

## Pengujian

```bash
php artisan test                                   # SQLite in-memory (cepat); uji konkurensi dilewati
DB_CONNECTION=mysql DB_DATABASE=crs_test DB_USERNAME=... DB_PASSWORD=... php artisan test   # suite lengkap
./vendor/bin/pint --test                           # gaya kode
```

Suite berisi 94 pengujian yang mencakup autentikasi, RBAC, branding & konfigurasi, katalog & jadwal, inventori, harga, booking, pembayaran, tiket, pembatalan/reschedule/refund, API, keamanan, instalasi, dan konkurensi. `ConcurrentBookingTest` menjalankan beberapa **proses OS terpisah** (`tests/Support/concurrent_book.php`) yang memesan pada milidetik yang sama untuk membuktikan tidak terjadi *overbooking* atau kapasitas negatif; uji ini memerlukan MySQL/MariaDB. Jangan menonaktifkan atau melewati pengujian untuk menyembunyikan kegagalan.

## Deployment

Untuk produksi, set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` (HTTPS), lalu jalankan `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`, dan `php artisan view:cache`. Pasang scheduler (cron atau Task Scheduler) dan, bila email diaktifkan, pastikan `schedule:run` berjalan karena ia juga memproses antrean. Lindungi folder `storage/app/private` (bukti pembayaran dan backup) dari akses web; folder ini memang berada di luar `public`.

## Alur Kontribusi

Lihat `CONTRIBUTING.md`. Ringkasnya: buat *issue*, buat cabang `feature/<nama>` dari `develop`, sertakan pengujian, pastikan `php artisan test`, `pint --test`, dan `scripts/check-secrets.sh` lolos, lalu ajukan *pull request* ke `develop`. Rilis stabil digabung ke `main` dan diberi tag versi semantik.

## Referensi API

Lihat [api.md](api.md).
