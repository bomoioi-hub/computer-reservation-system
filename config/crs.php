<?php

use App\Domain\Extensions\Modules\AirlineExtension;
use App\Domain\Extensions\Modules\BusExtension;
use App\Domain\Extensions\Modules\HotelExtension;
use App\Domain\Extensions\Modules\TrainExtension;
use App\Domain\Extensions\Modules\TravelExtension;

return [
    /*
    | Penanda instalasi. Installer membuat file kunci ini setelah selesai.
    | CRS_FORCE_INSTALLED hanya untuk lingkungan pengujian otomatis.
    */
    'installed_lock' => storage_path('app/installed.lock'),
    'force_installed' => (bool) env('CRS_FORCE_INSTALLED', false),
    'install_token' => (string) env('CRS_INSTALL_TOKEN', ''),

    'version' => '1.0.1',

    // Hosting tanpa cron (InfinityFree/shared): kedaluwarsakan booking dari lalu lintas web.
    'web_cron' => (bool) env('CRS_WEB_CRON', false),

    'uploads' => [
        'logo_max_kb' => 1024,
        'logo_mimes' => ['png', 'jpg', 'jpeg', 'svg'],
        'proof_max_kb' => 4096,
    ],

    'payment' => [
        // Ganti adapter sandbox dengan adapter produksi: 'qris' => App\Payments\XenditQrisAdapter::class
        'adapters' => [],
    ],

    'extensions' => [
        AirlineExtension::class,
        HotelExtension::class,
        BusExtension::class,
        TrainExtension::class,
        TravelExtension::class,
    ],

    /*
    | Adapter integrasi eksternal. Status hanya boleh 'active' bila benar-benar terhubung & teruji.
    */
    'integrations' => [
        'payment_gateway' => ['name' => 'Payment Gateway', 'status' => 'sandbox', 'note' => 'Adapter SandboxGatewayAdapter (simulasi VA/QRIS/redirect) dengan callback HMAC.'],
        'smtp' => ['name' => 'Email SMTP', 'status' => 'configurable', 'note' => 'Aktif bila SMTP diisi & diaktifkan di System Settings. Gunakan tombol uji kirim.'],
        'whatsapp' => ['name' => 'WhatsApp API', 'status' => 'planned', 'note' => 'Kontrak notifikasi tersedia; belum ada adapter penyedia.'],
        'maps' => ['name' => 'Maps API', 'status' => 'planned', 'note' => 'Koordinat lokasi tersimpan; tampilan peta belum diaktifkan.'],
        'gds' => ['name' => 'GDS (Amadeus/Sabre/Travelport)', 'status' => 'planned', 'note' => 'Bagian dari Airline Extension. Tidak ada kode proprietary yang disalin.'],
        'ndc' => ['name' => 'IATA NDC', 'status' => 'planned', 'note' => 'Bagian dari Airline Extension (pengembangan lanjutan).'],
        'airline_api' => ['name' => 'Airline APIs', 'status' => 'planned', 'note' => 'Bagian dari Airline Extension.'],
    ],
];
