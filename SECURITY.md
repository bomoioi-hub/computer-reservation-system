# Kebijakan Keamanan

## Versi yang Didukung

Perbaikan keamanan diberikan untuk rilis minor terbaru pada cabang `main` (saat ini 1.0.x).

## Melaporkan Kerentanan

Mohon **jangan** melaporkan kerentanan melalui *issue* publik. Gunakan fitur **Security → Report a vulnerability** (GitHub Private Vulnerability Reporting) pada repository ini. Sertakan deskripsi, langkah reproduksi, dampak, dan versi yang terdampak. Kami berupaya menanggapi dalam tujuh hari kerja dan akan mengoordinasikan pengungkapan setelah perbaikan tersedia.

## Praktik Keamanan Proyek

Repository ini publik sehingga tidak boleh berisi berkas `.env`, kredensial database, password, API secret, private key, kredensial SMTP, secret payment gateway, data pelanggan nyata, atau backup database produksi. `.env.example` hanya berisi nilai *dummy*. Setiap push dan pull request dipindai oleh `scripts/check-secrets.sh` dan Gitleaks di GitHub Actions; pasang hook lokal dengan `git config core.hooksPath .githooks` agar pemindaian berjalan sebelum setiap push. Screenshot dokumentasi hanya memakai data fiktif dari `DemoDataSeeder`.

## Catatan untuk Pemasang

Setelah instalasi, set `APP_DEBUG=false`, gunakan HTTPS dengan `SESSION_SECURE_COOKIE=true`, ganti secret callback pembayaran, batasi akses ke phpMyAdmin, dan simpan berkas backup di luar web root. Adapter VA/QRIS/payment gateway bawaan adalah simulasi dan tidak boleh dipakai untuk transaksi nyata.
