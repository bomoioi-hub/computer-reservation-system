@extends('layouts.app', ['title' => 'Dashboard'])
@section('content')
<x-page-head :title="'Halo, '.$customer->name" subtitle="Kelola booking, tiket, dan pembayaran Anda">
    <a href="{{ route('bookings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Pesan Layanan</a>
</x-page-head>
<div class="row g-3 mb-3">
    <div class="col-md-4"><x-stat label="Booking Aktif" icon="calendar-event" :value="$stats['active']" /></div>
    <div class="col-md-4"><x-stat label="Booking Selesai" icon="check2-circle" :value="$stats['completed']" /></div>
    <div class="col-md-4"><x-stat label="Total Pembayaran" icon="wallet2" :value="crs_money($stats['spent'])" /></div>
</div>
<div class="row g-3">
    <div class="col-lg-7"><div class="card"><div class="card-header">My Bookings & Riwayat</div>
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Referensi</th><th>Layanan</th><th>Status</th><th class="text-end">Total</th></tr></thead><tbody>
        @forelse ($bookings as $b)
            <tr><td><a class="mono" href="{{ route('bookings.show', $b) }}">{{ $b->reference }}</a></td><td>{{ $b->items->first()?->schedule?->service?->name }}<div class="small text-muted">{{ crs_date($b->items->first()?->schedule?->starts_at, true) }}</div></td><td><x-status :status="$b->status" /></td><td class="text-end">{{ crs_money($b->grand_total) }}</td></tr>
        @empty <tr><td colspan="4"><x-empty text="Anda belum memiliki booking." /></td></tr> @endforelse
        </tbody></table></div></div></div>
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-header">My Tickets</div><ul class="list-group list-group-flush">
            @forelse ($tickets as $t)
                <li class="list-group-item bg-transparent d-flex justify-content-between"><span><span class="mono">{{ $t->number }}</span><div class="small text-muted">{{ $t->item->schedule->service->name }} · {{ crs_date($t->item->schedule->starts_at, true) }}</div></span><a href="{{ route('tickets.pdf', $t->booking) }}" class="small">PDF</a></li>
            @empty <li class="list-group-item"><x-empty text="Belum ada tiket aktif." /></li> @endforelse
        </ul></div>
        <div class="card"><div class="card-header">My Payments</div><ul class="list-group list-group-flush">
            @forelse ($payments as $p)
                <li class="list-group-item bg-transparent d-flex justify-content-between"><span><span class="mono">{{ $p->reference }}</span><div class="small text-muted">{{ $p->method }}</div></span><span class="text-end">{{ crs_money($p->amount) }}<br><x-status :status="$p->status" /></span></li>
            @empty <li class="list-group-item"><x-empty text="Belum ada pembayaran." /></li> @endforelse
        </ul></div>
    </div>
</div>
@endsection
