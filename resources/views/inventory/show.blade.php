@extends('layouts.app', ['title' => 'Inventori'])
@section('content')
<x-page-head :title="$inventory->schedule->service->name" :subtitle="crs_date($inventory->schedule->starts_at, true).' · '.$inventory->schedule->code"><a href="{{ route('inventory.index') }}" class="btn btn-light">Kembali</a></x-page-head>
<div class="row g-3 mb-3">
    @foreach (['Total' => $inventory->total_capacity, 'Available' => $inventory->available(), 'Temporarily Held' => $inventory->held_capacity, 'Reserved' => $inventory->reserved_capacity, 'Used' => $inventory->used_capacity, 'Blocked' => $inventory->blocked_capacity] as $l => $v)
        <div class="col-6 col-md-4 col-xl-2"><x-stat :label="$l" :value="$v" /></div>
    @endforeach
</div>
<div class="row g-3">
    @can('inventory.manage')
    <div class="col-lg-4"><div class="card"><div class="card-header">Penyesuaian</div><div class="card-body">
        <form method="POST" action="{{ route('inventory.adjust', $inventory) }}" data-confirm="Terapkan penyesuaian inventori?">@csrf
            <div class="mb-2"><label class="form-label">Aksi</label><select name="action" class="form-select"><option value="block">Blokir kapasitas</option><option value="unblock">Lepas blokir</option><option value="set_total">Ubah total kapasitas</option></select></div>
            <div class="mb-2"><label class="form-label">Jumlah / total baru</label><input type="number" min="1" name="quantity" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Catatan</label><input name="notes" class="form-control"></div>
            <button class="btn btn-primary w-100">Terapkan</button>
        </form>
        <div class="small text-muted mt-2">Seluruh mutasi memakai penguncian baris (SELECT … FOR UPDATE) dan dicatat.</div>
    </div></div></div>
    @endcan
    <div class="col-lg-8"><div class="card"><div class="card-header">Transaksi Inventori</div><div class="table-responsive"><table class="table"><thead><tr><th>Waktu</th><th>Tipe</th><th class="text-end">Qty</th><th>Booking</th><th>Snapshot (T/H/R/U/B)</th><th>Catatan</th></tr></thead><tbody>
        @forelse ($transactions as $t)<tr><td class="small">{{ crs_date($t->created_at, true) }}</td><td><span class="chip">{{ $t->type }}</span></td><td class="text-end">{{ $t->quantity }}</td><td class="small">{{ $t->booking_id ? \App\Models\Booking::find($t->booking_id)?->reference : '-' }}</td>
            <td class="mono small">{{ implode('/', array_values($t->snapshot ?? [])) }}</td><td class="small">{{ $t->notes }}</td></tr>
        @empty<tr><td colspan="6"><x-empty /></td></tr>@endforelse
    </tbody></table></div>@if ($transactions->hasPages())<div class="card-body border-top">{{ $transactions->links() }}</div>@endif</div></div>
</div>
@endsection
