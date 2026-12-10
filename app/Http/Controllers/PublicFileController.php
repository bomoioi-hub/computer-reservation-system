<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/**
 * Menyajikan file dari disk "public" tanpa bergantung pada symlink public/storage
 * (shared hosting seperti InfinityFree tidak mengizinkan symlink). Hanya gambar.
 */
class PublicFileController extends Controller
{
    public function __invoke(string $path)
    {
        abort_if(str_contains($path, '..'), 404);
        abort_unless(Storage::disk('public')->exists($path), 404);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][$ext] ?? abort(404);

        return response(Storage::disk('public')->get($path), 200, ['Content-Type' => $mime, 'Cache-Control' => 'public, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }
}
