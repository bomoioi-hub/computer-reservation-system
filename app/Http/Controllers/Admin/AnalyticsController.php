<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Analytics\DemandForecaster;
use App\Http\Controllers\Controller;
use App\Models\Module;

/** AI & Analytics: hanya menampilkan prediksi bila modul aktif DAN data historis cukup (tanpa prediksi palsu). */
class AnalyticsController extends Controller
{
    public function __invoke(DemandForecaster $forecaster)
    {
        $module = Module::query()->where('code', 'addon-ai-analytics')->first();
        $enabled = (bool) $module?->isActive();

        return view('admin.analytics', [
            'module' => $module,
            'enabled' => $enabled,
            'bookings' => $enabled ? $forecaster->weekly('bookings') : null,
            'revenue' => $enabled ? $forecaster->weekly('revenue') : null,
            'planned' => ['Revenue Prediction (model ML)', 'Occupancy Prediction', 'Cancellation Prediction', 'Customer Segmentation', 'Fraud Detection', 'Service Recommendation'],
        ]);
    }
}
