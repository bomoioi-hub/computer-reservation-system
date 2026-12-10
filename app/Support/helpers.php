<?php

use App\Domain\Support\Money;
use App\Domain\Support\SettingsService;
use Illuminate\Support\Carbon;

if (! function_exists('crs_money')) {
    function crs_money(string|int|float|null $amount, ?string $currency = null): string
    {
        return Money::format($amount, $currency ?? (string) app(SettingsService::class)->get('currency', 'IDR'));
    }
}

if (! function_exists('crs_date')) {
    function crs_date(mixed $date, bool $time = false): string
    {
        if (! $date) {
            return '-';
        }
        $format = (string) app(SettingsService::class)->get('date_format', 'd M Y');

        return Carbon::parse($date)->format($time ? $format.' H:i' : $format);
    }
}
