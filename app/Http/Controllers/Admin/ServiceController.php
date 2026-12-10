<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Support\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Location;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePermission('services.view');
        $services = Service::query()->with(['category', 'location', 'branch'])->withCount('schedules')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('code', 'like', '%'.$request->q.'%')))
            ->when($request->filled('category'), fn ($q) => $q->where('service_category_id', $request->category))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('services.index', ['services' => $services, 'categories' => ServiceCategory::query()->orderBy('name')->get()]);
    }

    public function create()
    {
        $this->authorizePermission('services.create');

        return view('services.form', $this->formData(new Service(['status' => 'active', 'fulfillment_type' => 'ticket', 'default_capacity' => 10, 'default_duration_minutes' => 60, 'max_per_booking' => 10])));
    }

    public function store(Request $request)
    {
        $this->authorizePermission('services.create');
        $service = Service::query()->create($this->validated($request));
        $this->storeImages($request, $service);
        AuditLogger::log('service.created', $service, [], $service->only(['code', 'name', 'base_price']));

        return redirect()->route('services.index')->with('success', 'Layanan dibuat.');
    }

    public function edit(Service $service)
    {
        $this->authorizePermission('services.update');

        return view('services.form', $this->formData($service->load('images')));
    }

    public function update(Request $request, Service $service)
    {
        $this->authorizePermission('services.update');
        $old = $service->only(['name', 'base_price', 'status']);
        $service->update($this->validated($request, $service));
        $this->storeImages($request, $service);
        AuditLogger::log('service.updated', $service, $old, $service->only(['name', 'base_price', 'status']));

        return redirect()->route('services.index')->with('success', 'Layanan diperbarui. Harga baru tidak memengaruhi booking yang sudah ada (snapshot).');
    }

    public function destroy(Service $service)
    {
        $this->authorizePermission('services.delete');
        if ($service->schedules()->exists()) {
            $service->update(['status' => 'inactive']);

            return back()->with('success', 'Layanan memiliki jadwal/riwayat sehingga dinonaktifkan (tidak dihapus).');
        }
        AuditLogger::log('service.deleted', $service, $service->only(['code', 'name']));
        $service->delete();

        return back()->with('success', 'Layanan dihapus.');
    }

    public function destroyImage(Service $service, ServiceImage $image)
    {
        $this->authorizePermission('services.update');
        abort_unless($image->service_id === $service->id, 404);
        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('success', 'Gambar dihapus.');
    }

    private function formData(Service $service): array
    {
        return [
            'service' => $service,
            'categories' => ServiceCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::query()->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request, ?Service $service = null): array
    {
        $request->merge(['code' => strtoupper((string) $request->input('code'))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_]+$/', Rule::unique('services', 'code')->ignore($service?->id)],
            'name' => ['required', 'string', 'max:150'],
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'default_capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'default_duration_minutes' => ['required', 'integer', 'min:5', 'max:43200'],
            'fulfillment_type' => ['required', Rule::in(['ticket', 'voucher'])],
            'max_per_booking' => ['required', 'integer', 'min:1', 'max:100'],
            'rules_text' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(['active', 'inactive', 'draft'])],
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);
        $data['code'] = strtoupper($data['code']);
        $data['rules'] = array_values(array_filter(array_map('trim', explode("\n", (string) ($data['rules_text'] ?? '')))));
        unset($data['rules_text'], $data['images']);

        return $data;
    }

    private function storeImages(Request $request, Service $service): void
    {
        foreach ((array) $request->file('images', []) as $i => $file) {
            $service->images()->create(['path' => $file->store('services', 'public'), 'sort_order' => $service->images()->count() + $i]);
        }
    }
}
