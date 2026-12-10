<?php

use Illuminate\Support\Facades\Schedule;

/*
| Laravel Scheduler. Di XAMPP Windows jalankan via Task Scheduler setiap menit:
|   php C:\xampp\htdocs\integrated-crs\artisan schedule:run
| atau untuk pengembangan: php artisan schedule:work
*/
Schedule::command('crs:expire-bookings')->everyMinute()->withoutOverlapping();
Schedule::command('crs:backup')->dailyAt('01:30');
Schedule::command('queue:work --stop-when-empty --tries=3')->everyMinute()->withoutOverlapping();
