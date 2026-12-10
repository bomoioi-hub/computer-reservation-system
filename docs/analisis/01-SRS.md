# Software Requirements Specification (SRS) — CRS Platform v1.0.0

## 1. Tujuan dan Ruang Lingkup

CRS Platform adalah *Integrated Computer Reservation System* berbasis web yang bersifat generik, modular, dan open source (MIT). Dokumen ini mendefinisikan kebutuhan fungsional dan non-fungsional rilis 1.0.0 dan memisahkan secara tegas antara fitur yang **sudah diimplementasikan dan diuji** dengan fitur yang **masih direncanakan**. Pemisahan ini penting karena sistem reservasi menyentuh uang, kapasitas fisik, dan data pribadi; klaim fitur yang belum benar-benar berjalan akan menyesatkan pengguna.

Pendekatan yang dipakai adalah *Generic CRS Core + Modular Reservation Engine + Domain Extensions*. Inti sistem menangani konsep yang berlaku lintas industri — layanan, jadwal, kapasitas, harga, booking, pembayaran, tiket, pembatalan, reschedule, dan refund — sedangkan kekhasan industri seperti PNR penerbangan atau harga per malam hotel ditempatkan pada modul ekstensi yang memakai inti melalui kontrak (interface). Dengan cara ini, satu tabel atau satu logika tidak dipaksa untuk melayani semua industri.

## 2. Pemangku Kepentingan dan Peran

Sistem menyediakan sebelas peran bawaan: Super Admin, Administrator, Manager, Reservation Officer, Ticketing Officer, Finance Officer, Cashier, Customer Service, Agent, Partner, dan Customer. Super Admin adalah pengendali tertinggi yang lolos semua pemeriksaan izin, sementara peran lain bekerja berdasarkan permission granular berformat `grup.aksi` (misalnya `payments.verify` atau `refunds.execute`). Super Admin dapat membuat peran baru dan menyusun matriks permission tanpa mengubah kode. Pemetaan default setiap peran didefinisikan di `app/Domain/Support/PermissionCatalog.php`.

## 3. Kebutuhan Fungsional yang Diimplementasikan (Rilis 1.0.0)

| Kode | Kebutuhan | Status | Bukti uji |
|---|---|---|---|
| F-01 | Autentikasi, registrasi pelanggan, rate limiting login, penonaktifan sesi user nonaktif | Selesai | `AuthenticationTest` |
| F-02 | RBAC granular, pembatasan data per cabang, proteksi Super Admin terakhir, larangan eskalasi peran | Selesai | `RbacTest` |
| F-03 | Dynamic branding (nama, perusahaan, 6 jenis logo, warna, tema, font, sidebar, halaman login) | Selesai | `BrandingConfigurationTest` |
| F-04 | General & System Settings termasuk SMTP, pembayaran, keamanan, backup, maintenance, registrasi, penomoran dokumen | Selesai | `BrandingConfigurationTest` |
| F-05 | Manajemen layanan, kategori, lokasi, gambar, aturan layanan | Selesai | `CatalogTest` |
| F-06 | Jadwal tunggal, khusus, dan berulang dengan inventori otomatis | Selesai | `CatalogTest` |
| F-07 | Inventori (total, available, held, reserved, used, blocked) dengan row-level locking | Selesai | `InventoryTest`, `ConcurrentBookingTest` |
| F-08 | Pricing engine berlapis dan snapshot harga per booking | Selesai | `PricingTest` |
| F-09 | Reservation engine dengan state machine terkontrol, idempotensi, dan kedaluwarsa otomatis | Selesai | `BookingTest` |
| F-10 | Payment engine berbasis adapter: tunai, transfer manual + verifikasi, VA/QRIS/gateway sandbox dengan callback HMAC | Selesai (VA/QRIS/gateway = sandbox) | `PaymentTest` |
| F-11 | Tiket per pax, voucher per booking, QR, PDF, validasi sekali pakai, reissue | Selesai | `TicketTest` |
| F-12 | Pembatalan, reschedule, refund (request → approve/reject → execute) | Selesai | `CancellationRescheduleRefundTest` |
| F-13 | Manajemen pelanggan, agen + komisi, partner, perusahaan, cabang | Selesai | `RbacTest`, `PaymentTest` |
| F-14 | Dashboard Super Admin, Operator, Finance, Customer dengan data nyata | Selesai | Uji render halaman |
| F-15 | Laporan booking, pembayaran, refund dengan ekspor PDF, XLSX, CSV | Selesai | `SecurityTest` (CSV) |
| F-16 | REST API v1 berversi dengan token Sanctum | Selesai | `ApiTest` |
| F-17 | Audit log, security monitoring, backup database | Selesai | `SecurityTest` |
| F-18 | Installation Wizard dengan penguncian installer | Selesai | `InstallationTest` |
| F-19 | Module Manager (aktif/nonaktif ditegakkan di backend) | Selesai | `RbacTest` |
| F-20 | AI Analytics: demand & revenue forecasting baseline dengan metrik evaluasi; tidak tampil bila data kurang | Fondasi | Halaman analitik |

