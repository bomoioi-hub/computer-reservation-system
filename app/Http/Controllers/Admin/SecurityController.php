<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Support\SettingsService;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Support\Installation;
use Illuminate\Support\Facades\DB;

/** Security Monitoring: login gagal, sesi aktif, token API, perubahan hak akses. */
class SecurityController extends Controller
{
    public function __invoke()
    {
        return view('admin.security', [
            'failed' => AuditLog::query()->where('action', 'auth.login_failed')->where('created_at', '>=', now()->subDays(7))->latest('id')->limit(50)->get(),
            'failedByIp' => AuditLog::query()->where('action', 'auth.login_failed')->where('created_at', '>=', now()->subDay())
                ->select('ip_address', DB::raw('count(*) c'))->groupBy('ip_address')->orderByDesc('c')->limit(10)->get(),
            'sessions' => DB::table('sessions')->whereNotNull('user_id')->where('last_activity', '>=', now()->subHours(2)->timestamp)->count(),
            'tokens' => DB::table('personal_access_tokens')->count(),
            'superAdmins' => User::query()->whereHas('roles', fn ($q) => $q->where('slug', Role::SUPER_ADMIN))->get(),
            'privilegeChanges' => AuditLog::query()->with('user')->whereIn('action', ['user.updated', 'user.created', 'role.updated', 'role.created', 'user.deactivated'])->latest('id')->limit(20)->get(),
            'checks' => [
                ['APP_DEBUG nonaktif', ! config('app.debug')],
                ['APP_KEY terisi', (bool) config('app.key')],
                ['HTTPS (APP_URL)', str_starts_with((string) config('app.url'), 'https://')],
                ['Installer terkunci', Installation::isInstalled()],
                ['Secret callback pembayaran diatur', (string) app(SettingsService::class)->get('payment_callback_secret') !== ''],
                ['Session cookie secure', (bool) config('session.secure')],
            ],
        ]);
    }
}
