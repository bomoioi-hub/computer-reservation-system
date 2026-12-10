<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Uji balapan nyata: beberapa PROSES OS terpisah memesan kapasitas terakhir pada saat bersamaan.
 * Membutuhkan MySQL/MariaDB (SQLite tidak memiliki row-level locking). Di CI dijalankan dengan
 * service MySQL; secara lokal: DB_CONNECTION=mysql DB_DATABASE=crs_test php artisan test --filter=Concurrent
 */
class ConcurrentBookingTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Uji konkurensi membutuhkan MySQL/MariaDB.');
        }
    }

    /** @return array<string,int> hitungan hasil per jenis */
    private function race(int $scheduleId, int $processes, int $qty = 1): array
    {
        $env = [
            'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'CRS_FORCE_INSTALLED' => 'true', 'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'DB_CONNECTION' => config('database.default'),
        ];
        foreach (['host', 'port', 'database', 'username', 'password'] as $k) {
            $env['DB_'.strtoupper($k)] = (string) config('database.connections.'.config('database.default').'.'.$k);
        }

        $customers = collect(range(1, $processes))->map(fn () => $this->customer()->id);
        $startAt = microtime(true) + 3.0; // beri waktu semua proses selesai bootstrap
        $pool = $customers->map(function ($customerId) use ($scheduleId, $startAt, $qty, $env) {
            $p = new Process([PHP_BINARY, base_path('tests/Support/concurrent_book.php'), (string) $scheduleId, (string) $customerId, (string) $startAt, (string) $qty], base_path(), $env, null, 60);
            $p->start();

            return $p;
        });
        $results = $pool->map(function (Process $p) {
            $p->wait();

            return trim($p->getOutput().$p->getErrorOutput());
        });
        foreach ($results as $r) {
            $this->assertMatchesRegularExpression('/^(OK|REJECTED insufficient_capacity)/', $r, 'Hasil proses tak terduga: '.$r);
        }

        return ['ok' => $results->filter(fn ($r) => str_starts_with($r, 'OK'))->count(), 'rejected' => $results->filter(fn ($r) => str_starts_with($r, 'REJECTED'))->count()];
    }

    public function test_two_customers_racing_for_last_seat(): void
    {
        $schedule = $this->schedule(1);
        $r = $this->race($schedule->id, 2);
        $this->assertSame(['ok' => 1, 'rejected' => 1], $r);
        $inv = $this->inventoryOf($schedule);
        $this->assertSame(1, $inv->held_capacity);
        $this->assertSame(0, $inv->available());
        $this->assertSame(1, Booking::query()->count());
    }

    public function test_many_processes_never_overbook_or_go_negative(): void
    {
        $schedule = $this->schedule(5);
        $r = $this->race($schedule->id, 12);
        $this->assertSame(5, $r['ok']);
        $this->assertSame(7, $r['rejected']);
        $inv = $this->inventoryOf($schedule);
        $this->assertSame(5, $inv->held_capacity);
        $this->assertSame(0, $inv->available());
        $this->assertSame(5, (int) DB::table('inventory_transactions')->where('type', 'hold')->sum('quantity'));
    }
}
