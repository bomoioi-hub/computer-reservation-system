# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan proyek ini memakai [Semantic Versioning](https://semver.org/lang/id/).

## [1.0.0] — 2026-12-10

### Ditambahkan
- Generic CRS Core: layanan, kategori, lokasi, jadwal tunggal/khusus/berulang, inventori lima ember dengan row-level locking dan UPDATE atomik bersyarat.
- Pricing engine berlapis (harga satuan, diskon/promosi, biaya layanan, pajak) dengan snapshot harga per booking.
- Reservation engine dengan state machine terkontrol, riwayat status, idempotency key, dan kedaluwarsa otomatis via scheduler.
- Payment engine berbasis adapter: tunai, transfer manual + verifikasi Finance, adapter SANDBOX untuk VA/QRIS/payment gateway dengan callback HMAC.
- Ticketing engine: tiket per pax, voucher per booking, QR, PDF, validasi sekali pakai, reissue.
- Pembatalan, reschedule berharga terkunci, dan refund tiga tahap.
- Dynamic branding dan Super Admin Control Center: General/System Settings, enam slot logo dengan sanitasi SVG, warna, tema, font, Module Manager, RBAC granular, perusahaan, cabang, integrasi & token API, security monitoring, audit log, backup.
- Dashboard Super Admin, Operator, Finance, dan Customer dengan data nyata; laporan PDF/XLSX/CSV.
- REST API v1 (Sanctum) untuk autentikasi, layanan, ketersediaan, booking, pembayaran, tiket, pembatalan, reschedule, refund, pelanggan.
- Kontrak Domain Extension (Airline, Hotel, Bus, Train, Travel berstatus Planned) dan fondasi AI Analytics (moving average + backtest MAE/MAPE).
- Installation Wizard dengan penguncian installer.
- 94 pengujian otomatis termasuk uji balapan multi-proses; GitHub Actions; pemindai secret.
- Dokumentasi Bahasa Indonesia: SRS, proses bisnis, arsitektur, ERD, design system, manual instalasi XAMPP, Super Admin, Operator, Finance, Customer, Developer, dan API, dengan screenshot aktual.
