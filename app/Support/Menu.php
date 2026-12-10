<?php

namespace App\Support;

use App\Models\User;
use App\Providers\AppServiceProvider;

/**
 * Menu sidebar. Visibilitas hanya untuk kenyamanan: setiap rute tetap dilindungi
 * middleware permission/modul di backend.
 */
final class Menu
{
    public static function for(User $user): array
    {
        $isCustomer = $user->customer && ! $user->can('bookings.view_all');
        $sections = [
            '' => [
                ['Dashboard', 'grid-1x2', 'dashboard', 'dashboard.view', 'dashboard'],
            ],
            'Reservasi' => [
                [$isCustomer ? 'Pesan Layanan' : 'Booking Baru', 'plus-circle', 'bookings.create', 'bookings.create', 'bookings.create', 'core-reservation'],
                [$isCustomer ? 'Booking Saya' : 'Daftar Booking', 'journal-text', 'bookings.index', 'bookings.view', 'bookings.index|bookings.show', 'core-reservation'],
                [$isCustomer ? 'Pembayaran Saya' : 'Pembayaran', 'credit-card', 'payments.index', 'payments.view', 'payments.*', 'core-payment'],
                [$isCustomer ? 'Tiket Saya' : 'Tiket', 'ticket-perforated', 'tickets.index', 'tickets.view', 'tickets.index', 'core-ticketing'],
                ['Validasi QR', 'qr-code-scan', 'tickets.validate', 'tickets.validate', 'tickets.validate', 'core-ticketing'],
                ['Refund', 'arrow-counterclockwise', 'refunds.index', 'refunds.view', 'refunds.*', 'core-refund'],
            ],
            'Katalog & Inventori' => [
                ['Layanan', 'box-seam', 'services.index', 'services.view', 'services.*'],
                ['Kategori', 'tags', ['master.index', 'service-categories'], 'services.view', 'master.*:service-categories'],
                ['Lokasi', 'geo-alt', ['master.index', 'locations'], 'services.view', 'master.*:locations'],
                ['Jadwal', 'calendar3', 'schedules.index', 'schedules.view', 'schedules.*', 'core-inventory'],
                ['Inventori', 'stack', 'inventory.index', 'inventory.view', 'inventory.*', 'core-inventory'],
                ['Aturan Harga', 'percent', 'pricing-rules.index', 'pricing.view', 'pricing-rules.*', 'core-pricing'],
            ],
            'Relasi' => [
                ['Pelanggan', 'people', ['master.index', 'customers'], 'customers.view', 'master.*:customers|customers.*'],
                ['Agen', 'briefcase', ['master.index', 'agents'], 'agents.view', 'master.*:agents', 'core-agents'],
                ['Partner', 'person-badge', ['master.index', 'partners'], 'partners.view', 'master.*:partners', 'core-partners'],
            ],
            'Keuangan & Laporan' => [
                ['Keuangan', 'wallet2', 'finance.index', 'finance.view', 'finance.*'],
                ['Laporan', 'file-earmark-bar-graph', 'reports.index', 'reports.view', 'reports.*', 'core-reports'],
                ['AI & Analitik', 'graph-up-arrow', 'analytics.index', 'analytics.view', 'analytics.*'],
            ],
            'Control Center' => [
                ['General Settings', 'sliders', ['admin.settings.edit', 'general'], 'settings.manage', 'admin.settings.*'],
                ['Branding', 'palette', 'admin.branding.edit', 'branding.manage', 'admin.branding.*'],
                ['User', 'person-gear', 'admin.users.index', 'users.view', 'admin.users.*'],
                ['Role & Permission', 'shield-lock', 'admin.roles.index', 'roles.view', 'admin.roles.*'],
                ['Perusahaan', 'building', ['master.index', 'companies'], 'companies.manage', 'master.*:companies'],
                ['Cabang', 'diagram-3', ['master.index', 'branches'], 'branches.manage', 'master.*:branches'],
                ['Modul', 'puzzle', 'admin.modules.index', 'modules.manage', 'admin.modules.*'],
                ['Integrasi & API', 'plug', 'admin.integrations.index', 'api.manage', 'admin.integrations.*'],
                ['Security', 'shield-check', 'admin.security.index', 'security.view', 'admin.security.*'],
                ['Audit Log', 'clock-history', 'admin.audit.index', 'audit.view', 'admin.audit.*'],
                ['Backup', 'database-down', 'admin.backup.index', 'backup.manage', 'admin.backup.*'],
            ],
        ];

        $out = [];
        foreach ($sections as $title => $items) {
            $visible = array_values(array_filter($items, fn ($i) => $user->can($i[3]) && (! isset($i[5]) || AppServiceProvider::moduleActive($i[5]))));
            if ($visible) {
                $out[$title] = $visible;
            }
        }

        return $out;
    }

    public static function url(array $item): string
    {
        return is_array($item[2]) ? route($item[2][0], $item[2][1]) : route($item[2]);
    }

    public static function active(array $item): bool
    {
        foreach (explode('|', $item[4]) as $pattern) {
            [$route, $param] = array_pad(explode(':', $pattern), 2, null);
            if (request()->routeIs($route) && ($param === null || request()->route('resource') === $param || request()->route('tab') === $param)) {
                return true;
            }
        }

        return false;
    }
}
