@extends('layouts.app', ['title' => 'Layanan'])
@section('content')
<x-page-head title="Layanan" subtitle="Katalog layanan generik yang dapat dipesan">
    @can('services.create')<a href="{{ route('services.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Layanan</a>@endcan
</x-page-head>
<div class="card">
    <div class="card-body border-bottom"><form class="filter-bar"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama/kode"><select name="category" class="form-select"><option value="">Semua kategori</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select><select name="status" class="form-select"><option value="">Semua status</option>@foreach (['active', 'inactive', 'draft'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter</button></form></div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Lokasi</th><th class="text-end">Harga Dasar</th><th>Jadwal</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse ($services as $s)
        <tr><td class="mono">{{ $s->code }}</td><td class="fw-medium">{{ $s->name }}<div class="small text-muted">{{ $s->fulfillment_type }} · kap. {{ $s->default_capacity }}</div></td><td>{{ $s->category->name }}</td><td>{{ $s->location?->name ?? '-' }}</td><td class="text-end">{{ crs_money($s->base_price) }}</td>
            <td><a href="{{ route('schedules.index', ['service' => $s->id]) }}">{{ $s->schedules_count }}</a></td><td><x-status :status="$s->status" /></td>
            <td class="text-end text-nowrap">@can('services.update')<a href="{{ route('services.edit', $s) }}" class="btn btn-sm btn-light">Ubah</a>@endcan
                @can('services.delete')<form method="POST" action="{{ route('services.destroy', $s) }}" class="d-inline" data-confirm="Hapus/nonaktifkan layanan ini?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>@endcan</td></tr>
    @empty <tr><td colspan="8"><x-empty text="Belum ada layanan." icon="box-seam" /></td></tr> @endforelse
    </tbody></table></div>
    @if ($services->hasPages())<div class="card-body border-top">{{ $services->links() }}</div>@endif
</div>
@endsection
