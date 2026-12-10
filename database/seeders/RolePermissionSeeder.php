<?php

namespace Database\Seeders;

use App\Domain\Support\PermissionCatalog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionCatalog::PERMISSIONS as $group => $actions) {
            foreach ($actions as $action => $label) {
                Permission::query()->updateOrCreate(['slug' => "{$group}.{$action}"], ['name' => $label, 'group' => $group]);
            }
        }

        $ids = Permission::query()->pluck('id', 'slug');
        foreach (PermissionCatalog::ROLES as $slug => [$name, $description]) {
            $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description, 'is_system' => true]);
            // Hanya isi default bila role baru (tidak menimpa kustomisasi Super Admin).
            if ($role->wasRecentlyCreated || $role->permissions()->doesntExist()) {
                $role->permissions()->sync($ids->only(PermissionCatalog::defaultsFor($slug))->values());
            }
        }
    }
}
