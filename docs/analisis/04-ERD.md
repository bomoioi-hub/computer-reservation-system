# Entity Relationship Diagram

Basis data terdiri dari 35 tabel aplikasi yang ternormalisasi, dikelompokkan menjadi lima domain migrasi di `database/migrations`. Seluruh relasi memakai foreign key; transaksi keuangan memakai `restrictOnDelete` agar tidak ada riwayat yang terhapus secara berantai. Tabel domain extension (misalnya `airline_pnrs`) akan ditempatkan pada migrasi milik modulnya sendiri dan tidak mengubah tabel inti.

## Identitas, RBAC, Organisasi, Konfigurasi

```mermaid
erDiagram
    users ||--o{ user_roles : memiliki
    roles ||--o{ user_roles : diberikan
    roles ||--o{ role_permissions : memuat
    permissions ||--o{ role_permissions : termasuk
    companies ||--o{ branches : memiliki
    branches ||--o{ users : membatasi_data
    users ||--o{ audit_logs : melakukan
    users ||--o{ notifications : menerima
    users ||--o| customers : akun
    users ||--o| agents : akun
    users ||--o| partners : akun
    system_settings { string key UK; text value; bool is_encrypted }
    appearance_settings { string key UK; text value }
    modules { string code UK; string type; string status; bool is_enabled }
```

## Katalog, Jadwal, Inventori, Harga

```mermaid
erDiagram
    service_categories ||--o{ services : mengelompokkan
    locations ||--o{ services : lokasi_default
    branches ||--o{ services : dikelola
    services ||--o{ service_images : galeri
    services ||--o{ schedules : dijadwalkan
    schedules ||--|| inventories : kapasitas
    inventories ||--o{ inventory_transactions : mutasi
    services ||--o{ pricing_rules : aturan
    service_categories ||--o{ pricing_rules : aturan
    inventories { int total_capacity; int held_capacity; int reserved_capacity; int used_capacity; int blocked_capacity; bigint version }
    pricing_rules { string type; string adjustment; decimal value; date starts_on; date ends_on; json days_of_week; int min_occupancy_percent; string promo_code; int priority }
```

## Reservasi dan Transaksi

```mermaid
erDiagram
    customers ||--o{ bookings : memesan
    agents ||--o{ bookings : menjual
    branches ||--o{ bookings : cabang
    bookings ||--|{ booking_items : berisi
    schedules ||--o{ booking_items : dipesan
    bookings ||--o{ booking_status_histories : jejak
    bookings ||--o{ payments : dibayar
    payments ||--o{ payment_verifications : diverifikasi
    payments ||--o{ payment_transactions : log_gateway
    booking_items ||--o{ tickets : tiket_per_pax
    booking_items ||--o{ vouchers : voucher
    bookings ||--o| cancellations : dibatalkan
    bookings ||--o{ reschedules : dipindah
    bookings ||--o{ refunds : dikembalikan
    cancellations ||--o{ refunds : dasar
    bookings ||--o| commissions : komisi
    agents ||--o{ commissions : menerima
    bookings { string reference UK; string status; decimal grand_total; decimal paid_total; decimal refunded_total; json pricing_snapshot; string idempotency_key UK; timestamp expires_at }
    tickets { string number UK; string qr_token UK; int sequence; int generation; string status }
    payments { string reference UK; string method; string status; string idempotency_key UK; string external_reference }
```

## Catatan Desain

Snapshot harga disimpan di `bookings.pricing_snapshot` dan `booking_items.price_breakdown` sehingga perubahan harga dasar atau aturan harga tidak mengubah transaksi yang sudah ada. Unique index gabungan `tickets(booking_item_id, sequence, generation)` dan `vouchers(booking_item_id, generation)` menjadi pengaman terakhir terhadap tiket ganda. Kolom `idempotency_key` yang unik pada `bookings` dan `payments` mencegah pengulangan permintaan (misalnya klik ganda atau retry API) menghasilkan transaksi ganda. Kolom `version` pada `inventories` naik pada setiap mutasi dan dapat dipakai untuk *optimistic concurrency* oleh ekstensi.
