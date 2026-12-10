# REST API v1

Base URL: `{APP_URL}/api/v1`. Semua respons berformat JSON. Autentikasi memakai Bearer token Laravel Sanctum yang mewarisi permission user pemiliknya, sehingga aturan RBAC dan cakupan data (cabang, pelanggan, agen) sama persis dengan antarmuka web. Galat aturan bisnis dikembalikan sebagai `{"error": {"code": "...", "message": "..."}}` dengan status 409 atau 422; galat validasi memakai format standar Laravel (422). Rate limit default 60 permintaan per menit per user (dapat diubah di System Settings); endpoint token dan callback memiliki pembatas tersendiri.

## Autentikasi

| Metode | Endpoint | Keterangan |
|---|---|---|
| POST | `/auth/token` | Body `email`, `password`, `device_name`. Mengembalikan `data.token` (berlaku 30 hari). |
| GET | `/auth/me` | Profil, peran, dan daftar permission token saat ini. |
| DELETE | `/auth/token` | Mencabut token yang sedang dipakai. |

Token juga dapat dibuat oleh Super Admin di **Control Center → Integrasi & API**.

## Katalog dan Ketersediaan

| Metode | Endpoint | Permission | Keterangan |
|---|---|---|---|
| GET | `/services?category=KODE&q=teks` | `services.view` | Daftar layanan aktif (paginasi). |
| GET | `/services/{id}` | `services.view` | Detail layanan. |
| GET | `/availability?service=KODE&date=YYYY-MM-DD&from=&to=&qty=2` | `schedules.view` | Jadwal terbuka yang sisa kapasitasnya ≥ `qty`. |
| POST | `/quote` | `bookings.create` | Body `schedule_id`, `quantity`, `promo_code`. Rincian harga berlapis. |

## Booking

| Metode | Endpoint | Permission | Keterangan |
|---|---|---|---|
| GET | `/bookings?status=` | `bookings.view` | Booking dalam cakupan data token. |
| POST | `/bookings` | `bookings.create` | **Header `Idempotency-Key` wajib.** Body `customer_id`, `items[{schedule_id, quantity, participants[{name}]}]`, `promo_code`, `notes`. Respons 201 untuk booking baru, 200 bila kunci yang sama dikirim ulang. |
| GET | `/bookings/{reference}` | `bookings.view` | Detail lengkap termasuk pembayaran, tiket, riwayat status, dan snapshot harga. |
| POST | `/bookings/{reference}/cancel` | `bookings.cancel` | Body `reason`. Mengembalikan `refundable_amount`. |
| POST | `/bookings/{reference}/reschedule` | `bookings.reschedule` | Body `booking_item_id`, `schedule_id`, `reason`. |
| POST | `/bookings/{reference}/refunds` | `refunds.request` | Body `amount` (opsional), `reason`. |

Contoh pembuatan booking:

```bash
curl -X POST "$BASE/bookings" -H "Authorization: Bearer $TOKEN" -H "Idempotency-Key: 7f6c1c2e-..." \
     -H "Content-Type: application/json" -H "Accept: application/json" \
     -d '{"customer_id":12,"items":[{"schedule_id":181,"quantity":2,"participants":[{"name":"Rina"},{"name":"Budi"}]}]}'
```

## Pembayaran

| Metode | Endpoint | Permission | Keterangan |
|---|---|---|---|
| POST | `/bookings/{reference}/payments` | `payments.create` | **Header `Idempotency-Key` wajib.** Body `method` (`cash` khusus petugas, `bank_transfer`, `virtual_account`, `qris`, `payment_gateway`) dan `amount` opsional (default sisa tagihan). |
| GET | `/payments/{reference}` | `payments.view` | Status pembayaran dan status booking terkini. |
| POST | `/payments/callback/{gateway}` | — (HMAC) | Webhook gateway. Header `X-Signature` = `HMAC-SHA256(external_reference|status|amount, payment_callback_secret)`. Callback duplikat aman dan diabaikan. |

Adapter VA, QRIS, dan payment gateway bawaan adalah **SANDBOX**; respons `instructions` memuat `"sandbox": true`. Untuk produksi, ganti dengan adapter resmi (lihat Developer Manual).

## Tiket

| Metode | Endpoint | Permission | Keterangan |
|---|---|---|---|
| POST | `/bookings/{reference}/tickets` | `tickets.issue` | Menerbitkan tiket/voucher; ditolak bila belum terkonfirmasi dan lunas. Idempoten. |
| GET | `/tickets/{number}` | `tickets.view` | Status tiket. |
| POST | `/tickets/validate` | `tickets.validate` | Body `token` (QR token, nomor tiket, atau kode voucher). Tiket yang sudah dipakai menghasilkan 409 `already_used`. |

## Pelanggan

| Metode | Endpoint | Permission | Keterangan |
|---|---|---|---|
| GET | `/customers?q=` | `customers.view` | Pencarian pelanggan. |
| POST | `/customers` | `customers.manage` | Body `name`, `email`, `phone`. |

## Kode Galat Umum

`insufficient_capacity` (409) kapasitas tidak cukup; `illegal_transition` perubahan status tidak sah; `open_payment_exists` (409) masih ada pembayaran terbuka; `invalid_amount` nominal melebihi tagihan; `not_paid` tiket diminta sebelum lunas; `already_used` tiket sudah dipakai; `invalid_signature` (401) tanda tangan callback tidak valid; `idempotency_key_required` (400) header idempotensi tidak dikirim; `maintenance` (503) sistem dalam pemeliharaan; `user_inactive` (403) akun dinonaktifkan.
