<?php

namespace App\Http\Middleware;

use App\Support\Installation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Arahkan ke Installation Wizard bila aplikasi belum terpasang. */
class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Installation::isInstalled() && ! $request->is('install', 'install/*', 'up')) {
            return $request->expectsJson()
                ? response()->json(['error' => ['code' => 'not_installed', 'message' => 'Aplikasi belum dipasang.']], 503)
                : (config('crs.install_token') !== '' ? response('Aplikasi sedang dipasang oleh pemiliknya.', 503) : redirect()->route('install.show'));
        }

        return $next($request);
    }
}
