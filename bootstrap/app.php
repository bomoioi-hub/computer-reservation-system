<?php

use App\Domain\Support\DomainException;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\InstallerLocked;
use App\Http\Middleware\MaintenanceMode;
use App\Http\Middleware\ModuleEnabled;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\WebCron;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->append(WebCron::class);
        $middleware->web(append: [EnsureInstalled::class, MaintenanceMode::class, EnsureUserIsActive::class]);
        $middleware->api(prepend: [EnsureInstalled::class]);
        $middleware->alias([
            'module' => ModuleEnabled::class,
            'installer' => InstallerLocked::class,
            'active' => EnsureUserIsActive::class,
            'maintenance' => MaintenanceMode::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        // Callback gateway berasal dari server luar, tidak membawa token CSRF (dilindungi HMAC).
        $middleware->validateCsrfTokens(except: ['sandbox/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (DomainException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['error' => ['code' => $e->errorCode, 'message' => $e->getMessage()]], $e->status);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