## 4. Kebutuhan yang Direncanakan (Belum Diimplementasikan)

Modul ekstensi Airline, Hotel, Bus, Train, dan Travel sudah memiliki kontrak dan deskriptor entitas, tetapi berstatus **Planned** dan tidak dapat diaktifkan dari Module Manager. Integrasi GDS (Amadeus, Sabre, Travelport), IATA NDC, Airline API, WhatsApp API, dan Maps API juga berstatus Planned. Adapter VA, QRIS, dan payment gateway yang tersedia adalah **sandbox** (simulasi) dan diberi label jelas di antarmuka; penggunaan produksi memerlukan adapter resmi dari penyedia jasa pembayaran yang mengimplementasikan `PaymentGateway`. Fitur AI lanjutan (occupancy, cancellation prediction, customer segmentation, fraud detection, recommendation) belum aktif dan tidak menampilkan angka apa pun. Tidak ada kode proprietary dari produk komersial yang disalin ke proyek ini.

## 5. Kebutuhan Non-Fungsional

Dari sisi keamanan, sistem menerapkan CSRF protection, escaping output Blade terhadap XSS, query terparameterisasi Eloquent terhadap SQL injection, hashing bcrypt, rate limiting login/API/publik, validasi input di setiap endpoint, sanitasi unggahan SVG berbasis allowlist yang disajikan dengan CSP sandbox, enkripsi nilai rahasia (SMTP password dan secret callback) dengan `APP_KEY`, header keamanan, serta audit log untuk setiap perubahan konfigurasi, hak akses, dan transaksi. Dari sisi integritas transaksi, seluruh mutasi kapasitas dijalankan di dalam transaksi database dengan `SELECT … FOR UPDATE` dan `UPDATE` atomik bersyarat sebagai pengaman kedua sehingga kapasitas tidak pernah negatif; idempotency key diterapkan pada pembuatan booking dan pembayaran; callback pembayaran duplikat diabaikan; penerbitan tiket ganda dicegah oleh kunci baris dan unique index. Dari sisi portabilitas, aplikasi berjalan di Windows XAMPP (PHP 8.3+, MariaDB/MySQL) tanpa build step front-end dan tanpa CDN karena seluruh aset (Bootstrap 5.3.9, Bootstrap Icons, Chart.js, SweetAlert2, html5-qrcode, font) disertakan di `public/vendor`, serta dapat dipindahkan ke VPS Linux atau shared hosting yang memenuhi persyaratan.

## 6. Batasan yang Diketahui

Satu siklus refund per booking dieksekusi penuh sebelum status menjadi Refunded (refund parsial bertahap belum didukung). Reschedule memakai kebijakan harga terkunci sesuai snapshot; perbedaan harga antarjadwal tidak ditagihkan, hanya biaya reschedule yang dapat dikonfigurasi. Bahasa antarmuka adalah Bahasa Indonesia; pengaturan *Language* saat ini hanya memengaruhi atribut `lang` halaman. Uji konkurensi membutuhkan MySQL/MariaDB dan otomatis dilewati pada SQLite.
