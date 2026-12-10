@extends('layouts.app', ['title' => $service->exists ? 'Ubah Layanan' : 'Tambah Layanan'])
@section('content')
<x-page-head :title="$service->exists ? 'Ubah Layanan' : 'Tambah Layanan'"><a href="{{ route('services.index') }}" class="btn btn-light">Kembali</a></x-page-head>
<form method="POST" action="{{ $service->exists ? route('services.update', $service) : route('services.store') }}" enctype="multipart/form-data">
    @csrf @if ($service->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-lg-8"><div class="card"><div class="card-body row g-3">
            <div class="col-md-4"><label class="form-label">Kode (Service ID)</label><input name="code" value="{{ old('code', $service->code) }}" class="form-control text-uppercase @error('code') is-invalid @enderror" required>@error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-8"><label class="form-label">Nama layanan</label><input name="name" value="{{ old('name', $service->name) }}" class="form-control @error('name') is-invalid @enderror" required></div>
            <div class="col-md-6"><label class="form-label">Kategori</label><select name="service_category_id" class="form-select" required>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('service_category_id', $service->service_category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select>@if ($categories->isEmpty())<div class="small text-danger mt-1">Buat <a href="{{ route('master.create', 'service-categories') }}">kategori</a> terlebih dahulu.</div>@endif</div>
            <div class="col-md-6"><label class="form-label">Lokasi</label><select name="location_id" class="form-select"><option value="">-</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('location_id', $service->location_id) == $l->id)>{{ $l->name }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="4" class="form-control">{{ old('description', $service->description) }}</textarea></div>
            <div class="col-12"><label class="form-label">Aturan layanan (satu per baris)</label><textarea name="rules_text" rows="3" class="form-control" placeholder="Contoh: Hadir 15 menit sebelum keberangkatan">{{ old('rules_text', implode("\n", $service->rules ?? [])) }}</textarea></div>
            <div class="col-12"><label class="form-label">Gambar layanan (JPG/PNG, maks 2 MB)</label><input type="file" name="images[]" multiple accept=".jpg,.jpeg,.png" class="form-control">
                @if ($service->exists && $service->images->count())<div class="d-flex flex-wrap gap-2 mt-2">@foreach ($service->images as $img)<div class="position-relative"><img src="{{ asset('storage/'.$img->path) }}" class="rounded border" style="height:70px"><button form="delimg{{ $img->id }}" class="btn btn-sm btn-danger position-absolute top-0 end-0 py-0 px-1">&times;</button></div>@endforeach</div>@endif
            </div>
        </div></div></div>
        <div class="col-lg-4"><div class="card"><div class="card-body row g-3">
            <div class="col-12"><label class="form-label">Harga dasar</label><input type="number" step="0.01" min="0" name="base_price" value="{{ old('base_price', $service->base_price) }}" class="form-control" required></div>
            <div class="col-6"><label class="form-label">Kapasitas default</label><input type="number" min="1" name="default_capacity" value="{{ old('default_capacity', $service->default_capacity) }}" class="form-control" required></div>
            <div class="col-6"><label class="form-label">Durasi (menit)</label><input type="number" min="5" name="default_duration_minutes" value="{{ old('default_duration_minutes', $service->default_duration_minutes) }}" class="form-control" required></div>
            <div class="col-6"><label class="form-label">Maks per booking</label><input type="number" min="1" name="max_per_booking" value="{{ old('max_per_booking', $service->max_per_booking) }}" class="form-control" required></div>
            <div class="col-6"><label class="form-label">Dokumen</label><select name="fulfillment_type" class="form-select"><option value="ticket" @selected(old('fulfillment_type', $service->fulfillment_type) === 'ticket')>Tiket per pax</option><option value="voucher" @selected(old('fulfillment_type', $service->fulfillment_type) === 'voucher')>Voucher per booking</option></select></div>
            <div class="col-12"><label class="form-label">Cabang</label><select name="branch_id" class="form-select"><option value="">-</option>@foreach ($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $service->branch_id) == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label">Status</label><select name="status" class="form-select">@foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'draft' => 'Draft'] as $k => $v)<option value="{{ $k }}" @selected(old('status', $service->status) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div class="col-12"><button class="btn btn-primary w-100">Simpan</button></div>
        </div></div></div>
    </div>
</form>
@if ($service->exists)@foreach ($service->images as $img)<form id="delimg{{ $img->id }}" method="POST" action="{{ route('services.images.destroy', [$service, $img]) }}">@csrf @method('DELETE')</form>@endforeach @endif
@endsection
