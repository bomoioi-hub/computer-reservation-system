@extends('layouts.guest', ['title' => 'Masuk'])
@section('heading')
    <h1 class="h4 fw-semibold mb-1">Masuk ke akun Anda</h1>
    <p class="text-muted mb-0">Gunakan email dan kata sandi yang terdaftar.</p>
@endsection
@section('content')
<form method="POST" action="{{ route('login') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg @error('email') is-invalid @enderror" required autofocus autocomplete="username">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">Kata sandi</label>
        <input id="password" type="password" name="password" class="form-control form-control-lg" required autocomplete="current-password">
    </div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label small" for="remember">Ingat saya</label></div>
    </div>
    <button class="btn btn-primary btn-lg w-100">Masuk</button>
    @if ($crs->bool('registration_enabled'))
        <p class="text-center text-muted small mt-4 mb-0">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai pelanggan</a></p>
    @endif
</form>
@endsection
