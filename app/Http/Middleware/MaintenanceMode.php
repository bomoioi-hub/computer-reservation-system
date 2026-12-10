<?php

namespace App\Http\Middleware;

use App\Domain\Support\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode pemeliharaan yang diatur dari System Settings (tanpa akses server).
 * Super Admin tetap dapat masuk untuk menonaktifkannya.
 */
class MaintenanceMode
{
    public function __construct(private SettingsService $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->settings->bool('maintenance_mode') || $request->is('login', 'logout', 'install*', 'branding/*', 'up')) {
            return $next($request);
        }
        if ($request->user()?->isSuperAdmin()) {
            return $next($request);
        }
        $message = (string) $this->settings->get('maintenance_message');

        return $request->expectsJson()
            ? response()->json(['error' => ['code' => 'maintenance', 'message' => $message]], 503)
            : response()->view('errors.maintenance', ['message' => $message], 503);
    }
}
