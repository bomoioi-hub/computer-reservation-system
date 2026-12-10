<?php

namespace App\Http\Middleware;

use App\Support\Installation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Installer terkunci setelah instalasi berhasil: semua rute /install menjadi 404.
 * Bila CRS_INSTALL_TOKEN diisi (dipakai pemasang shared hosting), wizard hanya dapat dibuka
 * lewat /install?token=... sehingga orang lain tidak dapat merebut instalasi di URL publik.
 */
class InstallerLocked
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(Installation::isInstalled(), 404);

        $token = (string) config('crs.install_token');
        if ($token !== '') {
            if (is_string($request->query('token')) && hash_equals($token, $request->query('token'))) {
                $request->session()->put('crs_install_token_ok', true);
            }
            abort_unless($request->session()->get('crs_install_token_ok') === true, 403, 'Buka wizard melalui tautan bertoken dari pemasang.');
        }

        return $next($request);
    }
}
