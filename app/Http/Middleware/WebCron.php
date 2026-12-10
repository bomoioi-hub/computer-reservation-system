<?php

namespace App\Http\Middleware;

use App\Domain\Reservation\ReservationService;
use App\Support\Installation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * "Web cron" untuk hosting tanpa cron (mis. InfinityFree): setelah respons terkirim,
 * kedaluwarsakan booking yang lewat batas bayar, paling banyak sekali per menit.
 * Aktif bila CRS_WEB_CRON=true. Di server dengan cron sungguhan, biarkan nonaktif.
 */
class WebCron
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('crs.web_cron') || ! Installation::isInstalled()) {
            return;
        }
        try {
            if (Cache::add('crs.web_cron.tick', 1, 60)) {
                app(ReservationService::class)->expireDue();
            }
        } catch (Throwable) {
            // Jangan pernah mengganggu permintaan pengguna.
        }
    }
}
