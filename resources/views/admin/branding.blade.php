@extends('layouts.app', ['title' => 'Branding'])
@section('content')
<x-page-head title="Logo & Appearance" subtitle="Ubah identitas visual tanpa menyentuh source code" />
@include('admin.settings._tabs')
<div class="row g-3">
    <div class="col-lg-7"><div class="card"><div class="card-header">Logo Management <span class="small text-muted fw-normal">· PNG/JPG/JPEG/SVG, maks {{ config('crs.uploads.logo_max_kb') }} KB · SVG disanitasi</span></div><div class="card-body row g-3">
        @foreach ($logos as $key => $label)
            @php $url = $s->appearance($key) ? route('branding.asset', basename($s->appearance($key))) : null; @endphp
            <div class="col-md-6"><div class="form-label">{{ $label }}</div>
                <div class="logo-box mb-2">@if ($url)<img src="{{ $url }}" alt="{{ $label }}">@else<span class="text-muted small">Belum ada</span>@endif</div>
                <form method="POST" action="{{ route('admin.branding.logo.upload', $key) }}" enctype="multipart/form-data" class="d-flex gap-1">@csrf
                    <input type="file" name="file" accept=".png,.jpg,.jpeg,.svg" class="form-control form-control-sm" required><button class="btn btn-sm btn-primary">{{ $url ? 'Ganti' : 'Unggah' }}</button></form>
                @if ($url)<form method="POST" action="{{ route('admin.branding.logo.delete', $key) }}" data-confirm="Hapus {{ $label }}?" class="mt-1">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0">Hapus</button></form>@endif
            </div>
        @endforeach
    </div></div></div>
    <div class="col-lg-5"><form method="POST" action="{{ route('admin.branding.appearance') }}" class="card">@csrf @method('PUT')<div class="card-header">Appearance</div><div class="card-body row g-3">
        @foreach (['primary_color' => 'Primary', 'secondary_color' => 'Secondary', 'sidebar_color' => 'Sidebar', 'header_color' => 'Header'] as $k => $l)
            <div class="col-6"><label class="form-label">{{ $l }} Color</label><div class="d-flex gap-2"><input type="color" name="{{ $k }}" value="{{ $s->appearance($k) }}" class="form-control form-control-color swatch"><input class="form-control mono" value="{{ $s->appearance($k) }}" disabled></div></div>
        @endforeach
        <div class="col-6"><label class="form-label">Tema</label><select name="theme" class="form-select"><option value="light" @selected($s->appearance('theme') === 'light')>Light</option><option value="dark" @selected($s->appearance('theme') === 'dark')>Dark</option></select></div>
        <div class="col-6"><label class="form-label">Font</label><select name="font_family" class="form-select">@foreach ($fonts as $f)<option @selected($s->appearance('font_family') === $f)>{{ $f }}</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label">Sidebar</label><select name="sidebar_style" class="form-select"><option value="dark" @selected($s->appearance('sidebar_style') === 'dark')>Gelap (warna sidebar)</option><option value="light" @selected($s->appearance('sidebar_style') === 'light')>Terang</option></select></div>
        <div class="col-6"><label class="form-label">Halaman login</label><select name="login_layout" class="form-select"><option value="split" @selected($s->appearance('login_layout') === 'split')>Split (panel brand)</option><option value="centered" @selected($s->appearance('login_layout') === 'centered')>Centered</option></select></div>
        <div class="col-12"><label class="form-label">Headline login</label><input name="login_headline" value="{{ $s->appearance('login_headline') }}" class="form-control"></div>
        <div class="col-12"><button class="btn btn-primary w-100">Terapkan Tampilan</button></div>
    </div></form></div>
</div>
@endsection
