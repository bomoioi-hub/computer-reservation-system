@extends('layouts.app', ['title' => 'Jadwal'])
@section('content')
<x-page-head title="Jadwal" subtitle="Jadwal layanan beserta kapasitas real-time">
    @can('schedules.manage')<a href="{{ route('schedules.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat Jadwal</a>@endcan
</x-page-head>
<div class="card">
    <div class="card-body border-bottom"><form class="filter-bar"><select name="service" class="form-select"><option value="">Semua layanan</option>@foreach ($services as $s)<option value="{{ $s->id }}" @selected(request('service') == $s->id)>{{ $s->name }}</option>@endforeach</select><input type="date" name="date" value="{{ request('date') }}" class="form-control"><select name="status" class="form-select"><option value="">Semua status</option>@foreach (['open', 'closed', 'cancelled', 'completed'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select><div class="form-check align-self-center ms-1"><input class="form-check-input" type="checkbox" name="past" value="1" id="past" @checked(request('past'))><label for="past" class="form-check-label small">Termasuk lampau</label></div><button class="btn btn-outline-primary">Filter</button></form></div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Kode</th><th>Layanan</th><th>Waktu</th><th>Tipe</th><th style="width:200px">Kapasitas</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse ($schedules as $s)
        @php $inv = $s->inventory; $avail = $inv?->available() ?? 0; @endphp
        <tr><td class="mono small">{{ $s->code }}</td><td>{{ $s->service->name }}</td><td>{{ crs_date($s->starts_at, true) }}<div class="small text-muted">{{ $s->duration_minutes }} menit</div></td><td><span class="chip">{{ $s->type }}</span></td>
            <td>@if ($inv)<div class="d-flex justify-content-between small"><span>{{ $avail }} / {{ $inv->total_capacity }} tersedia</span><span class="text-muted">{{ $inv->occupancyPercent() }}%</span></div><div class="progress mt-1"><div class="progress-bar" style="width:{{ $inv->occupancyPercent() }}%"></div></div>@endif</td>
            <td><x-status :status="$s->status" /></td>
            <td class="text-end text-nowrap">@if ($inv)<a href="{{ route('inventory.show', $inv) }}" class="btn btn-sm btn-light">Inventori</a>@endif
                @can('schedules.manage')<div class="dropdown d-inline"><button class="btn btn-sm btn-light" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></button><ul class="dropdown-menu dropdown-menu-end">
                    @foreach (['open' => 'Buka', 'closed' => 'Tutup penjualan', 'completed' => 'Selesai', 'cancelled' => 'Batalkan jadwal'] as $k => $v)@if ($k !== $s->status)<li><form method="POST" action="{{ route('schedules.status', $s) }}" data-confirm="Ubah status jadwal menjadi {{ $v }}?">@csrf @method('PUT')<input type="hidden" name="status" value="{{ $k }}"><button class="dropdown-item">{{ $v }}</button></form></li>@endif @endforeach
                </ul></div>@endcan</td></tr>
    @empty <tr><td colspan="7"><x-empty text="Belum ada jadwal." icon="calendar3" /></td></tr> @endforelse
    </tbody></table></div>
    @if ($schedules->hasPages())<div class="card-body border-top">{{ $schedules->links() }}</div>@endif
</div>
@endsection
