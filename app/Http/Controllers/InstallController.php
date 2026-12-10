<?php

namespace App\Http\Controllers;

use App\Domain\Support\AuditLogger;
use App\Domain\Support\SettingsService;
use App\Models\Role;
use App\Models\User;
use App\Support\EnvWriter;
use App\Support\Installation;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use PDO;
use Throwable;

/**
 * Installation Wizard: requirements -> database -> migrasi & seeder -> Super Admin & identitas -> kunci.
 * Setelah selesai seluruh rute /install mengembalikan 404 (middleware InstallerLocked).
 */
class InstallController extends Controller
{
    public const EXTENSIONS = ['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'gd', 'zip', 'curl'];

    public function show(Request $request)
    {
        $requirements = [
            'php' => ['label' => 'PHP >= 8.3', 'ok' => version_compare(PHP_VERSION, '8.3.0', '>='), 'value' => PHP_VERSION],
        ];
        foreach (self::EXTENSIONS as $ext) {
            $requirements[$ext] = ['label' => 'Ekstensi '.$ext, 'ok' => extension_loaded($ext), 'value' => extension_loaded($ext) ? 'aktif' : 'tidak ada'];
        }
        $requirements['storage'] = ['label' => 'storage/ dapat ditulis', 'ok' => is_writable(storage_path()), 'value' => storage_path()];
        $requirements['cache'] = ['label' => 'bootstrap/cache dapat ditulis', 'ok' => is_writable(base_path('bootstrap/cache')), 'value' => ''];
        $requirements['env'] = ['label' => '.env dapat ditulis', 'ok' => is_writable(base_path('.env')) || (! file_exists(base_path('.env')) && is_writable(base_path())), 'value' => base_path('.env')];

        $dbOk = false;
        try {
            DB::connection()->getPdo();
            $dbOk = true;
        } catch (Throwable) {
        }

        return view('install.wizard', [
            'requirements' => $requirements,
            'allOk' => collect($requirements)->every(fn ($r) => $r['ok']),
            'dbOk' => $dbOk,
            'migrated' => $dbOk && rescue(fn () => Schema::hasTable('roles') && Role::query()->exists(), false, false),
            'db' => config('database.connections.mysql'),
        ]);
    }

    public function database(Request $request)
    {
        $data = $request->validate([
            'db_host' => ['required', 'string', 'max:100'],
            'db_port' => ['required', 'integer'],
            'db_database' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]+$/'],
            'db_username' => ['required', 'string', 'max:64'],
            'db_password' => ['nullable', 'string', 'max:128'],
            'app_url' => ['required', 'url'],
        ]);

        $dsn = "mysql:host={$data['db_host']};port={$data['db_port']}";
        $options = [PDO::ATTR_TIMEOUT => 8, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        try {
            // Shared hosting (mis. InfinityFree/cPanel): database dibuat dari panel, user tidak boleh CREATE DATABASE.
            new PDO($dsn.";dbname={$data['db_database']}", $data['db_username'], $data['db_password'] ?? '', $options);
        } catch (Throwable $first) {
            try {
                $pdo = new PDO($dsn, $data['db_username'], $data['db_password'] ?? '', $options);
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$data['db_database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            } catch (Throwable $e) {
                return back()->withInput()->with('error', 'Koneksi database gagal: '.$first->getMessage().' — Bila memakai hosting, buat database terlebih dahulu dari panel hosting.');
            }
        }

        EnvWriter::set([
            'APP_URL' => $data['app_url'],
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $data['db_host'],
            'DB_PORT' => (string) $data['db_port'],
            'DB_DATABASE' => $data['db_database'],
            'DB_USERNAME' => $data['db_username'],
            'DB_PASSWORD' => $data['db_password'] ?? '',
        ]);
        if (! config('app.key')) {
            Artisan::call('key:generate', ['--force' => true]);
        }
        Artisan::call('config:clear');

        return redirect()->route('install.show')->with('success', 'Koneksi database berhasil dan konfigurasi disimpan.');
    }

    public function migrate()
    {
        try {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);
        } catch (Throwable $e) {
            return back()->with('error', 'Migrasi gagal: '.$e->getMessage());
        }

        return redirect()->route('install.show')->with('success', 'Tabel dan data awal (role, permission, modul) berhasil dibuat.');
    }

    public function finish(Request $request, SettingsService $settings)
    {
        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:80'],
            'company_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->mixedCase()->numbers()],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:'.config('crs.uploads.logo_max_kb')],
            'demo' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $settings, $request) {
            $user = User::query()->updateOrCreate(['email' => $data['email']], ['name' => $data['name'], 'password' => $data['password'], 'is_active' => true]);
            $user->roles()->syncWithoutDetaching([Role::query()->where('slug', Role::SUPER_ADMIN)->value('id')]);
            $settings->set(['app_name' => $data['app_name'], 'company_name' => $data['company_name'], 'payment_callback_secret' => Str::random(40)], 'general');
            if ($request->hasFile('logo')) {
                $path = $request->file('logo')->store('branding', 'local');
                $settings->setAppearance(['logo_main' => $path]);
            }
            AuditLogger::log('system.installed', $user, [], ['app_name' => $data['app_name']], $user->id);
        });

        if ($request->boolean('demo')) {
            Artisan::call('db:seed', ['--class' => DemoDataSeeder::class, '--force' => true]);
        }
        try {
            Artisan::call('storage:link');
        } catch (Throwable) {
            // Hosting tanpa izin symlink: file publik tetap disajikan lewat rute /media (PublicFileController).
        }
        Installation::lock(['by' => $data['email']]);

        return redirect()->route('login')->with('success', 'Instalasi selesai. Silakan masuk sebagai Super Admin.');
    }
}
