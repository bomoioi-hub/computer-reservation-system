@extends('layouts.app', ['title' => 'Security'])
@section('content')
<x-page-head title="Security Monitoring" />
<div class="row g-3 mb-3">
    <div class="col-md-3"><x-stat label="Login gagal (7 hari)" icon="shield-exclamation" :value="$failed->count()" /></div>
    <div class="col-md-3"><x-stat label="Sesi aktif (2 jam)" icon="people" :value="$sessions" /></div>
    <div class="col-md-3"><x-stat label="Token API" icon="key" :value="$tokens" /></div>
    <div class="col-md-3"><x-stat label="Super Admin" icon="person-lock" :value="$superAdmins->count()" /></div>
</div>
<div class="row g-3">
    <div class="col-lg-5"><div class="card mb-3"><div class="card-header">Pemeriksaan Konfigurasi</div><ul class="list-group list-group-flush">
        @foreach ($checks as [$label, $ok])<li class="list-group-item bg-transparent d-flex justify-content-between"><span>{{ $label }}</span>@if ($ok)<i class="bi bi-check-circle-fill text-success"></i>@else<i class="bi bi-exclamation-triangle-fill text-warning"></i>@endif</li>@endforeach
    </ul></div>
    <div class="card"><div class="card-header">IP dengan login gagal terbanyak (24 jam)</div><ul class="list-group list-group-flush">
        @forelse ($failedByIp as $r)<li class="list-group-item bg-transparent d-flex justify-content-between"><span class="mono">{{ $r->ip_address }}</span><strong>{{ $r->c }}</strong></li>@empty<li class="list-group-item"><x-empty text="Tidak ada." icon="check2" /></li>@endforelse
    </ul></div></div>
    <div class="col-lg-7"><div class="card mb-3"><div class="card-header">Perubahan Hak Akses Terbaru</div><ul class="list-group list-group-flush">
        @forelse ($privilegeChanges as $l)<li class="list-group-item bg-transparent small d-flex justify-content-between"><span><span class="mono">{{ $l->action }}</span> oleh {{ $l->user?->email ?? 'sistem' }}</span><span class="text-muted">{{ crs_date($l->created_at, true) }}</span></li>@empty<li class="list-group-item"><x-empty /></li>@endforelse
    </ul></div>
    <div class="card"><div class="card-header">Login Gagal Terakhir</div><div class="table-responsive"><table class="table"><tbody>
        @forelse ($failed->take(15) as $l)<tr><td class="small">{{ crs_date($l->created_at, true) }}</td><td class="small">{{ $l->new_values['email'] ?? '-' }}</td><td class="small mono">{{ $l->ip_address }}</td></tr>@empty<tr><td><x-empty /></td></tr>@endforelse
    </tbody></table></div></div></div>
</div>
@endsection
