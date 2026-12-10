@extends('layouts.guest', ['title' => 'Daftar'])
@section('heading')
    <h1 class="h4 fw-semibold mb-1">Buat akun pelanggan</h1>
    <p class="text-muted mb-0">Pesan layanan dan kelola tiket Anda secara mandiri.</p>
@endsection
@section('content')
<form method="POST" action="{{ route('register') }}">
    @csrf
    <div class="mb-3"><label class="form-label">Nama lengkap</label><input name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label">No. telepon</label><input name="phone" value="{{ old('phone') }}" class="form-control"></div>
    <div class="row g-2 mb-4">
        <div class="col"><label class="form-label">Kata sandi</label><input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col"><label class="form-label">Ulangi</label><input type="password" name="password_confirmation" class="form-control" required></div>
    </div>
    <button class="btn btn-primary w-100">Daftar</button>
    <p class="text-center text-muted small mt-4 mb-0">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</form>
@endsection
