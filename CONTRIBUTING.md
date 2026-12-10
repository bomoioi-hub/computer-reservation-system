# Panduan Kontribusi

Terima kasih telah tertarik berkontribusi pada CRS Platform. Proyek ini terbuka bagi siapa pun yang ingin memperbaiki bug, menambah fitur, memperbaiki dokumentasi, atau membangun domain extension.

## Sebelum Mulai

Cari *issue* yang sudah ada atau buat *issue* baru untuk menjelaskan bug atau usulan fitur. Untuk perubahan besar seperti domain extension atau adapter pembayaran baru, diskusikan rancangannya terlebih dahulu di *issue* agar selaras dengan arsitektur (lihat `docs/analisis/03-arsitektur.md` dan `docs/developer/README.md`).

## Alur Kerja Git

Cabang `main` berisi versi stabil yang diberi tag rilis (`v1.0.0`, `v1.1.0`, ...). Cabang `develop` adalah tempat integrasi fitur. Buat cabang dari `develop` dengan pola `feature/<deskripsi-singkat>`, `fix/<deskripsi>`, atau `docs/<deskripsi>`, lalu ajukan *pull request* ke `develop`. Gunakan pesan commit yang jelas dengan awalan konvensional seperti `feat:`, `fix:`, `docs:`, `test:`, `refactor:`, atau `chore:`.

## Standar Kode dan Pengujian

Ikuti gaya kode Laravel Pint (`./vendor/bin/pint`). Tempatkan logika bisnis di `app/Domain`, bukan di controller. Setiap perubahan perilaku wajib disertai pengujian; jalankan `php artisan test` (dan, bila menyentuh inventori atau transaksi, jalankan juga terhadap MySQL/MariaDB agar `ConcurrentBookingTest` ikut berjalan). Jangan menonaktifkan atau melewati pengujian untuk menyembunyikan kegagalan. Jangan menandai integrasi sebagai aktif sebelum benar-benar terhubung dan diuji.

## Keamanan dan Data

Pasang hook pemindai secret dengan `git config core.hooksPath .githooks`. Jangan pernah meng-commit `.env`, kredensial, data pelanggan nyata, atau backup database. Jangan menyalin kode proprietary dari produk komersial mana pun. Kerentanan keamanan dilaporkan secara privat sesuai `SECURITY.md`.

## Lisensi Kontribusi

Dengan mengirimkan kontribusi, Anda setuju kontribusi tersebut dirilis di bawah lisensi MIT proyek ini.
