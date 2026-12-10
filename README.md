# Branch `deploy` — paket siap pasang untuk shared hosting

Branch ini hanya berisi artefak build CRS Platform (kode `main` + `vendor` produksi tanpa dependensi dev, tes, dan dokumentasi) untuk hosting tanpa SSH/Composer seperti InfinityFree. Tidak ada `.env`, kunci, atau data di dalamnya.

Cara pakai: unggah `dist/install-crs.php` ke folder web root (`htdocs`), buka `https://domain-anda/install-crs.php`. Skrip mengunduh tiga bagian paket dari branch ini (atau memakai bagian yang Anda unggah manual ke folder yang sama), memverifikasi SHA-256, mengekstrak bertahap, membuat `.env` dengan `APP_KEY` dan token instalasi acak, lalu menampilkan tautan Installation Wizard bertoken dan menghapus dirinya.

Untuk XAMPP/VPS gunakan branch `main` dan ikuti `docs/manual/01-instalasi-xampp.md`.
