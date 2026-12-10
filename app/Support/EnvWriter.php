<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/** Menulis pasangan kunci=nilai ke file .env secara aman (dipakai Installation Wizard). */
final class EnvWriter
{
    public static function set(array $values, ?string $path = null): void
    {
        $path ??= base_path('.env');
        if (! File::exists($path)) {
            File::copy(base_path('.env.example'), $path);
        }
        $content = File::get($path);

        foreach ($values as $key => $value) {
            $value = (string) $value;
            $escaped = preg_match('/[\s#"\'\\\\$]/', $value) ? '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"' : $value;
            $line = $key.'='.$escaped;
            $pattern = '/^#?\s*'.preg_quote($key, '/').'=.*$/m';
            $content = preg_match($pattern, $content) ? preg_replace($pattern, str_replace('$', '\$', $line), $content, 1) : rtrim($content).PHP_EOL.$line.PHP_EOL;
        }

        File::put($path, $content);
    }
}
