@extends('layouts.app', ['title' => 'User'])
@section('content')
<x-page-head :title="$user->exists ? 'Ubah User' : 'Tambah User'"><a href="{{ route('admin.users.index') }}" class="btn btn-light">Kembali</a></x-page-head>
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card" style="max-width:820px">@csrf @if ($user->exists) @method('PUT') @endif
<div class="card-body row g-3">
    <div class="col-md-6"><label class="form-label">Nama</label><input name="name" value="{{ old('name', $user->name) }}" class="form-control" required></div>
    <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label">Telepon</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Cabang (batasan data)</label><select name="branch_id" class="form-select"><option value="">Semua cabang</option>@foreach ($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $user->branch_id) == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
    <div class="col-12"><label class="form-label">Role</label><div class="row g-2">@php $sel = old('roles', $user->exists ? $user->roles->pluck('id')->all() : []); @endphp
        @foreach ($roles as $r)<div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="roles[]" value="{{ $r->id }}" id="r{{ $r->id }}" @checked(in_array($r->id, $sel))><label class="form-check-label" for="r{{ $r->id }}">{{ $r->name }}</label></div></div>@endforeach</div>
        @error('roles')<div class="text-danger small">{{ $message }}</div>@enderror @error('roles.*')<div class="text-danger small">Role tidak diizinkan.</div>@enderror</div>
    <div class="col-md-6"><label class="form-label">Password {{ $user->exists ? '(kosongkan jika tidak diubah)' : '' }}</label><input type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label">Ulangi password</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" @checked(old('is_active', $user->is_active ?? true))><label class="form-check-label" for="act">Aktif</label></div></div>
</div><div class="card-body border-top"><button class="btn btn-primary">Simpan</button></div></form>
@endsection
