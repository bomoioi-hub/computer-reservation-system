<?php

namespace App\Console\Commands;

use App\Domain\Reservation\ReservationService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'crs:expire-bookings';

    protected $description = 'Kedaluwarsakan booking yang melewati batas waktu pembayaran dan kembalikan kapasitasnya';

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->expireDue();
        $this->info("{$count} booking kedaluwarsa diproses.");

        return self::SUCCESS;
    }
}
