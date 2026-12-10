@extends('layouts.app', ['title' => 'Aturan Harga'])
@section('content')
<x-page-head title="Pricing Engine" subtitle="Urutan: base price → penyesuaian harga satuan → diskon/promo → biaya layanan → pajak">
    @can('pricing.manage')<a href="{{ route('pricing-rules.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Aturan</a>@endcan
</x-page-head>
<div class="row g-3">
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Nama</th><th>Tipe</th><th>Nilai</th><th>Cakupan</th><th>Periode</th><th>Prioritas</th><th></th></tr></thead><tbody>
    @forelse ($rules as $r)
        <tr class="{{ $r->is_active ? '' : 'text-muted' }}"><td class="fw-medium">{{ $r->name }} @if (! $r->is_active)<span class="badge badge-soft-secondary">nonaktif</span>@endif @if ($r->promo_code)<div class="mono small">{{ $r->promo_code }}</div>@endif</td>
            <td class="small">{{ $labels[$r->type] ?? $r->type }}</td>
            <td>{{ $r->adjustment === 'percent' ? rtrim(rtrim(number_format($r->value, 2, ',', '.'), '0'), ',').'%' : ($r->adjustment === 'set' ? '= ' : '').crs_money($r->value) }}</td>
            <td class="small">{{ $r->service?->name ?? $r->category?->name ?? 'Semua layanan' }}@if ($r->days_of_week)<div class="text-muted">Hari: {{ implode(',', $r->days_of_week) }}</div>@endif @if ($r->min_occupancy_percent !== null)<div class="text-muted">Okupansi ≥ {{ $r->min_occupancy_percent }}%</div>@endif</td>
            <td class="small">{{ $r->starts_on ? crs_date($r->starts_on) : '∞' }} – {{ $r->ends_on ? crs_date($r->ends_on) : '∞' }}</td><td>{{ $r->priority }}</td>
            <td class="text-end text-nowrap">@can('pricing.manage')<a href="{{ route('pricing-rules.edit', $r) }}" class="btn btn-sm btn-light">Ubah</a><form method="POST" action="{{ route('pricing-rules.destroy', $r) }}" class="d-inline" data-confirm="Hapus aturan ini?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>@endcan</td></tr>
    @empty <tr><td colspan="7"><x-empty text="Belum ada aturan harga. Harga memakai base price layanan." icon="percent" /></td></tr> @endforelse
    </tbody></table></div></div></div>
    <div class="col-lg-4"><div class="card"><div class="card-header">Simulasi Harga</div><div class="card-body">
        <form method="POST" action="{{ route('pricing-rules.simulate') }}">@csrf
            <div class="mb-2"><label class="form-label">Jadwal</label><select name="schedule_id" class="form-select" required>@foreach ($schedules as $s)<option value="{{ $s->id }}" @selected(old('schedule_id') == $s->id)>{{ $s->service->name }} · {{ crs_date($s->starts_at, true) }}</option>@endforeach</select></div>
            <div class="row g-2 mb-3"><div class="col"><label class="form-label">Qty</label><input type="number" min="1" name="quantity" value="{{ old('quantity', 1) }}" class="form-control"></div><div class="col"><label class="form-label">Promo</label><input name="promo_code" value="{{ old('promo_code') }}" class="form-control"></div></div>
            <button class="btn btn-outline-primary w-100">Hitung</button>
        </form>
        @if ($q = session('quote'))
            <hr><dl class="kv small" style="grid-template-columns:120px 1fr"><dt>Harga dasar</dt><dd>{{ crs_money($q['base_price']) }}</dd><dt>Harga satuan</dt><dd>{{ crs_money($q['unit_price']) }}</dd><dt>Subtotal</dt><dd>{{ crs_money($q['subtotal']) }}</dd><dt>Diskon</dt><dd>− {{ crs_money($q['discount']) }}</dd><dt>Biaya</dt><dd>{{ crs_money($q['fee']) }}</dd><dt>Pajak</dt><dd>{{ crs_money($q['tax']) }}</dd><dt class="fw-semibold">Total</dt><dd class="fw-semibold">{{ crs_money($q['total']) }}</dd></dl>
            @foreach ($q['lines'] as $l)<div class="small text-muted">• {{ $l['name'] }}: {{ $l['amount'] }}</div>@endforeach
        @endif
    </div></div></div>
</div>
@endsection
