<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Payment\PaymentGatewayManager;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\SettingsService;
use App\Http\Controllers\Controller;
use App\Jobs\SendMailNotification;
use App\Models\AppNotification;
use App\Notifications\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function __construct(private SettingsService $settings) {}

    public function edit(string $tab = 'general')
    {
        return view('admin.settings.'.$tab, ['s' => $this->settings, 'methods' => PaymentGatewayManager::METHODS]);
    }

    public function update(Request $request, string $tab)
    {
        $data = $tab === 'general' ? $this->validateGeneral($request) : $this->validateSystem($request);

        // Kolom rahasia yang dikosongkan berarti "tidak diubah".
        foreach (SettingsService::ENCRYPTED_KEYS as $secret) {
            if (array_key_exists($secret, $data) && ($data[$secret] === null || $data[$secret] === '')) {
                unset($data[$secret]);
            }
        }

        $diff = $this->settings->set($data, $tab);
        if ($diff['new']) {
            AuditLogger::log('settings.'.$tab.'.updated', null, $diff['old'], $diff['new']);
        }

        return back()->with('success', 'Pengaturan disimpan.');
    }

    public function testMail(Request $request, NotificationService $notifications)
    {
        abort_unless($this->settings->bool('mail_enabled'), 422, 'Aktifkan email SMTP terlebih dahulu.');
        $notification = AppNotification::query()->create([
            'user_id' => $request->user()->id, 'channel' => 'mail', 'type' => 'test', 'title' => 'Uji SMTP '.$this->settings->appName(),
            'message' => 'Email uji dari '.$this->settings->appName().'. Konfigurasi SMTP berfungsi.', 'status' => 'pending',
        ]);
        try {
            SendMailNotification::dispatchSync($notification->id);
        } catch (\Throwable $e) {
            return back()->with('error', 'Pengiriman gagal: '.$e->getMessage());
        }

        return back()->with('success', 'Email uji terkirim ke '.$request->user()->email.'.');
    }

    private function validateGeneral(Request $request): array
    {
        $format = ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9\-\/_.{}:]+$/'];

        return $request->validate([
            'app_name' => ['required', 'string', 'max:80'],
            'company_name' => ['required', 'string', 'max:120'],
            'app_description' => ['nullable', 'string', 'max:255'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_phone' => ['nullable', 'string', 'max:40'],
            'company_email' => ['nullable', 'email', 'max:150'],
            'company_website' => ['nullable', 'url', 'max:150'],
            'currency' => ['required', 'string', 'size:3'],
            'timezone' => ['required', Rule::in(timezone_identifiers_list())],
            'date_format' => ['required', Rule::in(['d M Y', 'd/m/Y', 'Y-m-d', 'm/d/Y', 'd-m-Y'])],
            'language' => ['required', Rule::in(['id', 'en'])],
            'reservation_number_format' => $format,
            'ticket_number_format' => $format,
            'invoice_number_format' => $format,
            'footer_text' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function validateSystem(Request $request): array
    {
        $data = $request->validate([
            'booking_expiration_minutes' => ['required', 'integer', 'min:1', 'max:10080'],
            'cancellation_fee_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'reschedule_fee' => ['required', 'numeric', 'min:0'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'allow_customer_cancel' => ['nullable', 'boolean'],
            'registration_enabled' => ['nullable', 'boolean'],
            'maintenance_mode' => ['nullable', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:255'],
            'login_max_attempts' => ['required', 'integer', 'min:3', 'max:20'],
            'password_min_length' => ['required', 'integer', 'min:8', 'max:64'],
            'mail_enabled' => ['nullable', 'boolean'],
            'mail_host' => ['nullable', 'string', 'max:150'],
            'mail_port' => ['nullable', 'integer'],
            'mail_username' => ['nullable', 'string', 'max:150'],
            'mail_password' => ['nullable', 'string', 'max:150'],
            'mail_encryption' => ['nullable', Rule::in(['tls', 'ssl', 'none'])],
            'mail_from_address' => ['nullable', 'email'],
            'mail_from_name' => ['nullable', 'string', 'max:100'],
            'payment_methods_enabled' => ['nullable', 'array'],
            'payment_methods_enabled.*' => [Rule::in(array_keys(PaymentGatewayManager::METHODS))],
            'bank_transfer_accounts' => ['nullable', 'string', 'max:500'],
            'payment_gateway_mode' => ['required', Rule::in(['sandbox', 'production'])],
            'payment_callback_secret' => ['nullable', 'string', 'min:16', 'max:128'],
            'api_enabled' => ['nullable', 'boolean'],
            'api_rate_limit_per_minute' => ['required', 'integer', 'min:10', 'max:10000'],
            'notification_booking_created' => ['nullable', 'boolean'],
            'notification_payment_received' => ['nullable', 'boolean'],
            'backup_retention_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        foreach (['allow_customer_cancel', 'registration_enabled', 'maintenance_mode', 'mail_enabled', 'api_enabled', 'notification_booking_created', 'notification_payment_received'] as $flag) {
            $data[$flag] = $request->boolean($flag) ? '1' : '0';
        }
        $data['payment_methods_enabled'] = json_encode(array_values($data['payment_methods_enabled'] ?? []));

        return $data;
    }
}
