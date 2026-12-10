<?php

namespace App\Domain\Analytics;

use App\Domain\Reservation\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;

/**
 * Peramalan permintaan (jumlah booking & pendapatan mingguan) dengan metode baseline yang transparan:
 * Moving Average 4 minggu. Model dievaluasi dengan backtest rolling one-step-ahead pada 4 minggu terakhir
 * (MAE & MAPE) dan dibandingkan dengan naive forecast (nilai minggu lalu).
 *
 * Modul TIDAK menampilkan prediksi apa pun bila data historis kurang dari MIN_WEEKS minggu berisi transaksi.
 * Ini adalah fondasi; model ML (mis. Prophet/LightGBM via layanan Python) dapat menggantikan kelas ini.
 */
class DemandForecaster
{
    public const MIN_WEEKS = 8;

    public const WINDOW = 4;

    public const HOLDOUT = 4;

    /** @return array{active:bool, reason?:string, weeks?:array, metrics?:array, forecast?:array} */
    public function weekly(string $metric = 'bookings'): array
    {
        $series = $this->series($metric);
        $nonZero = count(array_filter($series, fn ($v) => $v > 0));
        if (count($series) < self::MIN_WEEKS || $nonZero < self::MIN_WEEKS) {
            return [
                'active' => false,
                'reason' => 'Data historis belum cukup: dibutuhkan minimal '.self::MIN_WEEKS.' minggu bertransaksi, tersedia '.$nonZero.'.',
            ];
        }

        $values = array_values($series);
        $n = count($values);
        $errMa = $errNaive = $ape = [];
        for ($t = $n - self::HOLDOUT; $t < $n; $t++) {
            $ma = array_sum(array_slice($values, $t - self::WINDOW, self::WINDOW)) / self::WINDOW;
            $naive = $values[$t - 1];
            $errMa[] = abs($values[$t] - $ma);
            $errNaive[] = abs($values[$t] - $naive);
            if ($values[$t] > 0) {
                $ape[] = abs($values[$t] - $ma) / $values[$t];
            }
        }
        $next = array_sum(array_slice($values, -self::WINDOW)) / self::WINDOW;

        return [
            'active' => true,
            'method' => 'Moving Average '.self::WINDOW.' minggu',
            'weeks' => $series,
            'metrics' => [
                'mae' => round(array_sum($errMa) / count($errMa), 2),
                'mape' => $ape ? round(array_sum($ape) / count($ape) * 100, 1) : null,
                'naive_mae' => round(array_sum($errNaive) / count($errNaive), 2),
                'holdout_weeks' => self::HOLDOUT,
            ],
            'forecast' => [
                'week_start' => CarbonImmutable::now()->startOfWeek()->addWeek()->toDateString(),
                'value' => round($next, 2),
            ],
        ];
    }

    /** @return array<string, float> minggu (Senin) => nilai, 26 minggu terakhir yang sudah lengkap */
    public function series(string $metric): array
    {
        $end = CarbonImmutable::now()->startOfWeek(); // minggu berjalan tidak dihitung (belum lengkap)
        $start = $end->subWeeks(26);
        $rows = Booking::query()
            ->whereIn('status', array_merge(BookingStatus::revenueStatuses(), [BookingStatus::Cancelled->value, BookingStatus::Refunded->value, BookingStatus::RefundRequested->value]))
            ->whereNotNull('confirmed_at')
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at', 'grand_total']);

        $series = [];
        for ($w = $start; $w < $end; $w = $w->addWeek()) {
            $series[$w->toDateString()] = 0.0;
        }
        foreach ($rows as $row) {
            $key = CarbonImmutable::parse($row->created_at)->startOfWeek()->toDateString();
            if (isset($series[$key])) {
                $series[$key] += $metric === 'revenue' ? (float) $row->grand_total : 1;
            }
        }
        // Buang minggu kosong di awal (sebelum sistem dipakai).
        while ($series && reset($series) == 0.0) {
            array_shift($series);
        }

        return $series;
    }
}
