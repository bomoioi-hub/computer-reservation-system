@extends('layouts.app', ['title' => 'Profil'])
@section('content')
<x-page-head title="Profil Saya" :subtitle="$user->email.' · '.$user->roles->pluck('name')->implode(', ')" />
<form method="POST" action="{{ route('profile.update') }}" class="card" style="max-width:640px">@csrf @method('PUT')
<div class="card-body row g-3">
    <div class="col-md-6"><label class="form-label">Nama</label><input name="name" value="{{ old('name', $user->name) }}" class="form-control" required></div>
    <div class="col-md-6"><label class="form-label">Telepon</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="form-control"></div>
    <div class="col-12"><hr class="my-1"><div class="small text-muted">Ganti password (opsional)</div></div>
    <div class="col-12"><label class="form-label">Password saat ini</label><input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">@error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label">Password baru</label><input type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label">Ulangi password baru</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
</div><div class="card-body border-top"><button class="btn btn-primary">Simpan</button></div></form>
@endsection
