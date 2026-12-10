<?php

namespace App\Console\Commands;

use App\Domain\Support\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Backup database ke storage/app/backups dalam format SQL (INSERT), berbasis PHP murni
 * sehingga berjalan di Windows XAMPP tanpa mysqldump di PATH. File dikompresi gzip.
 * Catatan: backup berisi data pribadi — simpan aman, jangan pernah di-commit ke repository.
 */
class BackupDatabase extends Command
{
    protected $signature = 'crs:backup';

    protected $description = 'Buat backup database (SQL + gzip) dan hapus backup lama sesuai retensi';

    public function handle(SettingsService $settings): int
    {
        $name = 'backup-'.now()->format('Ymd-His').'.sql.gz';
        $tmp = tempnam(sys_get_temp_dir(), 'crsbk');
        $gz = gzopen($tmp, 'w6');
        $pdo = DB::connection()->getPdo();
        gzwrite($gz, '-- CRS Platform backup '.now()->toIso8601String()."\nSET FOREIGN_KEY_CHECKS=0;\n");

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if (in_array($table, ['sessions', 'cache', 'cache_locks', 'jobs', 'failed_jobs', 'job_batches'], true)) {
                continue;
            }
            gzwrite($gz, "\n-- Tabel {$table}\nDELETE FROM `{$table}`;\n");
            DB::table($table)->orderByRaw('1')->chunk(500, function ($rows) use ($gz, $table, $pdo) {
                foreach ($rows as $row) {
                    $values = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), (array) $row);
                    gzwrite($gz, "INSERT INTO `{$table}` (`".implode('`,`', array_keys((array) $row)).'`) VALUES ('.implode(',', $values).");\n");
                }
            });
        }
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);

        Storage::disk('local')->put('backups/'.$name, file_get_contents($tmp));
        @unlink($tmp);

        $limit = now()->subDays($settings->int('backup_retention_days', 14))->timestamp;
        foreach (Storage::disk('local')->files('backups') as $file) {
            if (Storage::disk('local')->lastModified($file) < $limit) {
                Storage::disk('local')->delete($file);
            }
        }
        $this->info("Backup dibuat: {$name}");

        return self::SUCCESS;
    }
}
