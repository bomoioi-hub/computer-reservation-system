@extends('layouts.app', ['title' => 'Booking'])
@section('content')
<x-page-head title="Booking" subtitle="Seluruh reservasi sesuai hak akses data Anda">
    @can('bookings.create')<a href="{{ route('bookings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Booking Baru</a>@endcan
</x-page-head>
<div class="card">
    <div class="card-body border-bottom">
        <form class="filter-bar" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Referensi / nama pelanggan">
            <select name="status" class="form-select"><option value="">Semua status</option>
                @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="form-control" title="Dari tanggal">
            <input type="date" name="to" value="{{ request('to') }}" class="form-control" title="Sampai tanggal">
            <button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filter</button>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Referensi</th><th>Pelanggan</th><th>Layanan</th><th>Status</th><th class="text-end">Total</th><th class="text-end">Dibayar</th></tr></thead>
        <tbody>
        @forelse ($bookings as $b)
            <tr>
                <td><a href="{{ route('bookings.show', $b) }}" class="mono fw-medium">{{ $b->reference }}</a><div class="small text-muted">{{ crs_date($b->created_at, true) }} · {{ $b->channel }}</div></td>
                <td>{{ $b->customer->name }}</td>
                <td class="small">{{ $b->items->pluck('service.name')->implode(', ') }}</td>
                <td><x-status :status="$b->status" />@if ($b->expires_at && $b->expires_at->isFuture())<div class="small text-muted">s.d. {{ $b->expires_at->format('H:i') }}</div>@endif</td>
                <td class="text-end">{{ crs_money($b->grand_total) }}</td>
                <td class="text-end">{{ crs_money($b->paid_total) }}</td>
            </tr>
        @empty <tr><td colspan="6"><x-empty text="Tidak ada booking yang cocok." /></td></tr> @endforelse
        </tbody>
    </table></div>
    @if ($bookings->hasPages())<div class="card-body border-top">{{ $bookings->links() }}</div>@endif
</div>
@endsection
