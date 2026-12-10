<?php

namespace App\Domain\Support;

use App\Models\AppearanceSetting;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Sumber tunggal konfigurasi yang dapat diubah Super Admin (identitas, branding, sistem).
 * Nilai rahasia (SMTP password, secret gateway) disimpan terenkripsi dengan APP_KEY.
 */
class SettingsService
{
    private const CACHE_KEY = 'crs.settings.v1';

    /** Kunci yang wajib dienkripsi saat disimpan. */
    public const ENCRYPTED_KEYS = ['mail_password', 'payment_gateway_secret', 'payment_callback_secret', 'whatsapp_token', 'maps_api_key'];

    /** Default ketika belum ada di database (aplikasi tetap bisa jalan sebelum instalasi). */
    public const DEFAULTS = [
        // General
        'app_name' => 'CRS Platform',
        'company_name' => 'Nama Perusahaan Anda',
        'app_description' => 'Integrated Computer Reservation System',
        'company_address' => '',
        'company_phone' => '',
        'company_email' => '',
        'company_website' => '',
        'currency' => 'IDR',
        'timezone' => 'Asia/Jakarta',
        'date_format' => 'd M Y',
        'language' => 'id',
        'reservation_number_format' => 'BK{Y}{m}{d}-{RAND:6}',
        'ticket_number_format' => 'TK{Y}{m}-{RAND:8}',
        'invoice_number_format' => 'INV/{Y}/{m}/{SEQ:5}',
        'payment_number_format' => 'PAY{Y}{m}{d}-{RAND:6}',
        'refund_number_format' => 'RF{Y}{m}-{RAND:6}',
        'voucher_number_format' => 'VC{Y}-{RAND:8}',
        'footer_text' => '© {year} {company}. Dibangun dengan CRS Platform (MIT License).',
        // Booking rules
        'booking_expiration_minutes' => '60',
        'cancellation_fee_percent' => '0',
        'reschedule_fee' => '0',
        'allow_customer_cancel' => '1',
        'tax_percent' => '0',
        // Registration & security
        'registration_enabled' => '1',
        'maintenance_mode' => '0',
        'maintenance_message' => 'Sistem sedang dalam pemeliharaan. Silakan coba beberapa saat lagi.',
        'login_max_attempts' => '5',
        'password_min_length' => '8',
        // Mail
        'mail_enabled' => '0',
        'mail_host' => '', 'mail_port' => '587', 'mail_username' => '', 'mail_password' => '',
        'mail_encryption' => 'tls', 'mail_from_address' => '', 'mail_from_name' => '',
        // Payment
        'payment_methods_enabled' => '["cash","bank_transfer","virtual_account","qris","payment_gateway"]',
        'bank_transfer_accounts' => 'Bank Contoh - 0000000000 a.n. Nama Perusahaan',
        'payment_gateway_mode' => 'sandbox',
        'payment_gateway_secret' => '',
        'payment_callback_secret' => '',
        // Integrations / notifications / backup
        'api_enabled' => '1',
        'api_rate_limit_per_minute' => '60',
        'notification_booking_created' => '1',
        'notification_payment_received' => '1',
        'whatsapp_token' => '',
        'maps_api_key' => '',
        'backup_retention_days' => '14',
    ];

    public const APPEARANCE_DEFAULTS = [
        'primary_color' => '#4f46e5',
        'secondary_color' => '#64748b',
        'sidebar_color' => '#0f172a',
        'header_color' => '#ffffff',
        'theme' => 'light', // light|dark
        'font_family' => 'Inter',
        'sidebar_style' => 'dark', // dark|light
        'login_layout' => 'split', // split|centered
        'login_headline' => 'Kelola reservasi dengan tenang.',
        'logo_main' => '', 'logo_login' => '', 'logo_sidebar' => '', 'favicon' => '', 'logo_company' => '', 'logo_invoice' => '',
    ];

