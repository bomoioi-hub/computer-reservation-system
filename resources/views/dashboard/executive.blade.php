@extends('layouts.app', ['title' => 'Dashboard'])
@section('content')
<x-page-head title="Dashboard" :subtitle="'Ringkasan operasional '.$crs->get('company_name').' — data real-time'">
    @can('bookings.create')<a href="{{ route('bookings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Booking Baru</a>@endcan
</x-page-head>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Total Booking" icon="journal-text" :value="number_format($stats['total'], 0, ',', '.')" :hint="$stats['today'].' booking hari ini'" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Menunggu Pembayaran" icon="hourglass-split" :value="number_format($stats['pending'], 0, ',', '.')" hint="Pending & verifikasi" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Terkonfirmasi" icon="check2-circle" :value="number_format($stats['confirmed'], 0, ',', '.')" :hint="$stats['cancelled'].' dibatalkan/refund'" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Okupansi (jadwal mendatang)" icon="pie-chart" :value="$stats['occupancy'].'%'" :hint="number_format($stats['available'], 0, ',', '.').' kapasitas tersedia'" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Total Revenue" icon="cash-stack" :value="crs_money($stats['gross'])" hint="Booking terkonfirmasi s.d. selesai" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Net Revenue" icon="graph-up" :value="crs_money($stats['net'])" hint="Revenue − pajak − refund" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Pelanggan" icon="people" :value="number_format($stats['customers'], 0, ',', '.')" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Agen" icon="briefcase" :value="number_format($stats['agents'], 0, ',', '.')" /></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100"><div class="card-header d-flex justify-content-between"><span>Tren Booking & Revenue (30 hari)</span></div>
            <div class="card-body"><canvas id="trend" height="120"></canvas></div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-header">Layanan Teratas</div>
            <div class="card-body p-0">
                @forelse ($topServices as $s)
                    <div class="d-flex justify-content-between px-3 py-2 border-bottom"><div><div class="fw-medium">{{ $s->name }}</div><small class="text-muted">{{ number_format($s->qty) }} pax</small></div><div class="fw-semibold">{{ crs_money($s->total) }}</div></div>
                @empty <x-empty text="Belum ada penjualan." /> @endforelse
            </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card"><div class="card-header d-flex justify-content-between"><span>Transaksi Terbaru</span><a href="{{ route('bookings.index') }}" class="small fw-normal">Lihat semua</a></div>
            <div class="table-responsive"><table class="table table-hover">
                <thead><tr><th>Referensi</th><th>Pelanggan</th><th>Status</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                @forelse ($recent as $b)
                    <tr><td><a href="{{ route('bookings.show', $b) }}" class="mono">{{ $b->reference }}</a><div class="small text-muted">{{ crs_date($b->created_at, true) }}</div></td><td>{{ $b->customer->name }}</td><td><x-status :status="$b->status" /></td><td class="text-end">{{ crs_money($b->grand_total) }}</td></tr>
                @empty <tr><td colspan="4"><x-empty /></td></tr> @endforelse
                </tbody></table></div></div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-header">Performa Cabang</div>
            <div class="card-body p-0">
                @forelse ($branches as $br)
                    <div class="d-flex justify-content-between px-3 py-2 border-bottom"><span>{{ $br->name }} <small class="text-muted">· {{ $br->c }} booking</small></span><strong>{{ crs_money($br->total) }}</strong></div>
                @empty <x-empty text="Belum ada data cabang." /> @endforelse
            </div></div>
        <div class="card"><div class="card-header">Aktivitas User</div>
            <ul class="list-group list-group-flush">
                @forelse ($activity as $log)
                    <li class="list-group-item bg-transparent small d-flex justify-content-between"><span><strong>{{ $log->user->name ?? 'Sistem' }}</strong> · <span class="mono">{{ $log->action }}</span></span><span class="text-muted">{{ $log->created_at?->diffForHumans() }}</span></li>
                @empty <li class="list-group-item"><x-empty /></li> @endforelse
            </ul></div>
    </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
(function () {
    const primary = getComputedStyle(document.documentElement).getPropertyValue('--crs-primary').trim();
    const muted = getComputedStyle(document.documentElement).getPropertyValue('--crs-muted').trim();
    new Chart(document.getElementById('trend'), {
        data: {
            labels: @json($chart['labels']),
            datasets: [
                { type: 'bar', label: 'Booking', data: @json($chart['bookings']), backgroundColor: primary + '33', borderRadius: 4, yAxisID: 'y' },
                { type: 'line', label: 'Revenue', data: @json($chart['revenue']), borderColor: primary, backgroundColor: primary, tension: .3, pointRadius: 0, borderWidth: 2, yAxisID: 'y1' },
            ],
        },
        options: {
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { labels: { color: muted, boxWidth: 12 } }, tooltip: { callbacks: { label: c => c.dataset.label + ': ' + (c.dataset.yAxisID === 'y1' ? crsMoney(c.raw) : c.raw) } } },
            scales: {
                x: { grid: { display: false }, ticks: { color: muted, maxTicksLimit: 10 } },
                y: { beginAtZero: true, grid: { color: muted + '22' }, ticks: { color: muted, precision: 0 } },
                y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { color: muted, callback: v => (v / 1e6).toFixed(1) + ' jt' } },
            },
        },
    });
})();
</script>
@endpush
