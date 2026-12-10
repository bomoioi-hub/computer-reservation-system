<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Support\AuditLogger;
use App\Domain\Support\SettingsService;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Manajemen user. Proteksi Super Admin (di backend):
 *  - hanya Super Admin yang dapat memberi/mencabut role Super Admin atau mengubah akun Super Admin,
 *  - Super Admin aktif terakhir tidak dapat diturunkan atau dinonaktifkan,
 *  - user tidak dapat menonaktifkan dirinya sendiri.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePermission('users.view');
        $users = User::query()->with(['roles', 'branch'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')))
            ->when($request->filled('role'), fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('slug', $request->role)))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => Role::query()->orderBy('name')->get()]);
    }

    public function create(Request $request)
    {
        $this->authorizePermission('users.create');

        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => $this->assignableRoles($request->user()), 'branches' => Branch::query()->orderBy('name')->get()]);
    }

    public function store(Request $request, SettingsService $settings)
    {
        $this->authorizePermission('users.create');
        $data = $this->validated($request, null, $settings);
        $user = DB::transaction(function () use ($data) {
            $user = User::query()->create($data);
            $user->roles()->sync($data['roles']);

            return $user;
        });
        AuditLogger::log('user.created', $user, [], ['email' => $user->email, 'roles' => $user->roles()->pluck('slug')]);

        return redirect()->route('admin.users.index')->with('success', 'User dibuat.');
    }

    public function edit(Request $request, User $user)
    {
        $this->authorizePermission('users.update');
        $this->guardSuperAdminTarget($request->user(), $user);

        return view('admin.users.form', ['user' => $user->load('roles'), 'roles' => $this->assignableRoles($request->user()), 'branches' => Branch::query()->orderBy('name')->get()]);
    }

    public function update(Request $request, User $user, SettingsService $settings)
    {
        $this->authorizePermission('users.update');
        $actor = $request->user();
        $this->guardSuperAdminTarget($actor, $user);
        $data = $this->validated($request, $user, $settings);
        $old = ['roles' => $user->roles()->pluck('slug')->all(), 'branch_id' => $user->branch_id, 'is_active' => $user->is_active];

        $superId = Role::query()->where('slug', Role::SUPER_ADMIN)->value('id');
        if ($user->isSuperAdmin() && ! in_array($superId, $data['roles']) && $this->activeSuperAdmins() <= 1) {
            return back()->with('error', 'Tidak dapat mencabut role Super Admin dari Super Admin terakhir.');
        }
        if ($user->id === $actor->id && ! ($data['is_active'] ?? true)) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }
        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            $user->roles()->sync($data['roles']);
        });
        $user->flushPermissionCache();
        AuditLogger::log('user.updated', $user, $old, ['roles' => $user->roles()->pluck('slug')->all(), 'branch_id' => $user->branch_id, 'is_active' => $user->is_active]);

        return redirect()->route('admin.users.index')->with('success', 'User diperbarui.');
    }

    public function toggle(Request $request, User $user)
    {
        $actor = $request->user();
        $this->guardSuperAdminTarget($actor, $user);
        if ($user->id === $actor->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        if ($user->is_active && $user->isSuperAdmin() && $this->activeSuperAdmins() <= 1) {
            return back()->with('error', 'Super Admin aktif terakhir tidak dapat dinonaktifkan.');
        }
        $user->update(['is_active' => ! $user->is_active]);
        if (! $user->is_active) {
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        AuditLogger::log($user->is_active ? 'user.activated' : 'user.deactivated', $user);

        return back()->with('success', 'Status user diperbarui.');
    }

    private function validated(Request $request, ?User $user, SettingsService $settings): array
    {
        $allowed = $this->assignableRoles($request->user())->pluck('id')->all();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::in($allowed)],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(max(8, $settings->int('password_min_length', 8)))->letters()->numbers()],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['roles'] = array_map('intval', $data['roles']);

        return $data;
    }

    /** Non-Super Admin tidak pernah dapat menetapkan role Super Admin (mencegah eskalasi hak). */
    private function assignableRoles(User $actor)
    {
        return Role::query()->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('slug', '!=', Role::SUPER_ADMIN))->orderBy('name')->get();
    }

    private function guardSuperAdminTarget(User $actor, User $target): void
    {
        abort_if($target->isSuperAdmin() && ! $actor->isSuperAdmin(), 403, 'Akun Super Admin hanya dapat diubah oleh Super Admin.');
    }

    private function activeSuperAdmins(): int
    {
        return User::query()->where('is_active', true)->whereHas('roles', fn ($q) => $q->where('slug', Role::SUPER_ADMIN))->count();
    }
}
