<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

final class Installation
{
    public static function isInstalled(): bool
    {
        return config('crs.force_installed') || File::exists(config('crs.installed_lock'));
    }

    public static function lock(array $meta = []): void
    {
        File::ensureDirectoryExists(dirname(config('crs.installed_lock')));
        File::put(config('crs.installed_lock'), json_encode($meta + ['installed_at' => now()->toIso8601String(), 'version' => config('crs.version')], JSON_PRETTY_PRINT));
    }
}
