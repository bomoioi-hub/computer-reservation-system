<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Inventory\ScheduleService;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Schedule;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $schedules = Schedule::query()->with(['service', 'inventory', 'location'])
            ->when($request->filled('service'), fn ($q) => $q->where('service_id', $request->service))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('starts_at', $request->date),
                fn ($q) => $q->when(! $request->boolean('past'), fn ($x) => $x->where('starts_at', '>=', now()->startOfDay())))
            ->orderBy('starts_at')->paginate(30)->withQueryString();

        return view('schedules.index', ['schedules' => $schedules, 'services' => Service::query()->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('schedules.create', ['services' => Service::query()->where('status', 'active')->orderBy('name')->get(), 'locations' => Location::query()->orderBy('name')->get()]);
    }

    public function store(Request $request, ScheduleService $schedules)
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['single', 'recurring'])],
            'service_id' => ['required', 'exists:services,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:43200'],
            'type' => ['nullable', Rule::in(['regular', 'special'])],
            'notes' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required_if:mode,single', 'nullable', 'date', 'after:now'],
            'from' => ['required_if:mode,recurring', 'nullable', 'date', 'after_or_equal:today'],
            'to' => ['required_if:mode,recurring', 'nullable', 'date', 'after_or_equal:from'],
            'days' => ['required_if:mode,recurring', 'nullable', 'array'], 'days.*' => ['integer', 'between:1,7'],
            'times' => ['required_if:mode,recurring', 'nullable', 'string', 'max:200'],
        ]);
        $service = Service::query()->findOrFail($data['service_id']);
        $common = array_filter(['location_id' => $data['location_id'] ?? null, 'capacity' => $data['capacity'] ?? null,
            'duration_minutes' => $data['duration_minutes'] ?? null, 'notes' => $data['notes'] ?? null]);

        if ($data['mode'] === 'single') {
            $schedule = $schedules->create($service, $common + ['starts_at' => $data['starts_at'], 'type' => $data['type'] ?? 'regular']);
            AuditLogger::log('schedule.created', $schedule);

            return redirect()->route('schedules.index')->with('success', 'Jadwal '.$schedule->code.' dibuat.');
        }

        $times = array_values(array_filter(array_map('trim', explode(',', $data['times']))));
        foreach ($times as $t) {
            if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t)) {
                throw new DomainException("Format jam '{$t}' tidak valid. Gunakan HH:MM dipisah koma.", 'invalid_time');
            }
        }
        $created = $schedules->createRecurring($service, $data['from'], $data['to'], $data['days'], $times, $common);

        return redirect()->route('schedules.index', ['service' => $service->id])->with('success', $created->count().' jadwal berulang dibuat.');
    }

    public function status(Request $request, Schedule $schedule)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['open', 'closed', 'cancelled', 'completed'])]]);
        if ($data['status'] === 'cancelled') {
            $active = DB::table('booking_items')->where('schedule_id', $schedule->id)->whereIn('inventory_state', ['held', 'reserved'])->exists();
            if ($active) {
                return back()->with('error', 'Jadwal masih memiliki booking aktif. Reschedule atau batalkan booking terlebih dahulu.');
            }
        }
        $old = $schedule->status;
        $schedule->update(['status' => $data['status']]);
        AuditLogger::log('schedule.status_changed', $schedule, ['status' => $old], ['status' => $data['status']]);

        return back()->with('success', 'Status jadwal diperbarui.');
    }

    /** Pencarian ketersediaan (filter jadwal, kapasitas, harga, status layanan). */
    public function availability(Request $request)
    {
        return redirect()->route('bookings.create', $request->query());
    }
}
