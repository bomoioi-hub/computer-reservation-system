<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder awal (wajib): role, permission, modul, dan pengaturan default.
 * Data contoh dipasang terpisah: php artisan db:seed --class=DemoDataSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            ModuleSeeder::class,
        ]);
    }
}
