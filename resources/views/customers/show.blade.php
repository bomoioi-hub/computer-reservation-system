@extends('layouts.app', ['title' => $customer->name])
@section('content')
<x-page-head :title="$customer->name" :subtitle="$customer->code">
    @can('customers.manage')<a href="{{ route('master.edit', ['customers', $customer->id]) }}" class="btn btn-outline-primary">Ubah</a>@endcan
</x-page-head>
<div class="row g-3 mb-3">
    <div class="col-md-4"><x-stat label="Total Booking" :value="$totals['count']" icon="journal-text" /></div>
    <div class="col-md-4"><x-stat label="Total Dibayar" :value="crs_money($totals['paid'])" icon="cash" /></div>
    <div class="col-md-4"><x-stat label="Total Refund" :value="crs_money($totals['refunded'])" icon="arrow-counterclockwise" /></div>
</div>
<div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header">Profil & Kontak</div><div class="card-body">
        <dl class="kv" style="grid-template-columns:100px 1fr"><dt>Email</dt><dd>{{ $customer->email ?? '-' }}</dd><dt>Telepon</dt><dd>{{ $customer->phone ?? '-' }}</dd><dt>Alamat</dt><dd>{{ $customer->address ?? '-' }}</dd><dt>Status</dt><dd><x-status :status="$customer->status" /></dd><dt>Akun login</dt><dd>{{ $customer->user_id ? 'Ya' : 'Tidak' }}</dd></dl>
        <div class="mt-3"><div class="form-label">Preferensi</div>@forelse ($customer->preferences ?? [] as $p)<span class="chip me-1 mb-1">{{ $p }}</span>@empty<span class="text-muted small">-</span>@endforelse</div>
    </div></div></div>
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header">Riwayat Reservasi</div><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Referensi</th><th>Layanan</th><th>Status</th><th class="text-end">Total</th></tr></thead><tbody>
            @forelse ($bookings as $b)<tr><td><a class="mono" href="{{ route('bookings.show', $b) }}">{{ $b->reference }}</a><div class="small text-muted">{{ crs_date($b->created_at) }}</div></td><td>{{ $b->items->pluck('service.name')->implode(', ') }}</td><td><x-status :status="$b->status" /></td><td class="text-end">{{ crs_money($b->grand_total) }}</td></tr>
            @empty<tr><td colspan="4"><x-empty /></td></tr>@endforelse</tbody></table></div>
            @if ($bookings->hasPages())<div class="card-body border-top">{{ $bookings->links() }}</div>@endif</div>
        <div class="card"><div class="card-header">Riwayat Pembayaran</div><div class="table-responsive"><table class="table"><thead><tr><th>Referensi</th><th>Metode</th><th>Status</th><th class="text-end">Nominal</th></tr></thead><tbody>
            @forelse ($payments as $p)<tr><td class="mono">{{ $p->reference }}</td><td>{{ $p->method }}</td><td><x-status :status="$p->status" /></td><td class="text-end">{{ crs_money($p->amount) }}</td></tr>@empty<tr><td colspan="4"><x-empty /></td></tr>@endforelse
        </tbody></table></div></div>
    </div>
</div>
@endsection
