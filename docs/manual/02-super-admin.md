# Manual Super Admin

Super Admin adalah pengendali tertinggi CRS Platform. Seluruh menu di kelompok **Control Center** pada sidebar hanya tampil bagi Super Admin atau peran yang diberi permission terkait, dan pemeriksaan izin dilakukan di server sehingga menyembunyikan menu bukan satu-satunya pengaman. Setiap perubahan yang Anda lakukan di bagian ini tercatat di Audit Log.

![Dashboard Super Admin](../screenshots/03-dashboard-superadmin.png)

Dashboard Super Admin menampilkan total booking, booking hari ini, booking menunggu pembayaran, booking terkonfirmasi, pembatalan, total revenue dan net revenue (revenue dikurangi pajak dan refund), jumlah pelanggan dan agen, kapasitas tersedia dan okupansi jadwal mendatang, grafik tren 30 hari, layanan teratas, performa cabang, transaksi terbaru, dan aktivitas pengguna. Seluruh angka dihitung langsung dari database.

## Mengatur Nama Aplikasi dan Identitas Perusahaan

Buka **Control Center → General Settings**. Isian *Application Name*, *Company Name*, deskripsi, alamat, telepon, email, website, dan *Footer Information* langsung dipakai di seluruh halaman, halaman login, tiket PDF, dan laporan. Pada bagian Regional Anda mengatur mata uang, zona waktu, format tanggal, dan bahasa. Bagian Format Penomoran menentukan pola nomor reservasi, tiket, dan invoice dengan token `{Y}`, `{y}`, `{m}`, `{d}`, `{H}`, `{RAND:n}` (karakter acak tanpa huruf/angka yang mirip), dan `{SEQ:n}` (nomor urut). Contoh: `BK{Y}{m}{d}-{RAND:6}` menghasilkan `BK20261210-XA3W97`.

![General Settings](../screenshots/04-general-settings.png)

## Mengunggah Logo dan Mengatur Warna

Buka **Control Center → Branding**. Tersedia enam slot logo — Main, Login, Sidebar, Favicon, Company, dan Invoice — masing-masing dengan pratinjau, tombol ganti, dan hapus. Format yang diterima adalah PNG, JPG, JPEG, dan SVG dengan ukuran maksimal 1 MB. Berkas SVG dibersihkan otomatis dari skrip dan atribut berbahaya sebelum disimpan, dan berkas yang bukan gambar valid ditolak. Di panel Appearance Anda memilih warna primer, sekunder, sidebar, dan header, tema terang atau gelap, font, gaya sidebar, tata letak halaman login, serta kalimat sambutan login. Perubahan berlaku seketika untuk semua pengguna.

![Branding](../screenshots/06-branding.png)

## Membuat User dan Mengatur Role

Buka **Control Center → User → Tambah User**, isi nama, email, password, peran (boleh lebih dari satu), dan cabang. Bila cabang diisi, user hanya melihat data booking cabang tersebut kecuali perannya memiliki permission `branches.all`. Tombol **Nonaktifkan** langsung memutus sesi dan mencabut token API user tersebut. Sistem menolak tiga tindakan berbahaya: menurunkan atau menonaktifkan Super Admin aktif terakhir, menonaktifkan akun sendiri, dan pemberian peran Super Admin oleh siapa pun selain Super Admin.

![Manajemen User](../screenshots/07-users.png)

Pada **Control Center → Role & Permission**, klik **Atur permission** pada sebuah peran untuk membuka matriks permission yang dikelompokkan per modul (lihat, tambah, ubah, hapus, verifikasi, eksekusi, dan seterusnya). Anda juga dapat membuat peran baru, misalnya "Auditor Keuangan" yang hanya boleh membuka dashboard keuangan. Peran Super Admin bersifat tetap dan tidak dapat diubah atau dihapus.

![Matriks Permission](../screenshots/08-role-permissions.png)

## Mengaktifkan Modul

**Control Center → Modul** menampilkan modul inti, modul tambahan (AI & Analytics), dan domain extension. Modul inti bertanda *wajib* (Reservation, Inventory, Pricing, Payment) tidak dapat dimatikan. Modul lain seperti Ticketing, Refund, Agent, Partner, Reporting, dan REST API dapat dinonaktifkan; ketika dinonaktifkan, menu disembunyikan dan rutenya ditolak oleh server. Extension Airline, Hotel, Bus, Train, dan Travel berstatus **Planned** sehingga belum dapat diaktifkan; klik *Entitas yang direncanakan* untuk melihat rancangan tabelnya.

![Module Manager](../screenshots/09-modules.png)

## Mengatur Perusahaan dan Cabang

Menu **Perusahaan** dan **Cabang** di Control Center menyimpan entitas legal dan cabang operasional. Cabang dipakai untuk membatasi akses data staf dan untuk laporan performa cabang di dashboard. Data yang sudah dipakai transaksi tidak dihapus melainkan dinonaktifkan.

## Mengatur Konfigurasi Sistem

**General Settings → tab System** mengatur durasi kedaluwarsa booking (menit), pajak global bila tidak ada aturan pajak, persentase biaya pembatalan, biaya reschedule, izin pelanggan membatalkan sendiri, batas percobaan login, panjang minimal password, registrasi mandiri, maintenance mode beserta pesannya, SMTP (dengan tombol kirim email uji), metode pembayaran yang aktif, rekening transfer yang ditampilkan ke pelanggan, mode gateway (sandbox/production), secret callback HMAC, status dan rate limit API, notifikasi, serta retensi backup. Password SMTP dan secret callback disimpan terenkripsi; kosongkan kolomnya bila tidak ingin mengubah nilai yang tersimpan. Saat maintenance mode aktif, hanya Super Admin yang dapat masuk.

![System Settings](../screenshots/05-system-settings.png)

## Integrasi, Keamanan, Audit, dan Backup

**Integrasi & API** menampilkan status jujur setiap adapter (SANDBOX, PLANNED, atau CONFIGURED) dan memungkinkan Anda membuat atau mencabut token API untuk user tertentu; token hanya ditampilkan sekali. **Security** menampilkan login gagal tujuh hari terakhir, IP dengan percobaan terbanyak, sesi aktif, jumlah token, daftar Super Admin, perubahan hak akses, dan daftar periksa konfigurasi. **Audit Log** dapat disaring berdasarkan aksi, email user, dan tanggal; nilai rahasia selalu tersamarkan. **Backup** membuat cadangan database terkompresi (`.sql.gz`) yang dapat diunduh; backup otomatis berjalan setiap hari bila scheduler aktif. Simpan berkas backup di tempat aman karena berisi data pribadi pelanggan.

![Integrasi dan API](../screenshots/26-integrations.png)
![Security Monitoring](../screenshots/27-security.png)
![Audit Log](../screenshots/28-audit-log.png)
![Backup](../screenshots/29-backup.png)

## AI & Analitik

Halaman **AI & Analitik** menampilkan prakiraan permintaan dan pendapatan mingguan memakai metode *moving average* empat minggu beserta metrik evaluasi MAE dan MAPE dari *backtest* empat minggu terakhir, dibandingkan dengan *naive forecast*. Prakiraan baru muncul bila tersedia minimal delapan minggu data transaksi; sebelum itu halaman menjelaskan bahwa modul belum aktif. Fitur lain yang direncanakan diberi label "belum aktif" tanpa angka apa pun.

![AI dan Analitik](../screenshots/25-analytics.png)
