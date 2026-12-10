<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Support\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Role & matriks permission granular. Role Super Admin tidak dapat diubah/dihapus. */
class RoleController extends Controller
{
    public function index()
    {
        $this->authorizePermission('roles.view');

        return view('admin.roles.index', ['roles' => Role::query()->withCount(['users', 'permissions'])->orderBy('id')->get()]);
    }

    public function create()
    {
        $this->authorizePermission('roles.manage');

        return view('admin.roles.form', ['role' => new Role, 'groups' => Permission::query()->orderBy('group')->orderBy('id')->get()->groupBy('group'), 'selected' => []]);
    }

    public function store(Request $request)
    {
        $this->authorizePermission('roles.manage');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'], 'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);
        $role = Role::query()->create(['name' => $data['name'], 'slug' => Str::slug($data['name']), 'description' => $data['description'] ?? null]);
        $role->permissions()->sync($data['permissions'] ?? []);
        AuditLogger::log('role.created', $role, [], ['permissions' => $role->permissions()->pluck('slug')]);

        return redirect()->route('admin.roles.index')->with('success', 'Role dibuat.');
    }

    public function edit(Role $role)
    {
        $this->authorizePermission('roles.manage');
        abort_if($role->isSuperAdmin(), 403, 'Role Super Admin bersifat tetap dan memiliki seluruh akses.');

        return view('admin.roles.form', ['role' => $role, 'groups' => Permission::query()->orderBy('group')->orderBy('id')->get()->groupBy('group'), 'selected' => $role->permissions()->pluck('permissions.id')->all()]);
    }

    public function update(Request $request, Role $role)
    {
        $this->authorizePermission('roles.manage');
        abort_if($role->isSuperAdmin(), 403, 'Role Super Admin bersifat tetap.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'], 'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);
        $old = $role->permissions()->pluck('slug')->all();
        $role->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
        $role->permissions()->sync($data['permissions'] ?? []);
        AuditLogger::log('role.updated', $role, ['permissions' => $old], ['permissions' => $role->permissions()->pluck('slug')->all()]);

        return redirect()->route('admin.roles.index')->with('success', 'Role diperbarui.');
    }

    public function destroy(Role $role)
    {
        $this->authorizePermission('roles.manage');
        abort_if($role->is_system, 403, 'Role bawaan sistem tidak dapat dihapus.');
        if ($role->users()->exists()) {
            return back()->with('error', 'Role masih dipakai user.');
        }
        AuditLogger::log('role.deleted', $role, ['name' => $role->name]);
        $role->delete();

        return back()->with('success', 'Role dihapus.');
    }
}
