@extends('layouts.app', ['title' => 'Inventori'])
@section('content')
<x-page-head title="Inventori" subtitle="Total · Available · Reserved · Temporarily Held · Blocked · Used" />
<div class="card">
    <div class="card-body border-bottom"><form class="filter-bar"><select name="service" class="form-select"><option value="">Semua layanan</option>@foreach ($services as $s)<option value="{{ $s->id }}" @selected(request('service') == $s->id)>{{ $s->name }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter</button></form></div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Jadwal</th><th class="text-end">Total</th><th class="text-end">Available</th><th class="text-end">Held</th><th class="text-end">Reserved</th><th class="text-end">Used</th><th class="text-end">Blocked</th><th></th></tr></thead><tbody>
    @forelse ($inventories as $i)
        <tr><td>{{ $i->schedule->service->name }}<div class="small text-muted">{{ crs_date($i->schedule->starts_at, true) }}</div></td>
            <td class="text-end">{{ $i->total_capacity }}</td><td class="text-end fw-semibold {{ $i->available() === 0 ? 'text-danger' : 'text-success' }}">{{ $i->available() }}</td><td class="text-end">{{ $i->held_capacity }}</td><td class="text-end">{{ $i->reserved_capacity }}</td><td class="text-end">{{ $i->used_capacity }}</td><td class="text-end">{{ $i->blocked_capacity }}</td>
            <td class="text-end"><a href="{{ route('inventory.show', $i) }}" class="btn btn-sm btn-light">Detail</a></td></tr>
    @empty <tr><td colspan="8"><x-empty text="Belum ada inventori untuk jadwal mendatang." icon="stack" /></td></tr> @endforelse
    </tbody></table></div>
    @if ($inventories->hasPages())<div class="card-body border-top">{{ $inventories->links() }}</div>@endif
</div>
@endsection
