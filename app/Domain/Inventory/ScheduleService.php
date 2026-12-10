<?php

namespace App\Domain\Inventory;

use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Models\Schedule;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Pembuatan jadwal tunggal, berulang (recurring), dan khusus (special) beserta inventorinya. */
class ScheduleService
{
    public const MAX_RECURRING = 366;

    public function __construct(private InventoryService $inventory) {}

    public function create(Service $service, array $data): Schedule
    {
        return DB::transaction(function () use ($service, $data) {
            $start = CarbonImmutable::parse($data['starts_at']);
            $duration = (int) ($data['duration_minutes'] ?? $service->default_duration_minutes);
            $schedule = Schedule::query()->create([
                'code' => $this->code($service, $start),
                'service_id' => $service->id,
                'location_id' => $data['location_id'] ?? $service->location_id,
                'starts_at' => $start,
                'ends_at' => $start->addMinutes($duration),
                'duration_minutes' => $duration,
                'capacity' => (int) ($data['capacity'] ?? $service->default_capacity),
                'type' => $data['type'] ?? 'regular',
                'recurrence_group' => $data['recurrence_group'] ?? null,
                'status' => $data['status'] ?? 'open',
                'notes' => $data['notes'] ?? null,
            ]);
            $this->inventory->createForSchedule($schedule);

            return $schedule;
        });
    }

    /**
     * Buat jadwal berulang: setiap hari terpilih (ISO 1=Senin..7=Minggu) antara dua tanggal pada jam-jam tertentu.
     *
     * @return Collection<int, Schedule>
     */
    public function createRecurring(Service $service, string $from, string $to, array $days, array $times, array $data = []): Collection
    {
        $period = CarbonPeriod::create($from, $to);
        $days = array_map('intval', $days);
        $group = (string) Str::uuid();
        $slots = [];
        foreach ($period as $date) {
            if (! in_array($date->dayOfWeekIso, $days, true)) {
                continue;
            }
            foreach ($times as $time) {
                $slots[] = $date->format('Y-m-d').' '.$time;
            }
        }
        if (count($slots) === 0) {
            throw new DomainException('Tidak ada jadwal yang terbentuk dari pola yang dipilih.', 'empty_recurrence');
        }
        if (count($slots) > self::MAX_RECURRING) {
            throw new DomainException('Maksimal '.self::MAX_RECURRING.' jadwal per pembuatan berulang.', 'too_many_schedules');
        }

        $created = DB::transaction(fn () => collect($slots)->map(fn ($slot) => $this->create($service, $data + [
            'starts_at' => $slot, 'type' => 'recurring', 'recurrence_group' => $group,
        ])));
        AuditLogger::log('schedule.recurring_created', $service, [], ['count' => $created->count(), 'group' => $group]);

        return $created;
    }

    private function code(Service $service, CarbonImmutable $start): string
    {
        $base = $service->code.'-'.$start->format('ymdHi');
        $code = $base;
        $i = 1;
        while (Schedule::query()->where('code', $code)->exists()) {
            $code = $base.'-'.$i++;
        }

        return $code;
    }
}
