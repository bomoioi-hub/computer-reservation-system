<!DOCTYPE html>
<html lang="id"><head>@include('partials.head', ['title' => 'Instalasi'])</head>
<body>
<div class="container py-5" style="max-width:860px">
    <div class="d-flex align-items-center gap-2 mb-4"><span class="rounded-3 bg-primary d-grid text-white" style="width:40px;height:40px;place-items:center"><i class="bi bi-gear"></i></span><div><h1 class="h4 mb-0">Installation Wizard</h1><div class="text-muted small">CRS Platform v{{ config('crs.version') }} — Integrated Computer Reservation System</div></div></div>
    @foreach (['success' => 'success', 'error' => 'danger'] as $k => $c)@if (session($k))<div class="alert alert-{{ $c }}">{{ session($k) }}</div>@endif @endforeach
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <div class="card mb-3"><div class="card-header">Langkah 1–3 · Persyaratan Sistem, PHP & Ekstensi</div><ul class="list-group list-group-flush">
        @foreach ($requirements as $r)<li class="list-group-item bg-transparent d-flex justify-content-between"><span>{{ $r['label'] }}</span><span class="small {{ $r['ok'] ? 'text-success' : 'text-danger' }}">{{ $r['value'] }} <i class="bi bi-{{ $r['ok'] ? 'check-circle-fill' : 'x-circle-fill' }}"></i></span></li>@endforeach
    </ul>@unless ($allOk)<div class="card-body text-danger small">Perbaiki persyaratan yang belum terpenuhi (aktifkan ekstensi di <span class="mono">php.ini</span> XAMPP lalu restart Apache).</div>@endunless</div>

    <div class="card mb-3"><div class="card-header d-flex justify-content-between"><span>Langkah 4–5 · Konfigurasi & Uji Koneksi Database</span>@if ($dbOk)<span class="badge badge-soft-success">Terhubung</span>@endif</div><div class="card-body">
        <form method="POST" action="{{ route('install.database') }}" class="row g-2">@csrf
            <div class="col-md-6"><label class="form-label">Host</label><input name="db_host" value="{{ old('db_host', $db['host'] ?? '127.0.0.1') }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">Port</label><input name="db_port" value="{{ old('db_port', $db['port'] ?? 3306) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Nama database</label><input name="db_database" value="{{ old('db_database', $db['database'] ?? 'integrated_crs') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Username</label><input name="db_username" value="{{ old('db_username', $db['username'] ?? 'root') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Password</label><input type="password" name="db_password" class="form-control" placeholder="(kosong untuk XAMPP default)"></div>
            <div class="col-md-4"><label class="form-label">URL aplikasi</label><input name="app_url" value="{{ old('app_url', url('/')) }}" class="form-control"></div>
            <div class="col-12"><button class="btn btn-outline-primary">Uji koneksi & simpan</button></div>
        </form></div></div>

    <div class="card mb-3"><div class="card-header d-flex justify-content-between"><span>Langkah 6–7 · Migrasi & Seeder Awal</span>@if ($migrated)<span class="badge badge-soft-success">Selesai</span>@endif</div><div class="card-body">
        <form method="POST" action="{{ route('install.migrate') }}">@csrf<button class="btn btn-outline-primary" @disabled(! $dbOk)>Jalankan migrasi & seeder</button></form>
        <div class="small text-muted mt-2">Membuat seluruh tabel, 11 role bawaan, permission granular, dan registri modul.</div></div></div>

    <div class="card"><div class="card-header">Langkah 8–12 · Super Admin, Identitas, Logo & Penyelesaian</div><div class="card-body">
        <form method="POST" action="{{ route('install.finish') }}" enctype="multipart/form-data" class="row g-2">@csrf
            <div class="col-md-6"><label class="form-label">Application Name</label><input name="app_name" value="{{ old('app_name', 'CRS Platform') }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Company Name</label><input name="company_name" value="{{ old('company_name') }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Nama Super Admin</label><input name="name" value="{{ old('name') }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Email Super Admin</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Password (min. 10, huruf besar-kecil & angka)</label><input type="password" name="password" class="form-control" required autocomplete="new-password"></div>
            <div class="col-md-6"><label class="form-label">Ulangi password</label><input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
            <div class="col-md-6"><label class="form-label">Logo (opsional, PNG/JPG)</label><input type="file" name="logo" accept=".png,.jpg,.jpeg" class="form-control"></div>
            <div class="col-md-6 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="demo" value="1" id="demo"><label class="form-check-label" for="demo">Pasang data contoh (fiktif) untuk uji coba</label></div></div>
            <div class="col-12 mt-3"><button class="btn btn-primary" @disabled(! $migrated)>Selesaikan instalasi & kunci installer</button></div>
        </form></div></div>
</div>
</body></html>
