# Manual Operator (Reservation, Ticketing, Customer Service, Cashier)

Manual ini menjelaskan pekerjaan harian petugas reservasi, tiket, layanan pelanggan, dan kasir. Menu yang tampil bergantung pada peran Anda; bila sebuah tombol tidak terlihat, berarti peran Anda tidak memiliki izin untuk tindakan tersebut.

![Dashboard Operator](../screenshots/15-dashboard-operator.png)

Dashboard operasional menampilkan booking baru hari ini, pembayaran yang menunggu verifikasi, booking terkonfirmasi yang siap diterbitkan tiketnya, refund yang diajukan, serta daftar reservasi dengan jadwal layanan hari ini dan daftar tugas tertunda beserta tindakan yang diperlukan.

## Membuat Booking

Buka **Booking Baru**. Saring jadwal berdasarkan kategori, layanan, tanggal, dan jumlah pax lalu klik **Cari**. Setiap kartu jadwal menunjukkan harga dasar, waktu, lokasi, sisa kapasitas, dan bilah okupansi; jadwal yang kapasitasnya tidak cukup untuk jumlah pax yang dicari tidak ditampilkan.

![Pencarian Ketersediaan](../screenshots/16-booking-search.png)

Klik kartu jadwal untuk membuka panel **Detail Pemesanan**. Isi jumlah pax, kode promo bila ada, pilih pelanggan yang sudah terdaftar atau isi data pelanggan baru, pilih agen bila penjualan melalui agen, isi nama peserta untuk masing-masing tiket, lalu periksa rincian harga yang dihitung otomatis (harga satuan, subtotal, diskon, biaya layanan, pajak, dan total). Klik **Buat Booking**. Sistem langsung memegang kapasitas dan memberi batas waktu pembayaran; klik ganda pada tombol tidak membuat booking ganda.

![Perhitungan Harga](../screenshots/17-booking-quote.png)

## Mencatat Pembayaran

Halaman detail booking menampilkan rincian layanan, snapshot harga, pembayaran, tiket, riwayat status, dan tindakan yang tersedia. Pada bagian Pembayaran, pilih metode dan nominal lalu klik **Bayar**. Pembayaran **Tunai** (khusus petugas) langsung lunas dan booking menjadi Terkonfirmasi. **Transfer Bank** menampilkan rekening tujuan dan kolom unggah bukti; setelah bukti diunggah booking berstatus Verifikasi Pembayaran dan menunggu Finance. Metode **Virtual Account**, **QRIS**, dan **Payment Gateway** bawaan adalah simulasi berlabel SANDBOX; tombol *Buka simulator pembayaran* memungkinkan Anda menguji alur berhasil atau gagal tanpa dana nyata. Pembayaran sebagian diperbolehkan; booking baru terkonfirmasi setelah total terbayar sama dengan tagihan.

![Detail Booking](../screenshots/18-booking-detail.png)
![Pembayaran Transfer](../screenshots/19-payment-transfer.png)

## Menerbitkan dan Memvalidasi Tiket

Setelah booking terkonfirmasi, Ticketing Officer atau Kasir menekan **Terbitkan** pada bagian Tiket & Voucher. Layanan bertipe tiket menghasilkan satu tiket per pax dengan nama peserta, sedangkan layanan bertipe voucher menghasilkan satu voucher untuk seluruh pax. Tombol **Unduh Tiket PDF** menghasilkan berkas tiket dengan kode QR. Tombol **Reissue** menerbitkan ulang tiket (misalnya karena nama salah) dan otomatis membatalkan tiket lama.

![Tiket Diterbitkan](../screenshots/22-tickets-issued.png)

Di gerbang atau loket, buka **Validasi QR**. Klik **Aktifkan kamera** untuk memindai QR, atau ketik nomor tiket/kode voucher secara manual. Hasil VALID ditandai hijau dan booking otomatis berstatus Check-in; tiket yang sudah dipakai, dibatalkan, atau diterbitkan ulang ditolak dengan alasan yang jelas. Setelah layanan selesai, buka booking dan klik **Tandai Selesai**.

![Validasi QR](../screenshots/23-ticket-validate.png)

## Pembatalan dan Reschedule

Pada panel Tindakan di detail booking, **Batalkan Booking** meminta alasan lalu melepas kapasitas, membatalkan tiket dan pembayaran yang belum selesai, dan menghitung nilai yang dapat direfund sesuai biaya pembatalan. **Reschedule** memindahkan item ke jadwal lain pada layanan yang sama dengan harga terkunci; bila booking sudah bertiket, tiket lama dibatalkan dan perlu diterbitkan ulang. Untuk booking yang sudah dibayar lalu dibatalkan, Customer Service dapat mengajukan refund dari bagian Pembatalan & Refund; keputusan refund diambil oleh Finance.

## Data Pelanggan

Menu **Pelanggan** menampilkan daftar pelanggan; tombol **Detail** membuka profil berisi kontak, preferensi, status, riwayat reservasi, dan riwayat pembayaran. Pelanggan yang sudah memiliki transaksi tidak dapat dihapus, hanya dinonaktifkan atau diblokir.

![Daftar Pelanggan](../screenshots/14-customers.png)

## Katalog, Jadwal, dan Inventori (Manager)

Manager mengelola **Layanan** (kode, kategori, lokasi, harga dasar, kapasitas default, durasi, batas pax per booking, jenis dokumen tiket atau voucher, aturan, dan gambar), **Jadwal** tunggal, khusus, maupun berulang (pilih rentang tanggal, hari, dan jam yang dipisahkan koma), **Inventori** (blokir kapasitas, lepas blokir, ubah total kapasitas, serta riwayat mutasi lengkap), dan **Aturan Harga** (harga kategori, rentang tanggal, musiman, hari tertentu, dinamis berdasarkan okupansi, diskon, promosi berkode, biaya layanan, dan pajak) dengan simulator harga di sisi kanan halaman.

![Layanan](../screenshots/10-services.png)
![Membuat Jadwal](../screenshots/11-schedule-create.png)
![Inventori](../screenshots/12-inventory.png)
![Aturan Harga](../screenshots/13-pricing-rules.png)
