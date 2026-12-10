# Manual Instalasi — Windows + XAMPP

Panduan ini ditujukan bagi pengguna yang belum pernah memasang aplikasi Laravel. Seluruh langkah dapat dilakukan tanpa akses internet setelah berkas proyek dan dependensi Composer terunduh, karena aset tampilan sudah disertakan di dalam proyek.

## Persyaratan

Aplikasi membutuhkan XAMPP dengan **PHP 8.3 atau lebih baru** (contoh: XAMPP 8.3.x atau 8.4.x) yang menyertakan Apache dan MariaDB, Composer untuk Windows, serta Git bila ingin mengambil kode langsung dari GitHub. Ekstensi PHP yang wajib aktif adalah `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`, `zip`, dan `curl` — daftar yang sama diperiksa otomatis oleh Installation Wizard. Pada XAMPP sebagian besar ekstensi ini sudah aktif; untuk mengaktifkan yang belum, buka **XAMPP Control Panel → Apache → Config → PHP (php.ini)**, hapus tanda titik koma di depan baris `extension=gd`, `extension=zip`, atau `extension=fileinfo`, simpan, lalu restart Apache. Ekstensi yang sama juga harus aktif pada PHP CLI karena Composer dan perintah `artisan` memakai `C:\xampp\php\php.ini` yang sama.

## Langkah 1 — Ambil kode sumber

Buka *Command Prompt* lalu masuk ke folder `htdocs` milik XAMPP dan klon repository:

```bat
cd C:\xampp\htdocs
git clone https://github.com/bomoioi-hub/computer-reservation-system.git integrated-crs
cd integrated-crs
```

Bila tidak memakai Git, unduh ZIP dari halaman GitHub (*Code → Download ZIP*), ekstrak ke `C:\xampp\htdocs\integrated-crs`.

## Langkah 2 — Pasang dependensi dan berkas konfigurasi

```bat
composer install --no-dev --optimize-autoloader
copy .env.example .env
php artisan key:generate
```

Perintah pertama mengunduh pustaka PHP ke folder `vendor`. Perintah kedua membuat berkas `.env` dari contoh berisi nilai *dummy*; berkas `.env` asli tidak pernah diunggah ke GitHub. Perintah ketiga membangkitkan kunci enkripsi aplikasi yang juga dipakai untuk mengenkripsi password SMTP dan secret pembayaran di database.

## Langkah 3 — Nyalakan Apache dan MySQL

Buka **XAMPP Control Panel** lalu klik **Start** pada Apache dan MySQL. Basis data tidak perlu dibuat manual; Installation Wizard akan membuatnya.

## Langkah 4 — Jalankan Installation Wizard

Buka peramban ke `http://localhost/integrated-crs/public`. Aplikasi otomatis mengarahkan ke halaman **Installation Wizard**.

![Installation Wizard](../screenshots/01-installer.png)

Bagian pertama memeriksa versi PHP, ekstensi, dan izin tulis folder; semua baris harus bertanda centang hijau. Bagian kedua meminta konfigurasi database: untuk XAMPP standar isi host `127.0.0.1`, port `3306`, nama database `integrated_crs`, username `root`, dan password dikosongkan, lalu klik **Uji koneksi & simpan**. Bagian ketiga menjalankan migrasi dan seeder awal (seluruh tabel, sebelas peran bawaan, permission granular, dan registri modul). Bagian terakhir meminta nama aplikasi, nama perusahaan, akun Super Admin (password minimal 10 karakter dengan huruf besar, huruf kecil, dan angka), logo opsional, serta pilihan memasang data contoh fiktif untuk uji coba. Setelah tombol **Selesaikan instalasi & kunci installer** diklik, installer terkunci: semua alamat `/install` mengembalikan 404 dan instalasi ulang hanya dapat dilakukan dengan prosedur khusus di bawah.

## Langkah 5 — Aktifkan penjadwal (scheduler)

Booking yang tidak dibayar harus kedaluwarsa otomatis agar kapasitasnya kembali tersedia, dan backup harian perlu berjalan. Buka **Task Scheduler** Windows, pilih *Create Basic Task*, beri nama "CRS Scheduler", pilih pemicu *Daily*, lalu pada *Action* pilih *Start a program* dengan program `C:\xampp\php\php.exe` dan argumen `C:\xampp\htdocs\integrated-crs\artisan schedule:run`. Setelah dibuat, buka *Properties → Triggers → Edit* dan centang *Repeat task every 1 minute* untuk durasi *Indefinitely*. Untuk uji coba singkat, Anda juga dapat membiarkan jendela Command Prompt terbuka dengan perintah `php artisan schedule:work`.

## Langkah 6 — Pengamanan sebelum dipakai sungguhan

Ubah `APP_DEBUG=false` dan `APP_ENV=production` di `.env`. Bila aplikasi diakses lewat HTTPS, isi `APP_URL` dengan alamat `https://` dan set `SESSION_SECURE_COOKIE=true`. Jalankan `php artisan config:cache` dan `php artisan view:cache` setiap kali `.env` berubah. Halaman **Control Center → Security** menampilkan daftar periksa konfigurasi yang belum aman.

## Pemindahan ke VPS Linux atau Shared Hosting

Arahkan *document root* web server ke folder `public`, pastikan folder `storage` dan `bootstrap/cache` dapat ditulis oleh pengguna web server, jalankan langkah 2, lalu buka alamat aplikasi untuk menjalankan wizard. Di Linux, scheduler cukup dipasang lewat cron: `* * * * * php /path/ke/integrated-crs/artisan schedule:run >> /dev/null 2>&1`.

## Instalasi Ulang (Prosedur Khusus)

Instalasi ulang menghapus seluruh data. Lakukan backup terlebih dahulu dari menu Backup, lalu hapus berkas `storage/app/installed.lock`, kosongkan database melalui phpMyAdmin, dan buka kembali alamat aplikasi. Langkah ini sengaja tidak tersedia dari antarmuka agar tidak dapat dipicu secara tidak sengaja atau oleh pihak yang tidak berwenang.

## Pemecahan Masalah

Bila muncul layar putih atau galat 500, periksa `storage/logs/laravel.log`. Pesan *No application encryption key* berarti langkah `php artisan key:generate` terlewat. Pesan *could not find driver* berarti ekstensi `pdo_mysql` belum aktif. Bila logo atau gambar layanan tidak tampil, jalankan `php artisan storage:link` dari Command Prompt yang dibuka sebagai Administrator.
