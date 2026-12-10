<?php

namespace App\Http\Middleware;

use App\Models\Module;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Tolak akses ke fitur dari modul yang dinonaktifkan Super Admin (dicek di backend, bukan sekadar menu). */
class ModuleEnabled
{
    public function handle(Request $request, Closure $next, string $code): Response
    {
        $module = Module::query()->where('code', $code)->first();
        if (! $module || ! $module->isActive()) {
            abort(403, 'Modul "'.($module->name ?? $code).'" tidak aktif.');
        }

        return $next($request);
    }
}
