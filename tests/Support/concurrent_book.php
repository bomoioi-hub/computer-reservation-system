<?php

/*
 * Proses pembantu untuk ConcurrentBookingTest: setiap proses OS terpisah mencoba memesan
 * pada detik yang sama sehingga benar-benar bersaing memperebutkan kunci baris database.
 * Pemakaian: php tests/Support/concurrent_book.php <schedule_id> <customer_id> <start_at_unix_float> <qty>
 */

use App\Domain\Reservation\ReservationService;
use App\Domain\Support\DomainException;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $scheduleId, $customerId, $startAt, $qty] = $argv + [4 => 1];
while (microtime(true) < (float) $startAt) {
    usleep(200);
}

try {
    $booking = $app->make(ReservationService::class)->create([
        'customer_id' => (int) $customerId,
        'items' => [['schedule_id' => (int) $scheduleId, 'quantity' => (int) $qty]],
    ]);
    echo 'OK '.$booking->reference;
} catch (DomainException $e) {
    echo 'REJECTED '.$e->errorCode;
} catch (Throwable $e) {
    echo 'ERROR '.get_class($e).': '.$e->getMessage();
}
