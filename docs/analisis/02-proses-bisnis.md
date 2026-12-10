# Business Process Flow

## Siklus Reservasi

Siklus reservasi mengikuti empat belas langkah: pencarian layanan, pemeriksaan ketersediaan, pemilihan jadwal, perhitungan harga, pengisian data pelanggan, pembuatan booking, pembangkitan nomor referensi, pembayaran, verifikasi pembayaran, konfirmasi booking, penerbitan tiket atau voucher, pemenuhan layanan (validasi QR/check-in), penyelesaian, dan pelaporan. Langkah satu sampai tujuh terjadi dalam satu layar *Booking Baru* (atau satu panggilan `POST /api/v1/bookings`), sementara langkah berikutnya digerakkan oleh peran yang berbeda: pelanggan atau kasir membayar, Finance memverifikasi transfer, Ticketing Officer menerbitkan dan memvalidasi tiket.

```mermaid
flowchart LR
    A[Cari layanan] --> B[Cek ketersediaan] --> C[Pilih jadwal] --> D[Hitung harga]
    D --> E[Data pelanggan] --> F[Buat booking<br/>kapasitas di-HOLD] --> G[Nomor referensi]
    G --> H{Metode bayar}
    H -- Tunai --> K[Lunas]
    H -- Transfer --> I[Unggah bukti] --> J{Verifikasi Finance}
    J -- Ditolak --> H
    J -- Disetujui --> K
    H -- VA/QRIS/Gateway sandbox --> CB[Callback HMAC] --> K
    K --> L[Confirmed<br/>HOLD → RESERVED] --> M[Terbitkan tiket/voucher] --> N[Validasi QR<br/>RESERVED → USED] --> O[Selesai] --> P[Laporan]
    F -. batas waktu habis .-> X[Expired<br/>HOLD dilepas]
```

## State Machine Booking

Setiap perubahan status hanya dapat dilakukan melalui `BookingStateMachine`, yang menolak transisi di luar diagram berikut dan mencatat setiap transisi ke `booking_status_histories` beserta pelaku dan alasannya. Status Completed, Expired, dan Refunded bersifat final.

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> PendingPayment
    Draft --> Cancelled
    PendingPayment --> PaymentVerification: bukti transfer
    PendingPayment --> Confirmed: lunas
    PendingPayment --> Cancelled
    PendingPayment --> Expired: lewat batas waktu
    PaymentVerification --> Confirmed: disetujui
    PaymentVerification --> PendingPayment: ditolak / parsial
    PaymentVerification --> Cancelled
    Confirmed --> Ticketed: tiket terbit
    Confirmed --> Cancelled
    Ticketed --> CheckedIn: QR divalidasi
    Ticketed --> Confirmed: reschedule (terbit ulang)
    Ticketed --> Cancelled
    CheckedIn --> Completed
    Cancelled --> RefundRequested
    RefundRequested --> Refunded: dieksekusi
    RefundRequested --> Cancelled: ditolak
    Completed --> [*]
    Expired --> [*]
    Refunded --> [*]
```

## Siklus Kapasitas (Inventori)

Kapasitas setiap jadwal dicatat dalam lima ember: *held* (dipegang sementara oleh booking yang belum lunas), *reserved* (booking terkonfirmasi), *used* (sudah check-in), *blocked* (diblokir manual oleh petugas), dan sisanya *available*. Pembuatan booking memindahkan kapasitas dari available ke held; pelunasan memindahkan held ke reserved; validasi tiket memindahkan reserved ke used; kedaluwarsa dan pembatalan mengembalikan held atau reserved ke available. Setiap mutasi dicatat di `inventory_transactions` lengkap dengan snapshot saldo setelah mutasi.

## Pembatalan, Reschedule, dan Refund

Pembatalan dapat dilakukan pada status Draft hingga Ticketed. Sistem melepas kapasitas, membatalkan tiket aktif dan pembayaran terbuka, membatalkan komisi agen, lalu menghitung nilai yang dapat direfund sebesar total terbayar dikurangi biaya pembatalan (persentase di System Settings). Transaksi lama tidak pernah dihapus. Refund berjalan dalam tiga tahap — diajukan, disetujui atau ditolak Finance, lalu dieksekusi dengan nomor referensi transfer — dan nominalnya tidak dapat melebihi nilai yang dapat direfund. Reschedule hanya dapat dilakukan ke jadwal lain pada layanan yang sama dengan harga terkunci; kapasitas dipindahkan secara atomik dengan penguncian kedua inventori berurutan untuk mencegah *deadlock*, dan tiket lama dibatalkan sehingga perlu diterbitkan ulang.
