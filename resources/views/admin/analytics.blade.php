@extends('layouts.app', ['title' => 'AI & Analitik'])
@section('content')
<x-page-head title="AI & Analytics" subtitle="Modul tambahan — sistem tetap berjalan penuh tanpa modul ini" />
@if (! $enabled)
    <div class="card"><x-empty text="Modul AI & Analytics belum aktif. Aktifkan di Module Manager." icon="toggle-off" /></div>
@else
<div class="row g-3">
    @foreach (['bookings' => ['Demand Forecasting', 'booking / minggu', $bookings], 'revenue' => ['Revenue Prediction (baseline)', 'revenue / minggu', $revenue]] as $key => [$title, $unit, $r])
    <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between"><span>{{ $title }}</span>@if ($r['active'])<span class="badge badge-soft-success">AKTIF</span>@else<span class="badge badge-soft-secondary">BELUM AKTIF</span>@endif</div><div class="card-body">
        @if (! $r['active'])
            <x-empty :text="$r['reason']" icon="hourglass" />
        @else
            <div class="row g-2 mb-3">
                <div class="col-6"><div class="small text-muted">Prakiraan minggu {{ crs_date($r['forecast']['week_start']) }}</div><div class="fs-4 fw-semibold">{{ $key === 'revenue' ? crs_money($r['forecast']['value']) : number_format($r['forecast']['value'], 1, ',', '.') }}</div><div class="small text-muted">{{ $r['method'] }}</div></div>
                <div class="col-6"><div class="small text-muted">Evaluasi (backtest {{ $r['metrics']['holdout_weeks'] }} minggu)</div>
                    <div class="small">MAE: <strong>{{ $key === 'revenue' ? crs_money($r['metrics']['mae']) : $r['metrics']['mae'] }}</strong></div>
                    <div class="small">MAPE: <strong>{{ $r['metrics']['mape'] !== null ? $r['metrics']['mape'].'%' : '-' }}</strong></div>
                    <div class="small text-muted">Naive MAE: {{ $key === 'revenue' ? crs_money($r['metrics']['naive_mae']) : $r['metrics']['naive_mae'] }} {{ $r['metrics']['mae'] < $r['metrics']['naive_mae'] ? '(model lebih baik)' : '(model belum mengungguli naive)' }}</div></div>
            </div>
            <canvas id="c_{{ $key }}" height="140"></canvas>
        @endif
    </div></div></div>
    @endforeach
</div>
<div class="card mt-3"><div class="card-header">Fitur yang direncanakan</div><div class="card-body">@foreach ($planned as $p)<span class="chip me-1 mb-1"><i class="bi bi-hourglass-split"></i>{{ $p }} — belum aktif</span>@endforeach
    <div class="small text-muted mt-2">Fitur ini tidak menampilkan angka apa pun sampai model dilatih, dievaluasi dengan data historis, dan metriknya tersedia. Tidak ada prediksi palsu.</div></div></div>
@endif
@endsection
@if ($enabled)
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
const p = getComputedStyle(document.documentElement).getPropertyValue('--crs-primary').trim();
@foreach (['bookings' => $bookings, 'revenue' => $revenue] as $key => $r)
@if ($r['active'])
new Chart(document.getElementById('c_{{ $key }}'), { type: 'line', data: { labels: [...@json(array_keys($r['weeks'])), 'Prakiraan'],
    datasets: [{ label: 'Aktual', data: @json(array_values($r['weeks'])), borderColor: p, tension: .25, pointRadius: 2 },
               { label: 'Prakiraan', data: [...Array({{ count($r['weeks']) - 1 }}).fill(null), {{ end($r['weeks']) }}, {{ $r['forecast']['value'] }}], borderColor: p, borderDash: [5, 4], pointRadius: 3 }] },
    options: { plugins: { legend: { display: false } }, scales: { x: { ticks: { maxTicksLimit: 6 } }, y: { beginAtZero: true } } } });
@endif
@endforeach
</script>
@endpush
@endif
