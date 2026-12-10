<?php

namespace Database\Seeders;

use App\Domain\Extensions\ExtensionRegistry;
use App\Models\Module;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    public const CORE = [
        'core-reservation' => ['Reservation Engine', 'Booking, status, kedaluwarsa', true],
        'core-inventory' => ['Inventory & Schedule', 'Jadwal, kapasitas, penguncian baris', true],
        'core-pricing' => ['Pricing Engine', 'Aturan harga berlapis & snapshot', true],
        'core-payment' => ['Payment Engine', 'Adapter pembayaran & verifikasi', true],
        'core-ticketing' => ['Ticketing Engine', 'Tiket, voucher, QR, PDF', false],
        'core-refund' => ['Cancellation & Refund', 'Pembatalan, reschedule, refund', false],
        'core-agents' => ['Agent Management', 'Agen & komisi', false],
        'core-partners' => ['Partner Management', 'Mitra pemasok/operator', false],
        'core-reports' => ['Reporting', 'Laporan PDF/Excel/CSV', false],
        'core-api' => ['REST API v1', 'API berversi dengan token', false],
    ];

    public function run(): void
    {
        foreach (self::CORE as $code => [$name, $desc, $required]) {
            Module::query()->updateOrCreate(['code' => $code], [
                'name' => $name, 'description' => $desc, 'type' => 'core', 'status' => 'installed',
                'is_required' => $required, 'version' => config('crs.version'),
            ] + (Module::query()->where('code', $code)->exists() ? [] : ['is_enabled' => true]));
        }

        foreach (app(ExtensionRegistry::class)->all() as $ext) {
            Module::query()->updateOrCreate(['code' => $ext->code()], [
                'name' => $ext->name(), 'description' => $ext->description(), 'type' => 'extension',
                'status' => $ext->status(), 'is_enabled' => $ext->status() === 'installed' ? true : false, 'version' => null,
            ]);
        }

        Module::query()->updateOrCreate(['code' => 'addon-ai-analytics'], [
            'name' => 'AI & Analytics', 'description' => 'Demand forecasting (baseline MA + backtest). Aktif otomatis hanya bila data historis cukup.',
            'type' => 'addon', 'status' => 'installed', 'version' => '0.1.0',
        ] + (Module::query()->where('code', 'addon-ai-analytics')->exists() ? [] : ['is_enabled' => true]));
    }
}
