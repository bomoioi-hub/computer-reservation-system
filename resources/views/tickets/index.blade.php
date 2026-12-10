@extends('layouts.app', ['title' => 'Tiket'])
@section('content')
<x-page-head title="Tiket" subtitle="Tiket yang diterbitkan beserta statusnya">
    @can('tickets.validate')<a href="{{ route('tickets.validate') }}" class="btn btn-primary"><i class="bi bi-qr-code-scan me-1"></i>Validasi QR</a>@endcan
</x-page-head>
<div class="card">
    <div class="card-body border-bottom"><form class="filter-bar"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Nomor tiket / nama"><select name="status" class="form-select"><option value="">Semua</option>@foreach (['issued', 'used', 'cancelled', 'reissued'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter</button></form></div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Nomor</th><th>Pemegang</th><th>Layanan</th><th>Booking</th><th>Status</th></tr></thead><tbody>
    @forelse ($tickets as $t)
        <tr><td class="mono">{{ $t->number }}</td><td>{{ $t->holder_name }}</td><td>{{ $t->item->schedule->service->name }}<div class="small text-muted">{{ crs_date($t->item->schedule->starts_at, true) }}</div></td>
            <td><a href="{{ route('bookings.show', $t->booking) }}" class="mono">{{ $t->booking->reference }}</a></td><td><x-status :status="$t->status" />@if ($t->used_at)<div class="small text-muted">{{ crs_date($t->used_at, true) }}</div>@endif</td></tr>
    @empty <tr><td colspan="5"><x-empty text="Belum ada tiket." icon="ticket" /></td></tr> @endforelse
    </tbody></table></div>
    @if ($tickets->hasPages())<div class="card-body border-top">{{ $tickets->links() }}</div>@endif
</div>
@endsection
