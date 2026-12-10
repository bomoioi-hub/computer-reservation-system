<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/**
 * Menyajikan file logo/favicon yang diunggah Super Admin dari disk privat.
 * SVG disajikan dengan CSP sandbox agar skrip di dalamnya tidak pernah dieksekusi.
 */
class BrandingAssetController extends Controller
{
    public function __invoke(string $file)
    {
        $path = 'branding/'.basename($file);
        abort_unless(Storage::disk('local')->exists($path), 404);

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'svg' => 'image/svg+xml'][$ext] ?? abort(404);

        return response(Storage::disk('local')->get($path), 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
