<?php

namespace App\Domain\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pembuat nomor dokumen berdasarkan format yang diatur Super Admin.
 * Token: {Y} {y} {m} {d} {H} {RAND:n} {SEQ:n}. Keunikan dijamin oleh unique index + retry.
 */
class NumberGenerator
{
    public function __construct(private SettingsService $settings) {}

    public function make(string $formatKey, string $table, string $column): string
    {
        $format = (string) $this->settings->get($formatKey, 'X{Y}{m}{d}-{RAND:6}');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = $this->render($format, $table, $column);
            if (! DB::table($table)->where($column, $candidate)->exists()) {
                return $candidate;
            }
        }

        // Fallback yang praktis mustahil bertabrakan.
        return $this->render($format, $table, $column).'-'.strtoupper(Str::random(4));
    }

    public function render(string $format, string $table, string $column): string
    {
        $now = now();
        $out = strtr($format, [
            '{Y}' => $now->format('Y'), '{y}' => $now->format('y'), '{m}' => $now->format('m'),
            '{d}' => $now->format('d'), '{H}' => $now->format('H'),
        ]);

        // Alfabet tanpa karakter ambigu (0/O, 1/I/L).
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $out = preg_replace_callback('/\{RAND:(\d{1,2})\}/', function ($m) use ($alphabet) {
            $s = '';
            for ($i = 0; $i < (int) $m[1]; $i++) {
                $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            return $s;
        }, $out);

        return preg_replace_callback('/\{SEQ:(\d{1,2})\}/', function ($m) use ($table) {
            $next = DB::table($table)->count() + 1;

            return str_pad((string) $next, (int) $m[1], '0', STR_PAD_LEFT);
        }, $out);
    }
}
