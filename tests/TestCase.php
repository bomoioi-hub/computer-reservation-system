<?php

namespace Tests;

use App\Domain\Inventory\ScheduleService;
use App\Domain\Reservation\ReservationService;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /** Seed role, permission & modul sebelum setiap test yang memakai RefreshDatabase. */
    protected bool $seed = true;

    protected string $seeder = DatabaseSeeder::class;

    protected function user(string $role = Role::SUPER_ADMIN, array $attributes = []): User
    {
        $user = User::query()->create($attributes + [
            'name' => Str::headline($role).' Test',
            'email' => $role.'-'.Str::random(6).'@test.local',
            'password' => 'password',
        ]);
        $user->roles()->attach(Role::query()->where('slug', $role)->value('id'));

        if ($role === Role::CUSTOMER) {
            Customer::query()->create(['code' => 'C-'.Str::random(6), 'user_id' => $user->id, 'name' => $user->name, 'email' => $user->email]);
        }

        return $user->fresh();
    }

    protected function service(array $attributes = []): Service
    {
        $category = ServiceCategory::query()->firstOrCreate(['code' => 'GEN'], ['name' => 'Umum']);

        return Service::query()->create($attributes + [
            'code' => 'SVC-'.Str::upper(Str::random(5)),
            'name' => 'Layanan Uji',
            'service_category_id' => $category->id,
            'base_price' => 100000,
            'default_capacity' => 10,
            'default_duration_minutes' => 60,
            'max_per_booking' => 10,
            'status' => 'active',
        ]);
    }

    protected function schedule(int $capacity = 10, array $serviceAttributes = [], ?string $startsAt = null): Schedule
    {
        $service = $this->service($serviceAttributes);

        return app(ScheduleService::class)->create($service, [
            'starts_at' => $startsAt ?? now()->addDays(3)->setTime(9, 0)->toDateTimeString(),
            'capacity' => $capacity,
        ]);
    }

    protected function customer(): Customer
    {
        return Customer::query()->create(['code' => 'C-'.Str::random(6), 'name' => 'Pelanggan Uji', 'email' => Str::random(5).'@cust.local']);
    }

    protected function book(Schedule $schedule, int $qty = 1, ?Customer $customer = null, array $extra = []): Booking
    {
        return app(ReservationService::class)->create($extra + [
            'customer_id' => ($customer ?? $this->customer())->id,
            'items' => [['schedule_id' => $schedule->id, 'quantity' => $qty]],
        ]);
    }

    protected function inventoryOf(Schedule $schedule): Inventory
    {
        return $schedule->inventory()->first();
    }
}
