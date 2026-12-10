<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Support\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Partner;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD generik berbasis definisi untuk data master sederhana.
 * Setiap resource memiliki permission view/manage sendiri dan dicatat di audit log.
 * Data yang sudah dipakai transaksi tidak dihapus, melainkan dinonaktifkan.
 */
class MasterDataController extends Controller
{
    public static function definitions(): array
    {
        $active = ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox'];
        $status = ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'], 'rules' => ['required', 'in:active,inactive'], 'list' => true];

        return [
            'service-categories' => ['model' => ServiceCategory::class, 'title' => 'Kategori Layanan', 'view' => 'services.view', 'manage' => 'services.create', 'icon' => 'tags',
                'guard' => fn ($m) => $m->services()->exists(),
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'rules' => ['required', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/'], 'unique' => true, 'list' => true],
                    ['name' => 'name', 'label' => 'Nama', 'rules' => ['required', 'max:150'], 'list' => true],
                    ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => ['nullable', 'max:255']],
                    $active,
                ]],
            'locations' => ['model' => Location::class, 'title' => 'Lokasi', 'view' => 'services.view', 'manage' => 'services.create', 'icon' => 'geo-alt',
                'guard' => fn ($m) => Service::query()->where('location_id', $m->id)->exists(),
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'rules' => ['required', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/'], 'unique' => true, 'list' => true],
                    ['name' => 'name', 'label' => 'Nama', 'rules' => ['required', 'max:150'], 'list' => true],
                    ['name' => 'city', 'label' => 'Kota', 'rules' => ['nullable', 'max:100'], 'list' => true],
                    ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => ['nullable', 'max:500']],
                    ['name' => 'latitude', 'label' => 'Latitude', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'between:-90,90']],
                    ['name' => 'longitude', 'label' => 'Longitude', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'between:-180,180']],
                    $active,
                ]],
            'companies' => ['model' => Company::class, 'title' => 'Perusahaan', 'view' => 'companies.manage', 'manage' => 'companies.manage', 'icon' => 'building',
                'guard' => fn ($m) => $m->branches()->exists(),
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'rules' => ['required', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/'], 'unique' => true, 'list' => true],
                    ['name' => 'name', 'label' => 'Nama', 'rules' => ['required', 'max:150'], 'list' => true],
                    ['name' => 'legal_name', 'label' => 'Nama Badan Hukum', 'rules' => ['nullable', 'max:150']],
                    ['name' => 'tax_number', 'label' => 'NPWP', 'rules' => ['nullable', 'max:50']],
                    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => ['nullable', 'email', 'max:150'], 'list' => true],
                    ['name' => 'phone', 'label' => 'Telepon', 'rules' => ['nullable', 'max:30']],
                    ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => ['nullable', 'max:500']],
                    $active,
                ]],
            'branches' => ['model' => Branch::class, 'title' => 'Cabang', 'view' => 'branches.manage', 'manage' => 'branches.manage', 'icon' => 'diagram-3',
                'guard' => fn ($m) => $m->bookings()->exists() || $m->users()->exists(),
                'fields' => [
                    ['name' => 'company_id', 'label' => 'Perusahaan', 'type' => 'select', 'options' => fn () => Company::query()->pluck('name', 'id')->all(), 'rules' => ['required', 'exists:companies,id'], 'list' => true, 'display' => fn ($m) => $m->company?->name],
                    ['name' => 'code', 'label' => 'Kode', 'rules' => ['required', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/'], 'unique' => true, 'list' => true],
                    ['name' => 'name', 'label' => 'Nama', 'rules' => ['required', 'max:150'], 'list' => true],
                    ['name' => 'city', 'label' => 'Kota', 'rules' => ['nullable', 'max:100'], 'list' => true],
                    ['name' => 'phone', 'label' => 'Telepon', 'rules' => ['nullable', 'max:30']],
                    ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => ['nullable', 'max:500']],
                    $active,
                ]],
            'customers' => ['model' => Customer::class, 'title' => 'Pelanggan', 'view' => 'customers.view', 'manage' => 'customers.manage', 'icon' => 'people', 'show' => 'customers.show',
                'guard' => fn ($m) => $m->bookings()->exists(),
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'rules' => ['required', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/'], 'unique' => true, 'list' => true],
                    ['name' => 'name', 'label' => 'Nama', 'rules' => ['required', 'max:150'], 'list' => true],
                    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => ['nullable', 'email', 'max:150'], 'list' => true],
                    ['name' => 'phone', 'label' => 'Telepon', 'rules' => ['nullable', 'max:30'], 'list' => true],
                    ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => ['nullable', 'max:500']],
                    ['name' => 'preferences_text', 'label' => 'Preferensi (satu per baris)', 'type' => 'textarea', 'rules' => ['nullable', 'max:1000'], 'virtual' => 'preferences'],
                    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'blacklisted' => 'Diblokir'], 'rules' => ['required', 'in:active,inactive,blacklisted'], 'list' => true],
                ]],
            'agents' => ['model' => Agent::class, 'title' => 'Agen', 'view' => 'agents.view', 'manage' => 'agents.manage', 'icon' => 'briefcase', 'module' => 'core-agents',
                'guard' => fn ($m) => $m->bookings()->exists(),
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'rules' => ['required', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/'], 'unique' => true, 'list' => true],
                    ['name' => 'name', 'label' => 'Nama', 'rules' => ['required', 'max:150'], 'list' => true],
                    ['name' => 'user_id', 'label' => 'Akun Login (role Agent)', 'type' => 'select', 'options' => fn () => User::query()->whereHas('roles', fn ($q) => $q->where('slug', 'agent'))->pluck('email', 'id')->all(), 'rules' => ['nullable', 'exists:users,id'], 'unique' => true],
                    ['name' => 'branch_id', 'label' => 'Cabang', 'type' => 'select', 'options' => fn () => Branch::query()->pluck('name', 'id')->all(), 'rules' => ['nullable', 'exists:branches,id'], 'list' => true, 'display' => fn ($m) => $m->branch?->name],
                    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => ['nullable', 'email', 'max:150']],
                    ['name' => 'phone', 'label' => 'Telepon', 'rules' => ['nullable', 'max:30']],
                    ['name' => 'commission_rate', 'label' => 'Komisi (%)', 'type' => 'number', 'rules' => ['required', 'numeric', 'between:0,100'], 'list' => true],
                    $status,
                ]],
            'partners' => ['model' => Partner::class, 'title' => 'Partner', 'view' => 'partners.view', 'manage' => 'partners.manage', 'icon' => 'handshake', 'module' => 'core-partners',
                'guard' => fn ($m) => false,
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'rules' => ['required', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/'], 'unique' => true, 'list' => true],
                    ['name' => 'name', 'label' => 'Nama', 'rules' => ['required', 'max:150'], 'list' => true],
                    ['name' => 'type', 'label' => 'Tipe', 'type' => 'select', 'options' => ['supplier' => 'Pemasok', 'operator' => 'Operator', 'reseller' => 'Reseller'], 'rules' => ['required', 'in:supplier,operator,reseller'], 'list' => true],
                    ['name' => 'user_id', 'label' => 'Akun Login (role Partner)', 'type' => 'select', 'options' => fn () => User::query()->whereHas('roles', fn ($q) => $q->where('slug', 'partner'))->pluck('email', 'id')->all(), 'rules' => ['nullable', 'exists:users,id'], 'unique' => true],
                    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => ['nullable', 'email', 'max:150']],
                    ['name' => 'phone', 'label' => 'Telepon', 'rules' => ['nullable', 'max:30']],
                    $status,
                ]],
        ];
    }

    public function index(Request $request, string $resource)
    {
        $def = $this->def($resource, 'view');
        $model = $def['model'];
        $search = $request->input('q');
        $items = $model::query()
            ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('master.index', compact('resource', 'def', 'items'));
    }

    public function create(string $resource)
    {
        $def = $this->def($resource, 'manage');

        return view('master.form', ['resource' => $resource, 'def' => $def, 'item' => new $def['model'](['is_active' => true, 'status' => 'active'])]);
    }

    public function store(Request $request, string $resource)
    {
        $def = $this->def($resource, 'manage');
        $item = $def['model']::query()->create($this->validated($request, $def));
        AuditLogger::log($resource.'.created', $item, [], $item->toArray());

        return redirect()->route('master.index', $resource)->with('success', $def['title'].' disimpan.');
    }

    public function edit(string $resource, int $id)
    {
        $def = $this->def($resource, 'manage');

        return view('master.form', ['resource' => $resource, 'def' => $def, 'item' => $def['model']::query()->findOrFail($id)]);
    }

    public function update(Request $request, string $resource, int $id)
    {
        $def = $this->def($resource, 'manage');
        $item = $def['model']::query()->findOrFail($id);
        $old = $item->toArray();
        $item->update($this->validated($request, $def, $item));
        AuditLogger::log($resource.'.updated', $item, $old, $item->fresh()->toArray());

        return redirect()->route('master.index', $resource)->with('success', $def['title'].' diperbarui.');
    }

    public function destroy(string $resource, int $id)
    {
        $def = $this->def($resource, 'manage');
        $item = $def['model']::query()->findOrFail($id);
        if (($def['guard'])($item)) {
            $item->update(array_key_exists('is_active', $item->getAttributes()) ? ['is_active' => false] : ['status' => 'inactive']);

            return back()->with('success', 'Data sudah dipakai transaksi sehingga dinonaktifkan (tidak dihapus).');
        }
        AuditLogger::log($resource.'.deleted', $item, $item->toArray());
        $item->delete();

        return back()->with('success', 'Data dihapus.');
    }

    private function def(string $resource, string $ability): array
    {
        $def = self::definitions()[$resource] ?? abort(404);
        $this->authorizePermission($def[$ability]);
        if (isset($def['module'])) {
            abort_unless(AppServiceProvider::moduleActive($def['module']), 403, 'Modul tidak aktif.');
        }

        return $def;
    }

    private function validated(Request $request, array $def, ?Model $item = null): array
    {
        if ($request->filled('code')) {
            $request->merge(['code' => strtoupper((string) $request->input('code'))]);
        }
        $rules = [];
        $table = (new $def['model'])->getTable();
        foreach ($def['fields'] as $f) {
            $r = $f['rules'] ?? ['nullable'];
            if (! empty($f['unique'])) {
                $r[] = Rule::unique($table, $f['name'])->ignore($item?->id);
            }
            if (($f['type'] ?? '') === 'checkbox') {
                $r = ['nullable', 'boolean'];
            }
            $rules[$f['name']] = $r;
        }
        $data = $request->validate($rules);
        foreach ($def['fields'] as $f) {
            if (($f['type'] ?? '') === 'checkbox') {
                $data[$f['name']] = $request->boolean($f['name']);
            }
            if (isset($f['virtual'])) {
                $data[$f['virtual']] = array_values(array_filter(array_map('trim', explode("\n", (string) ($data[$f['name']] ?? '')))));
                unset($data[$f['name']]);
            }
            if (($f['name'] ?? '') === 'code' && isset($data['code'])) {
                $data['code'] = strtoupper($data['code']);
            }
        }

        return $data;
    }
}
