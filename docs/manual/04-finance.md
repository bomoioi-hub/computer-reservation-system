# Manual Finance (Pembayaran dan Refund)

Finance Officer bertanggung jawab memverifikasi pembayaran manual, memutuskan dan mengeksekusi refund, serta memantau penerimaan, settlement, dan rekonsiliasi. Saat masuk, Finance Officer langsung diarahkan ke Dashboard Finance.

![Dashboard Finance](../screenshots/20-finance-dashboard.png)

Dashboard Finance memiliki filter periode di kanan atas. Kartu metrik menampilkan total pembayaran diterima beserta jumlah transaksinya, nilai pembayaran yang masih tertunda dan jumlah yang menunggu verifikasi, total refund yang sudah dieksekusi beserta antrean refund, serta penerimaan bersih (pembayaran dikurangi refund) dengan komisi agen yang belum dibayarkan. Tabel Settlement per Metode merangkum transaksi lunas per metode pembayaran, grafik Revenue Harian menampilkan penerimaan setiap hari, dan panel Rekonsiliasi membandingkan nilai terbayar yang tercatat di setiap booking dengan jumlah transaksi pembayaran berstatus lunas. Bila muncul ketidakcocokan, daftar booking terkait ditampilkan agar dapat ditelusuri. Peringatan merah juga muncul bila ada dana masuk untuk booking yang sudah kedaluwarsa (pembayaran terlambat) sehingga perlu dikembalikan.

## Memverifikasi Pembayaran Transfer

Buka **Pembayaran**; pembayaran berstatus *menunggu verifikasi* selalu ditampilkan paling atas. Klik **Bukti** untuk membuka bukti transfer, cocokkan nominal dan rekening dengan mutasi bank, lalu klik **Setujui**. Booking otomatis terkonfirmasi bila total terbayar sudah mencukupi. Untuk menolak, buka detail booking lalu klik **Tolak** dan isi alasannya; booking kembali ke status Menunggu Pembayaran dengan batas waktu baru sehingga pelanggan dapat mengunggah bukti yang benar.

![Antrean Verifikasi](../screenshots/21-payment-verification.png)

## Memproses Refund

Refund hanya dapat diajukan untuk booking yang sudah dibatalkan dan memiliki dana terbayar. Nilai maksimal refund adalah total terbayar dikurangi biaya pembatalan yang berlaku saat pembatalan. Buka **Refund** untuk melihat seluruh pengajuan. Pada pengajuan berstatus *requested*, Anda dapat menyetujui dengan nominal penuh atau lebih kecil, atau menolak dengan alasan; penolakan mengembalikan booking ke status Dibatalkan sehingga refund dapat diajukan ulang. Setelah dana benar-benar ditransfer ke pelanggan, klik **Eksekusi** pada refund berstatus *approved* dan isi nomor referensi transfer. Sistem mencatat nilai refund ke booking dan ke log transaksi pembayaran, lalu mengubah status booking menjadi Refund Selesai. Eksekusi tanpa persetujuan dan nominal melebihi batas akan ditolak sistem.

## Laporan

Menu **Laporan** menyediakan laporan booking, pembayaran, dan refund untuk periode tertentu dengan pratinjau di layar serta ekspor ke **PDF**, **Excel (XLSX)**, dan **CSV**. Ekspor CSV memakai pengodean UTF-8 yang terbaca baik di Excel dan menetralkan isian yang diawali tanda `=`, `+`, `-`, atau `@` untuk mencegah *formula injection*. Setiap ekspor tercatat di Audit Log.

![Laporan](../screenshots/24-reports.png)
