<?php

namespace App\Providers;

use App\Domain\Extensions\ExtensionRegistry;
use App\Domain\Support\SettingsService;
use App\Models\Module;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
        $this->app->singleton(ExtensionRegistry::class);
    }

    public function boot(SettingsService $settings): void
    {
        Paginator::useBootstrapFive();

        // RBAC: Super Admin lolos semua ability; user lain dicek berdasarkan permission granular.
        Gate::before(function (User $user, string $ability) {
            if (! $user->is_active) {
                return false;
            }
            if ($user->isSuperAdmin()) {
                return true;
            }

            return str_contains($ability, '.') && $user->hasPermission($ability) ? true : null;
        });

        RateLimiter::for('login', function (Request $request) use ($settings) {
            $max = max(3, $settings->int('login_max_attempts', 5));

            return Limit::perMinute($max)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(max(10, $settings->int('api_rate_limit_per_minute', 60)))
            ->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        // Terapkan timezone dari System Settings.
        try {
            $tz = (string) $settings->get('timezone', 'Asia/Jakarta');
            if (in_array($tz, timezone_identifiers_list(), true)) {
                config(['app.timezone' => $tz]);
                date_default_timezone_set($tz);
            }
        } catch (Throwable) {
        }

        View::composer('*', function ($view) use ($settings) {
            $view->with('crs', $settings);
        });

        $this->app->make(ExtensionRegistry::class)->bootEnabled();
    }

    public static function moduleActive(string $code): bool
    {
        try {
            return Schema::hasTable('modules') && (bool) Module::query()->where('code', $code)->first()?->isActive();
        } catch (Throwable) {
            return false;
        }
    }
}
