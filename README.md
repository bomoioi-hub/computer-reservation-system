# CRS Platform — Integrated Computer Reservation System

[![CI](https://github.com/bomoioi-hub/computer-reservation-system/actions/workflows/ci.yml/badge.svg)](https://github.com/bomoioi-hub/computer-reservation-system/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20)

CRS Platform adalah sistem reservasi terintegrasi berbasis web yang **generik, modular, dan open source**. Inti sistem menangani layanan, jadwal, kapasitas, harga, booking, pembayaran, tiket, pembatalan, reschedule, refund, dan pelaporan untuk berbagai jenis usaha, sementara kebutuhan khas industri (penerbangan, hotel, bus, kereta, paket wisata) dibangun sebagai *domain extension* di atas kontrak yang sudah disediakan. Nama aplikasi, logo, warna, dan identitas perusahaan sepenuhnya diatur oleh Super Admin dari antarmuka, tanpa mengubah kode. Aplikasi dirancang agar mudah dipasang di **Windows + XAMPP** dan dapat dipindahkan ke VPS Linux atau shared hosting.

![Dashboard](docs/screenshots/03-dashboard-superadmin.png)

## Fitur Utama (v1.0.0)

Generic CRS Core mencakup katalog layanan, jadwal tunggal/khusus/berulang, inventori lima ember (available, held, reserved, used, blocked) dengan **row-level locking** dan UPDATE atomik sehingga tidak pernah terjadi *double booking* atau kapasitas negatif, pricing engine berlapis dengan **snapshot harga** per booking, serta reservation engine dengan **state machine** terkontrol, idempotensi, dan kedaluwarsa otomatis. Payment engine berbasis **adapter** mendukung tunai, transfer bank dengan verifikasi Finance, dan adapter **SANDBOX** berlabel jelas untuk Virtual Account, QRIS, dan payment gateway dengan callback HMAC. Ticketing engine menerbitkan tiket per pax atau voucher per booking dengan QR dan PDF, validasi sekali pakai, dan reissue. Pembatalan, reschedule berharga terkunci, dan refund tiga tahap tersedia lengkap. Super Admin Control Center menyediakan dynamic branding (enam slot logo, warna, tema terang/gelap, font, halaman login), General & System Settings, RBAC granular dengan sebelas peran bawaan, pembatasan data per cabang, Module Manager yang ditegakkan di backend, integrasi & token API, security monitoring, audit log, dan backup. Tersedia dashboard Super Admin, Operator, Finance, dan Customer dengan data nyata, laporan PDF/Excel/CSV, **REST API v1** berversi, Installation Wizard, serta fondasi AI Analytics yang hanya menampilkan prakiraan bila data historis cukup.

Status jujur: modul **Airline, Hotel, Bus, Train, Travel** dan integrasi **GDS, NDC, Airline API, WhatsApp, Maps** berstatus *Planned* (kontrak dan rancangan tersedia, implementasi belum). Adapter VA/QRIS/payment gateway bawaan adalah **simulasi** dan tidak boleh dipakai untuk transaksi nyata. Rincian ada di [SRS](docs/analisis/01-SRS.md).

## Instalasi Cepat (Windows + XAMPP)

```bat
cd C:\xampp\htdocs
git clone https://github.com/bomoioi-hub/computer-reservation-system.git integrated-crs
cd integrated-crs
composer install --no-dev --optimize-autoloader
copy .env.example .env
php artisan key:generate
```

Nyalakan Apache dan MySQL di XAMPP Control Panel, buka `http://localhost/integrated-crs/public`, lalu ikuti **Installation Wizard** (pemeriksaan persyaratan, koneksi database, migrasi, pembuatan Super Admin, nama aplikasi, perusahaan, dan logo). Panduan lengkap termasuk penjadwal Windows Task Scheduler ada di [Manual Instalasi XAMPP](docs/manual/01-instalasi-xampp.md).

Persyaratan: PHP 8.3+, MySQL 8 atau MariaDB 10.6+, Composer 2, ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `curl`. Tidak membutuhkan Node.js maupun koneksi CDN karena seluruh aset front-end disertakan.

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [SRS](docs/analisis/01-SRS.md) | Ruang lingkup, kebutuhan fungsional/non-fungsional, status implementasi |
| [Proses Bisnis](docs/analisis/02-proses-bisnis.md) | Siklus reservasi, state machine, siklus kapasitas |
| [Arsitektur](docs/analisis/03-arsitektur.md) | Lapisan aplikasi, komponen domain, pola ekstensi |
| [ERD](docs/analisis/04-ERD.md) | Diagram relasi 35 tabel aplikasi |
| [Design System](docs/analisis/05-design-system.md) | Prinsip tampilan dan komponen UI |
| [Manual Instalasi XAMPP](docs/manual/01-instalasi-xampp.md) | Instalasi langkah demi langkah |
| [Manual Super Admin](docs/manual/02-super-admin.md) | Branding, user, role, modul, konfigurasi |
| [Manual Operator](docs/manual/03-operator.md) | Reservasi, pembayaran, tiket, pembatalan |
| [Manual Finance](docs/manual/04-finance.md) | Verifikasi pembayaran, refund, laporan |
| [Manual Customer](docs/manual/05-customer.md) | Pemesanan dan penggunaan tiket |
| [Developer Manual](docs/developer/README.md) | Struktur kode, extension, adapter, testing, deployment |
| [API v1](docs/developer/api.md) | Referensi endpoint REST |

## Pengujian

```bash
php artisan test                         # SQLite in-memory
DB_CONNECTION=mysql DB_DATABASE=crs_test php artisan test   # termasuk uji balapan multi-proses
```

Suite berisi 94 pengujian otomatis, termasuk skenario dua pelanggan yang memesan kapasitas terakhir secara bersamaan dari proses OS terpisah. GitHub Actions menjalankan cek sintaks, Pint, pengujian pada PHP 8.3 dan 8.4 dengan MySQL 8, verifikasi build, `composer audit`, dan pemindaian secret.

## Kontribusi dan Keamanan

Kontribusi sangat diterima; baca [CONTRIBUTING.md](CONTRIBUTING.md) dan [Kode Etik](CODE_OF_CONDUCT.md). Laporkan kerentanan secara privat sesuai [SECURITY.md](SECURITY.md). Sebelum push, aktifkan pemindai secret lokal dengan `git config core.hooksPath .githooks`.

## Lisensi

Dirilis di bawah [Lisensi MIT](LICENSE): kode boleh dipakai, dimodifikasi, dan didistribusikan ulang, termasuk untuk keperluan komersial, dengan syarat pemberitahuan hak cipta dan lisensi dipertahankan. Komponen pihak ketiga dan lisensinya tercantum di [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md). Proyek ini tidak menyalin kode proprietary dari Amadeus, Sabre, Travelport, atau produk komersial lainnya.
