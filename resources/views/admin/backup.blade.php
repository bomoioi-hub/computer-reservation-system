@extends('layouts.app', ['title' => 'Backup'])
@section('content')
<x-page-head title="Backup & Maintenance" subtitle="Backup otomatis harian 01:30 via scheduler; retensi {{ $crs->get('backup_retention_days') }} hari">
    <form method="POST" action="{{ route('admin.backup.run') }}" data-confirm="Buat backup database sekarang?">@csrf<button class="btn btn-primary"><i class="bi bi-database-down me-1"></i>Backup Sekarang</button></form>
</x-page-head>
<div class="alert alert-warning small"><i class="bi bi-shield-exclamation"></i> File backup berisi data pribadi pelanggan. Simpan di lokasi aman dan <strong>jangan pernah</strong> mengunggahnya ke repository publik.</div>
<div class="card"><div class="table-responsive"><table class="table"><thead><tr><th>File</th><th>Ukuran</th><th>Dibuat</th><th></th></tr></thead><tbody>
@forelse ($files as $f)<tr><td class="mono">{{ $f['name'] }}</td><td>{{ number_format($f['size'] / 1024, 1) }} KB</td><td>{{ crs_date(\Carbon\Carbon::createFromTimestamp($f['time']), true) }}</td><td class="text-end"><a href="{{ route('admin.backup.download', $f['name']) }}" class="btn btn-sm btn-light">Unduh</a></td></tr>
@empty<tr><td colspan="4"><x-empty text="Belum ada backup." icon="database" /></td></tr>@endforelse
</tbody></table></div></div>
<div class="card mt-3"><div class="card-body small text-muted">Pemulihan: ekstrak <span class="mono">.sql.gz</span> lalu impor melalui phpMyAdmin (XAMPP) atau <span class="mono">mysql -u root nama_db &lt; backup.sql</span>. Maintenance mode dapat diaktifkan di System Settings.</div></div>
@endsection
