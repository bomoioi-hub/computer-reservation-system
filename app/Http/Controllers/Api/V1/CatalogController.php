<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pricing\PricingEngine;
use App\Http\Controllers\Controller;
use App\Http\Resources\ScheduleResource;
use App\Http\Resources\ServiceResource;
use App\Models\Schedule;
use App\Models\Service;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function services(Request $request)
    {
        $services = Service::query()->with(['category', 'location'])->where('status', 'active')
            ->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('code', $request->category)))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->q.'%'))
            ->orderBy('name')->paginate(min(100, (int) $request->input('per_page', 20)));

        return ServiceResource::collection($services);
    }

    public function service(Service $service)
    {
        return new ServiceResource($service->load(['category', 'location']));
    }

    /** GET /api/v1/availability?service=CODE&date=YYYY-MM-DD&qty=2 */
    public function availability(Request $request)
    {
        $data = $request->validate(['service' => ['nullable', 'string'], 'date' => ['nullable', 'date'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'qty' => ['nullable', 'integer', 'min:1']]);
        $qty = (int) ($data['qty'] ?? 1);
        $schedules = Schedule::query()->with(['service', 'inventory'])
            ->where('status', 'open')->where('starts_at', '>', now())
            ->whereHas('service', fn ($q) => $q->where('status', 'active')->when($data['service'] ?? null, fn ($x, $code) => $x->where('code', $code)))
            ->when($data['date'] ?? null, fn ($q, $d) => $q->whereDate('starts_at', $d))
            ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('starts_at', '>=', $d))
            ->when($data['to'] ?? null, fn ($q, $d) => $q->whereDate('starts_at', '<=', $d))
            ->orderBy('starts_at')->limit(200)->get()
            ->filter(fn ($s) => ($s->inventory?->available() ?? 0) >= $qty)->values();

        return ScheduleResource::collection($schedules);
    }

    public function quote(Request $request, PricingEngine $engine)
    {
        $data = $request->validate(['schedule_id' => ['required', 'exists:schedules,id'], 'quantity' => ['required', 'integer', 'min:1', 'max:100'], 'promo_code' => ['nullable', 'string', 'max:40']]);

        return response()->json(['data' => $engine->quote(Schedule::query()->with(['service', 'inventory'])->findOrFail($data['schedule_id']), (int) $data['quantity'], $data['promo_code'] ?? null)->toArray()]);
    }
}
