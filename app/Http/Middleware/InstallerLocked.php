<?php

namespace App\Http\Middleware;

use App\Support\Installation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Installer terkunci setelah instalasi berhasil: semua rute /install menjadi 404. */
class InstallerLocked
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(Installation::isInstalled(), 404);

        return $next($request);
    }
}
