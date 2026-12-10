<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Support\AuditLogger;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller
{
    public function index()
    {
        $files = collect(Storage::disk('local')->files('backups'))
            ->map(fn ($f) => ['name' => basename($f), 'size' => Storage::disk('local')->size($f), 'time' => Storage::disk('local')->lastModified($f)])
            ->sortByDesc('time')->values();

        return view('admin.backup', ['files' => $files]);
    }

    public function run()
    {
        Artisan::call('crs:backup');
        AuditLogger::log('backup.created', null, [], ['output' => trim(Artisan::output())]);

        return back()->with('success', trim(Artisan::output()));
    }

    public function download(string $file)
    {
        $path = 'backups/'.basename($file);
        abort_unless(Storage::disk('local')->exists($path), 404);
        AuditLogger::log('backup.downloaded', null, [], ['file' => $file]);

        return Storage::disk('local')->download($path);
    }
}
