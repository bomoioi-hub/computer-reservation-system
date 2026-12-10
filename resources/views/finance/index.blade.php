@extends('layouts.app', ['title' => 'Keuangan'])
@section('content')
<x-page-head title="Dashboard Finance" :subtitle="'Periode '.crs_date($from).' – '.crs_date($to)">
    <form class="d-flex gap-2"><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"><button class="btn btn-outline-primary">Terapkan</button></form>
</x-page-head>
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Pembayaran Diterima" icon="cash-coin" :value="crs_money($stats['received'])" :hint="$stats['count'].' transaksi'" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Pending Payments" icon="hourglass-split" :value="crs_money($stats['pending'])" :hint="$stats['awaiting'].' menunggu verifikasi'" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Refund Dieksekusi" icon="arrow-counterclockwise" :value="crs_money($stats['refunded'])" :hint="$stats['refund_queue'].' refund dalam antrean'" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Penerimaan Bersih" icon="graph-up" :value="crs_money($net)" :hint="'Komisi agen tertunda: '.crs_money($stats['commission'])" /></div>
</div>
@if ($stats['late_paid'])<div class="alert alert-danger">{{ $stats['late_paid'] }} booking kedaluwarsa memiliki dana masuk (pembayaran terlambat) dan perlu ditindaklanjuti.</div>@endif
<div class="row g-3 mb-3">
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Settlement per Metode</div><div class="table-responsive"><table class="table"><thead><tr><th>Metode</th><th class="text-end">Transaksi</th><th class="text-end">Total</th></tr></thead><tbody>
        @forelse ($settlement as $s)<tr><td>{{ $s->method }}</td><td class="text-end">{{ $s->c }}</td><td class="text-end">{{ crs_money($s->total) }}</td></tr>@empty<tr><td colspan="3"><x-empty /></td></tr>@endforelse
    </tbody></table></div></div></div>
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Revenue Harian</div><div class="card-body"><canvas id="rev" height="130"></canvas></div></div></div>
</div>
<div class="row g-3">
    <div class="col-lg-6"><div class="card"><div class="card-header d-flex justify-content-between"><span>Menunggu Verifikasi</span><a class="small fw-normal" href="{{ route('payments.index', ['status' => 'awaiting_verification']) }}">Semua</a></div><ul class="list-group list-group-flush">
        @forelse ($awaiting as $p)<li class="list-group-item bg-transparent d-flex justify-content-between"><span><a class="mono" href="{{ route('bookings.show', $p->booking) }}">{{ $p->booking->reference }}</a><div class="small text-muted">{{ $p->booking->customer->name }} · {{ $p->method }}</div></span><strong>{{ crs_money($p->amount) }}</strong></li>@empty<li class="list-group-item"><x-empty text="Tidak ada antrean." icon="check2-all" /></li>@endforelse
    </ul></div></div>
    <div class="col-lg-6"><div class="card mb-3"><div class="card-header d-flex justify-content-between"><span>Antrean Refund</span><a class="small fw-normal" href="{{ route('refunds.index') }}">Semua</a></div><ul class="list-group list-group-flush">
        @forelse ($refunds as $r)<li class="list-group-item bg-transparent d-flex justify-content-between"><span class="mono">{{ $r->reference }}<div class="small text-muted">{{ $r->booking->customer->name }}</div></span><span><x-status :status="$r->status" /> {{ crs_money($r->amount_approved ?? $r->amount_requested) }}</span></li>@empty<li class="list-group-item"><x-empty text="Tidak ada antrean." icon="check2-all" /></li>@endforelse
    </ul></div>
    <div class="card"><div class="card-header">Rekonsiliasi</div><div class="card-body">
        @if ($mismatch->isEmpty())<div class="text-success"><i class="bi bi-check-circle"></i> Seluruh total pembayaran booking cocok dengan transaksi pembayaran lunas.</div>
        @else<div class="text-danger mb-2">{{ $mismatch->count() }} booking tidak cocok:</div>@foreach ($mismatch as $m)<div class="small mono">{{ $m->reference }}: booking {{ $m->paid_total }} ≠ pembayaran {{ $m->payments_sum }}</div>@endforeach @endif
    </div></div></div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
const p = getComputedStyle(document.documentElement).getPropertyValue('--crs-primary').trim();
new Chart(document.getElementById('rev'), { type: 'bar', data: { labels: @json($daily->pluck('d')), datasets: [{ label: 'Diterima', data: @json($daily->pluck('total')->map(fn ($v) => (float) $v)), backgroundColor: p, borderRadius: 4 }] },
    options: { plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => crsMoney(c.raw) } } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { callback: v => (v / 1e6).toFixed(1) + ' jt' } } } } });
</script>
@endpush
