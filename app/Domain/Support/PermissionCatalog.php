<?php

namespace App\Domain\Support;

use App\Models\Role;

/**
 * Katalog permission granular (format: grup.aksi) dan pemetaan default per role.
 * Super Admin tidak membutuhkan pemetaan: ia lolos semua Gate (lihat AppServiceProvider).
 */
final class PermissionCatalog
{
    public const PERMISSIONS = [
        'dashboard' => ['view' => 'Lihat dashboard'],
        'settings' => ['manage' => 'Kelola General & System Settings'],
        'branding' => ['manage' => 'Kelola logo & tampilan'],
        'users' => ['view' => 'Lihat user', 'create' => 'Tambah user', 'update' => 'Ubah user', 'deactivate' => 'Nonaktifkan user'],
        'roles' => ['view' => 'Lihat role', 'manage' => 'Kelola role & permission'],
        'companies' => ['manage' => 'Kelola perusahaan'],
        'branches' => ['manage' => 'Kelola cabang', 'all' => 'Akses data lintas cabang'],
        'modules' => ['manage' => 'Aktif/nonaktifkan modul'],
        'services' => ['view' => 'Lihat layanan', 'create' => 'Tambah layanan', 'update' => 'Ubah layanan', 'delete' => 'Hapus layanan'],
        'schedules' => ['view' => 'Lihat jadwal', 'manage' => 'Kelola jadwal'],
        'inventory' => ['view' => 'Lihat inventori', 'manage' => 'Blokir/ubah kapasitas'],
        'pricing' => ['view' => 'Lihat aturan harga', 'manage' => 'Kelola aturan harga'],
        'bookings' => ['view' => 'Lihat booking', 'view_all' => 'Lihat semua booking', 'create' => 'Buat booking', 'update' => 'Ubah booking',
            'cancel' => 'Batalkan booking', 'reschedule' => 'Reschedule booking', 'checkin' => 'Check-in / selesaikan booking'],
        'payments' => ['view' => 'Lihat pembayaran', 'create' => 'Catat/buat pembayaran', 'verify' => 'Verifikasi pembayaran'],
        'tickets' => ['view' => 'Lihat tiket', 'issue' => 'Terbitkan tiket/voucher', 'validate' => 'Validasi QR', 'reissue' => 'Terbitkan ulang tiket'],
        'refunds' => ['view' => 'Lihat refund', 'request' => 'Ajukan refund', 'approve' => 'Setujui/tolak refund', 'execute' => 'Eksekusi refund'],
        'customers' => ['view' => 'Lihat pelanggan', 'manage' => 'Kelola pelanggan'],
        'agents' => ['view' => 'Lihat agen', 'manage' => 'Kelola agen & komisi'],
        'partners' => ['view' => 'Lihat partner', 'manage' => 'Kelola partner'],
        'finance' => ['view' => 'Dashboard keuangan, settlement & rekonsiliasi'],
        'reports' => ['view' => 'Lihat laporan', 'export' => 'Ekspor laporan'],
        'audit' => ['view' => 'Lihat audit log'],
        'security' => ['view' => 'Security monitoring'],
        'backup' => ['manage' => 'Backup & maintenance'],
        'api' => ['manage' => 'Integrasi API & token'],
        'analytics' => ['view' => 'AI & analitik'],
    ];

    public const ROLES = [
        Role::SUPER_ADMIN => ['Super Admin', 'Pengendali tertinggi sistem'],
        Role::ADMINISTRATOR => ['Administrator', 'Administrasi operasional harian'],
        Role::MANAGER => ['Manager', 'Pengawasan operasional & laporan'],
        Role::RESERVATION_OFFICER => ['Reservation Officer', 'Membuat dan mengelola reservasi'],
        Role::TICKETING_OFFICER => ['Ticketing Officer', 'Penerbitan & validasi tiket'],
        Role::FINANCE_OFFICER => ['Finance Officer', 'Verifikasi pembayaran & refund'],
        Role::CASHIER => ['Cashier', 'Menerima pembayaran di loket'],
        Role::CUSTOMER_SERVICE => ['Customer Service', 'Layanan pelanggan'],
        Role::AGENT => ['Agent', 'Agen penjualan (berkomisi)'],
        Role::PARTNER => ['Partner', 'Mitra pemasok/operator'],
        Role::CUSTOMER => ['Customer', 'Pelanggan'],
    ];

    /** @return array<string,string> slug => label */
    public static function flat(): array
    {
        $out = [];
        foreach (self::PERMISSIONS as $group => $actions) {
            foreach ($actions as $action => $label) {
                $out["{$group}.{$action}"] = $label;
            }
        }

        return $out;
    }

    /** @return list<string> */
    public static function defaultsFor(string $role): array
    {
        $all = array_keys(self::flat());
        $ops = ['dashboard.view', 'services.view', 'schedules.view', 'inventory.view'];

        return match ($role) {
            Role::SUPER_ADMIN => $all,
            Role::ADMINISTRATOR => array_values(array_diff($all, ['roles.manage', 'backup.manage', 'modules.manage', 'settings.manage'])),
            Role::MANAGER => array_merge($ops, ['pricing.view', 'pricing.manage', 'schedules.manage', 'inventory.manage', 'services.create', 'services.update',
                'bookings.view', 'bookings.view_all', 'bookings.cancel', 'bookings.reschedule', 'payments.view', 'tickets.view', 'refunds.view',
                'refunds.approve', 'customers.view', 'agents.view', 'partners.view', 'finance.view', 'reports.view', 'reports.export',
                'audit.view', 'analytics.view', 'users.view']),
            Role::RESERVATION_OFFICER => array_merge($ops, ['pricing.view', 'bookings.view', 'bookings.view_all', 'bookings.create', 'bookings.update',
                'bookings.cancel', 'bookings.reschedule', 'customers.view', 'customers.manage', 'payments.view', 'payments.create', 'tickets.view',
                'refunds.view', 'refunds.request']),
            Role::TICKETING_OFFICER => array_merge($ops, ['bookings.view', 'bookings.view_all', 'bookings.checkin', 'tickets.view', 'tickets.issue',
                'tickets.validate', 'tickets.reissue']),
            Role::FINANCE_OFFICER => ['dashboard.view', 'finance.view', 'bookings.view', 'bookings.view_all', 'payments.view', 'payments.create',
                'payments.verify', 'refunds.view', 'refunds.approve', 'refunds.execute', 'reports.view', 'reports.export', 'agents.view', 'customers.view'],
            Role::CASHIER => ['dashboard.view', 'bookings.view', 'bookings.view_all', 'payments.view', 'payments.create', 'tickets.view', 'tickets.issue', 'customers.view'],
            Role::CUSTOMER_SERVICE => array_merge($ops, ['bookings.view', 'bookings.view_all', 'bookings.create', 'bookings.cancel', 'bookings.reschedule',
                'customers.view', 'customers.manage', 'payments.view', 'tickets.view', 'tickets.reissue', 'refunds.view', 'refunds.request']),
            Role::AGENT => array_merge($ops, ['bookings.view', 'bookings.create', 'bookings.cancel', 'payments.view', 'payments.create', 'tickets.view',
                'refunds.view', 'refunds.request', 'customers.view', 'customers.manage']),
            Role::PARTNER => $ops,
            Role::CUSTOMER => ['dashboard.view', 'bookings.view', 'bookings.create', 'bookings.cancel', 'payments.view', 'payments.create',
                'tickets.view', 'refunds.view', 'refunds.request'],
            default => [],
        };
    }
}