    public const LOGO_KEYS = [
        'logo_main' => 'Main Logo',
        'logo_login' => 'Login Logo',
        'logo_sidebar' => 'Sidebar Logo',
        'favicon' => 'Favicon',
        'logo_company' => 'Company Logo',
        'logo_invoice' => 'Invoice Logo',
    ];

    public const FONTS = ['Inter', 'Plus Jakarta Sans', 'Poppins', 'Roboto', 'Nunito', 'system-ui'];

    private ?array $loaded = null;

    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, function () {
            try {
                if (! Schema::hasTable('system_settings')) {
                    return ['system' => [], 'appearance' => []];
                }

                return [
                    'system' => SystemSetting::query()->get(['key', 'value', 'is_encrypted'])
                        ->mapWithKeys(fn ($s) => [$s->key => ['v' => $s->value, 'e' => $s->is_encrypted]])->all(),
                    'appearance' => AppearanceSetting::query()->pluck('value', 'key')->all(),
                ];
            } catch (Throwable) {
                return ['system' => [], 'appearance' => []];
            }
        });

        $system = self::DEFAULTS;
        foreach ($stored['system'] as $key => $row) {
            $system[$key] = $row['e'] && $row['v'] !== null && $row['v'] !== '' ? $this->decrypt($row['v']) : $row['v'];
        }

        return $this->loaded = ['system' => $system, 'appearance' => array_merge(self::APPEARANCE_DEFAULTS, $stored['appearance'])];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()['system'][$key] ?? $default;
    }

    public function int(string $key, int $default = 0): int
    {
        return (int) ($this->get($key) ?? $default);
    }

    public function bool(string $key): bool
    {
        return in_array((string) $this->get($key), ['1', 'true', 'on', 'yes'], true);
    }

    public function json(string $key): array
    {
        $decoded = json_decode((string) $this->get($key, '[]'), true);

        return is_array($decoded) ? $decoded : [];
    }

    public function appearance(?string $key = null, mixed $default = null): mixed
    {
        $all = $this->all()['appearance'];

        return $key === null ? $all : ($all[$key] ?? $default);
    }

    /** @return array{old: array, new: array} untuk audit log (nilai rahasia disamarkan). */
    public function set(array $values, string $group = 'general'): array
    {
        $old = [];
        $new = [];
        foreach ($values as $key => $value) {
            $encrypted = in_array($key, self::ENCRYPTED_KEYS, true);
            $current = $this->get($key);
            if ((string) $current === (string) $value) {
                continue;
            }
            $old[$key] = $encrypted ? '********' : $current;
            $new[$key] = $encrypted ? '********' : $value;
            SystemSetting::query()->updateOrCreate(['key' => $key], [
                'group' => $group,
                'value' => $encrypted && $value !== '' && $value !== null ? Crypt::encryptString((string) $value) : $value,
                'is_encrypted' => $encrypted,
            ]);
        }
        $this->flush();

        return ['old' => $old, 'new' => $new];
    }

    public function setAppearance(array $values): array
    {
        $old = [];
        $new = [];
        foreach ($values as $key => $value) {
            $current = $this->appearance($key);
            if ((string) $current === (string) $value) {
                continue;
            }
            $old[$key] = $current;
            $new[$key] = $value;
            AppearanceSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->flush();

        return ['old' => $old, 'new' => $new];
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    public function appName(): string
    {
        return (string) $this->get('app_name');
    }

    public function footer(): string
    {
        return strtr((string) $this->get('footer_text'), [
            '{year}' => date('Y'),
            '{company}' => (string) $this->get('company_name'),
            '{app}' => $this->appName(),
        ]);
    }

    public function logoUrl(string $key, ?string $fallbackKey = 'logo_main'): ?string
    {
        $path = $this->appearance($key) ?: ($fallbackKey ? $this->appearance($fallbackKey) : null);

        return $path ? route('branding.asset', ['file' => basename($path)]) : null;
    }

    private function decrypt(string $value): ?string
    {
        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return null;
        }
    }
}
