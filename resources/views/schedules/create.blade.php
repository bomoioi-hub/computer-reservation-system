@extends('layouts.app', ['title' => 'Buat Jadwal'])
@section('content')
<x-page-head title="Buat Jadwal" subtitle="Jadwal tunggal/khusus atau berulang (recurring). Inventori dibuat otomatis."><a href="{{ route('schedules.index') }}" class="btn btn-light">Kembali</a></x-page-head>
<form method="POST" action="{{ route('schedules.store') }}" class="card" style="max-width:860px">@csrf
<div class="card-body row g-3">
    <div class="col-12"><div class="btn-group" role="group">
        <input type="radio" class="btn-check" name="mode" id="m1" value="single" @checked(old('mode', 'single') === 'single')><label class="btn btn-outline-primary" for="m1">Tunggal / Khusus</label>
        <input type="radio" class="btn-check" name="mode" id="m2" value="recurring" @checked(old('mode') === 'recurring')><label class="btn btn-outline-primary" for="m2">Berulang</label>
    </div></div>
    <div class="col-md-6"><label class="form-label">Layanan</label><select name="service_id" class="form-select" required>@foreach ($services as $s)<option value="{{ $s->id }}" @selected(old('service_id', request('service')) == $s->id)>{{ $s->name }} (kap. {{ $s->default_capacity }}, {{ $s->default_duration_minutes }} mnt)</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label">Lokasi (opsional, default lokasi layanan)</label><select name="location_id" class="form-select"><option value="">-</option>@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label">Kapasitas (kosong = default)</label><input type="number" min="1" name="capacity" value="{{ old('capacity') }}" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Durasi menit (kosong = default)</label><input type="number" min="5" name="duration_minutes" value="{{ old('duration_minutes') }}" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Catatan</label><input name="notes" value="{{ old('notes') }}" class="form-control"></div>
    <div class="col-12 mode-single"><hr><div class="row g-3"><div class="col-md-6"><label class="form-label">Tanggal & jam mulai</label><input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Tipe</label><select name="type" class="form-select"><option value="regular">Reguler</option><option value="special" @selected(old('type') === 'special')>Khusus (special)</option></select></div></div></div>
    <div class="col-12 mode-recurring"><hr><div class="row g-3">
        <div class="col-md-3"><label class="form-label">Dari tanggal</label><input type="date" name="from" value="{{ old('from', now()->toDateString()) }}" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Sampai tanggal</label><input type="date" name="to" value="{{ old('to', now()->addDays(13)->toDateString()) }}" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Jam (HH:MM, pisahkan koma)</label><input name="times" value="{{ old('times', '08:00, 13:00') }}" class="form-control"></div>
        <div class="col-12"><label class="form-label">Hari</label><div>@foreach ([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'] as $d => $n)<input type="checkbox" class="btn-check" name="days[]" value="{{ $d }}" id="d{{ $d }}" @checked(in_array($d, old('days', [1, 2, 3, 4, 5])))><label class="btn btn-sm btn-outline-secondary me-1" for="d{{ $d }}">{{ $n }}</label>@endforeach</div>
            <div class="small text-muted mt-1">Maksimal {{ \App\Domain\Inventory\ScheduleService::MAX_RECURRING }} jadwal per pembuatan.</div></div>
    </div></div>
</div>
<div class="card-body border-top"><button class="btn btn-primary">Simpan Jadwal</button></div>
</form>
@endsection
@push('scripts')
<script>
(function () {
    const sync = () => { const m = document.querySelector('input[name=mode]:checked').value; document.querySelector('.mode-single').style.display = m === 'single' ? '' : 'none'; document.querySelector('.mode-recurring').style.display = m === 'recurring' ? '' : 'none'; };
    document.querySelectorAll('input[name=mode]').forEach(r => r.addEventListener('change', sync)); sync();
})();
</script>
@endpush
