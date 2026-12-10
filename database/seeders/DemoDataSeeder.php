<?php

namespace Database\Seeders;

use App\Domain\Inventory\ScheduleService;
use App\Domain\Payment\PaymentService;
use App\Domain\Refund\CancellationService;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Reservation\ReservationService;
use App\Domain\Support\SettingsService;
use App\Domain\Ticketing\TicketService;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Partner;
use App\Models\PricingRule;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * DATA CONTOH (fiktif) untuk demo & pengujian manual. Jangan dipakai di produksi.
 * Riwayat transaksi dibangkitkan melalui engine asli (bukan insert langsung) dengan memundurkan jam sistem,
 * sehingga inventori, status, pembayaran, dan tiket konsisten.
 */
class DemoDataSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'password';

    public function run(): void
    {
        $company = Company::query()->firstOrCreate(['code' => 'DEMO'], ['name' => 'PT Contoh Reservasi Nusantara', 'email' => 'info@contoh.test', 'phone' => '061-0000000', 'address' => 'Jl. Contoh No. 1, Medan']);
        $branches = collect([['MDN', 'Cabang Medan', 'Medan'], ['JKT', 'Cabang Jakarta', 'Jakarta']])
            ->map(fn ($b) => Branch::query()->firstOrCreate(['code' => $b[0]], ['company_id' => $company->id, 'name' => $b[1], 'city' => $b[2]]));

        $users = [];
        $roleUsers = [
            Role::ADMINISTRATOR => ['Admin Demo', 'admin@crs.test', null],
            Role::MANAGER => ['Manager Demo', 'manager@crs.test', null],
            Role::RESERVATION_OFFICER => ['Reservasi Demo', 'reservasi@crs.test', 0],
            Role::TICKETING_OFFICER => ['Ticketing Demo', 'ticketing@crs.test', 0],
            Role::FINANCE_OFFICER => ['Finance Demo', 'finance@crs.test', null],
            Role::CASHIER => ['Kasir Demo', 'kasir@crs.test', 0],
            Role::CUSTOMER_SERVICE => ['CS Demo', 'cs@crs.test', 1],
            Role::AGENT => ['Agen Demo', 'agen@crs.test', 0],
            Role::PARTNER => ['Partner Demo', 'partner@crs.test', null],
            Role::CUSTOMER => ['Pelanggan Demo', 'customer@crs.test', null],
        ];
        foreach ($roleUsers as $slug => [$name, $email, $branchIdx]) {
            $user = User::query()->firstOrCreate(['email' => $email], [
                'name' => $name, 'password' => self::DEMO_PASSWORD,
                'branch_id' => $branchIdx === null ? null : $branches[$branchIdx]->id,
            ]);
            $user->roles()->syncWithoutDetaching([Role::query()->where('slug', $slug)->value('id')]);
            $users[$slug] = $user;
        }

        $agent = Agent::query()->firstOrCreate(['code' => 'AGT-001'], ['user_id' => $users[Role::AGENT]->id, 'branch_id' => $branches[0]->id, 'name' => 'Agen Demo', 'email' => 'agen@crs.test', 'commission_rate' => 5]);
        Partner::query()->firstOrCreate(['code' => 'PTN-001'], ['user_id' => $users[Role::PARTNER]->id, 'name' => 'Mitra Operator Demo', 'type' => 'operator']);

        $customers = collect([
            ['CUS-0001', 'Pelanggan Demo', 'customer@crs.test', $users[Role::CUSTOMER]->id],
            ['CUS-0002', 'Budi Santoso', 'budi@contoh.test', null],
            ['CUS-0003', 'Siti Aminah', 'siti@contoh.test', null],
            ['CUS-0004', 'Rina Hasibuan', 'rina@contoh.test', null],
            ['CUS-0005', 'Andi Pratama', 'andi@contoh.test', null],
            ['CUS-0006', 'Dewi Lestari', 'dewi@contoh.test', null],
        ])->map(fn ($c) => Customer::query()->firstOrCreate(['code' => $c[0]], ['name' => $c[1], 'email' => $c[2], 'user_id' => $c[3], 'phone' => '0812000000'.substr($c[0], -2)]));

        $cats = collect([['TOUR', 'Tur & Aktivitas'], ['SHUTTLE', 'Shuttle & Transportasi'], ['EVENT', 'Event & Workshop']])
            ->mapWithKeys(fn ($c) => [$c[0] => ServiceCategory::query()->firstOrCreate(['code' => $c[0]], ['name' => $c[1]])]);
        $locs = collect([['KNO', 'Bandara Kualanamu', 'Deli Serdang'], ['MDN-C', 'Pusat Kota Medan', 'Medan'], ['TBA', 'Danau Toba - Parapat', 'Simalungun']])
            ->mapWithKeys(fn ($l) => [$l[0] => Location::query()->firstOrCreate(['code' => $l[0]], ['name' => $l[1], 'city' => $l[2]])]);

        $services = collect([
            ['SHT-KNO', 'Shuttle Kualanamu - Medan', 'SHUTTLE', 'KNO', 75000, 14, 60, 'ticket', 0],
            ['TUR-TOBA', 'Tur Sehari Danau Toba', 'TOUR', 'TBA', 450000, 20, 600, 'ticket', 0],
            ['WS-AI', 'Workshop AI untuk UMKM', 'EVENT', 'MDN-C', 250000, 30, 180, 'voucher', 1],
        ])->map(fn ($s) => Service::query()->firstOrCreate(['code' => $s[0]], [
            'name' => $s[1], 'service_category_id' => $cats[$s[2]]->id, 'location_id' => $locs[$s[3]]->id,
            'branch_id' => $branches[$s[8]]->id, 'base_price' => $s[4], 'default_capacity' => $s[5],
            'default_duration_minutes' => $s[6], 'fulfillment_type' => $s[7], 'max_per_booking' => 10,
            'description' => 'Layanan contoh untuk demo CRS Platform.', 'status' => 'active',
        ]));

        if (PricingRule::query()->doesntExist()) {
            PricingRule::query()->create(['name' => 'Akhir pekan +15%', 'service_id' => $services[1]->id, 'type' => 'day_of_week', 'adjustment' => 'percent', 'value' => 15, 'days_of_week' => [6, 7], 'priority' => 20]);
            PricingRule::query()->create(['name' => 'Harga dinamis okupansi >= 80%', 'service_id' => $services[0]->id, 'type' => 'dynamic', 'adjustment' => 'percent', 'value' => 10, 'min_occupancy_percent' => 80, 'priority' => 50]);
            PricingRule::query()->create(['name' => 'Promo HEMAT10', 'type' => 'promotion', 'adjustment' => 'percent', 'value' => 10, 'promo_code' => 'HEMAT10', 'priority' => 10]);
            PricingRule::query()->create(['name' => 'Biaya layanan', 'type' => 'service_fee', 'adjustment' => 'fixed', 'value' => 5000, 'priority' => 10]);
            PricingRule::query()->create(['name' => 'PPN 11%', 'type' => 'tax', 'adjustment' => 'percent', 'value' => 11, 'priority' => 10]);
        }

        $this->history($services, $customers, $agent, $users);
        Carbon::setTestNow();
        $this->upcoming($services);
        app(SettingsService::class)->flush();
    }

    /** Riwayat 12 minggu melalui engine asli. */
    private function history($services, $customers, Agent $agent, array $users): void
    {
        $schedules = app(ScheduleService::class);
        $reservations = app(ReservationService::class);
        $payments = app(PaymentService::class);
        $tickets = app(TicketService::class);
        $cancels = app(CancellationService::class);
        mt_srand(42);
        $today = now()->startOfDay();

        for ($d = 84; $d >= 1; $d--) {
            $day = $today->copy()->subDays($d);
            Carbon::setTestNow($day->copy()->setTime(7, 0));
            Auth::login($users[Role::RESERVATION_OFFICER]);

            foreach ($services as $i => $service) {
                if ($i === 2 && $day->dayOfWeekIso !== 6) {
                    continue; // workshop hanya Sabtu
                }
                $schedule = $schedules->create($service, ['starts_at' => $day->copy()->setTime($i === 0 ? 16 : 9, 0)->toDateTimeString()]);
                $count = mt_rand(1, $i === 0 ? 5 : 3) + (int) floor((84 - $d) / 28);
                for ($k = 0; $k < $count; $k++) {
                    try {
                        $booking = $reservations->create([
                            'customer_id' => $customers[mt_rand(0, $customers->count() - 1)]->id,
                            'agent_id' => mt_rand(1, 5) === 1 ? $agent->id : null,
                            'channel' => ['web', 'counter', 'agent'][mt_rand(0, 2)],
                            'items' => [['schedule_id' => $schedule->id, 'quantity' => mt_rand(1, 3)]],
                            'promo_code' => mt_rand(1, 6) === 1 ? 'HEMAT10' : null,
                        ]);
                        $roll = mt_rand(1, 20);
                        if ($roll === 1) {
                            continue; // dibiarkan kedaluwarsa
                        }
                        $payments->create($booking, mt_rand(0, 1) ? 'cash' : 'bank_transfer');
                        $booking->refresh();
                        if ($booking->status === BookingStatus::PendingPayment) {
                            $p = $booking->payments()->latest('id')->first();
                            $payments->submitProof($p, UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg'));
                            Auth::login($users[Role::FINANCE_OFFICER]);
                            $payments->verify($p, true, 'Bukti transfer sesuai (data contoh)');
                            Auth::login($users[Role::RESERVATION_OFFICER]);
                        }
                        if ($roll === 2) {
                            $cancels->cancel($booking->fresh(), 'Pelanggan berhalangan (data contoh)');

                            continue;
                        }
                        $tickets->issue($booking->fresh());
                    } catch (Throwable $e) {
                        if (getenv('DEMO_DEBUG')) {
                            fwrite(STDERR, $e->getMessage()."\n");
                        }
                        // kapasitas habis: wajar pada data contoh
                    }
                }
            }
            app(ReservationService::class)->expireDue();

            // Hari layanan: validasi tiket & selesaikan.
            Carbon::setTestNow($day->copy()->setTime(20, 0));
            app(ReservationService::class)->expireDue();
            foreach (Booking::query()->where('status', BookingStatus::Ticketed->value)->whereDate('created_at', $day)->get() as $b) {
                $b->load('tickets', 'vouchers');
                $doc = $b->tickets->firstWhere('status', 'issued') ?? $b->vouchers->firstWhere('status', 'issued');
                if ($doc && mt_rand(1, 10) > 1) {
                    try {
                        $tickets->validate($doc->qr_token);
                        $reservations->complete($b->fresh());
                    } catch (Throwable) {
                    }
                }
            }
        }
        Auth::logout();
    }

    /** Jadwal 14 hari ke depan agar bisa langsung dipesan. */
    private function upcoming($services): void
    {
        $schedules = app(ScheduleService::class);
        foreach ($services as $i => $service) {
            $days = $i === 2 ? [6] : [1, 2, 3, 4, 5, 6, 7];
            $times = $i === 0 ? ['08:00', '12:00', '16:00'] : ['09:00'];
            $schedules->createRecurring($service, now()->addDay()->toDateString(), now()->addDays(14)->toDateString(), $days, $times);
        }
    }
}
