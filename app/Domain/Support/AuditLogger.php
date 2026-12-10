<?php

namespace App\Domain\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Pencatatan audit untuk setiap perubahan penting (konfigurasi, RBAC, transaksi).
 */
class AuditLogger
{
    private const HIDDEN = ['password', 'remember_token', 'mail_password', 'payment_gateway_secret', 'payment_callback_secret', 'whatsapp_token'];

    public static function log(string $action, ?Model $subject = null, array $old = [], array $new = [], ?int $userId = null): AuditLog
    {
        $request = app()->runningInConsole() ? null : request();

        return AuditLog::query()->create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'auditable_type' => $subject ? $subject::class : null,
            'auditable_id' => $subject?->getKey(),
            'old_values' => self::mask($old) ?: null,
            'new_values' => self::mask($new) ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 250) : 'console',
        ]);
    }

    private static function mask(array $values): array
    {
        foreach ($values as $key => $value) {
            if (in_array($key, self::HIDDEN, true)) {
                $values[$key] = '********';
            }
        }

        return $values;
    }
}
