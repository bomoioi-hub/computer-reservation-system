@extends('layouts.app', ['title' => 'Integrasi & API'])
@section('content')
<x-page-head title="API Integration" subtitle="Status jujur: hanya 'active' bila benar-benar terhubung dan teruji" />
@if (session('token'))<div class="alert alert-success"><div class="fw-semibold mb-1">Token API baru (salin sekarang):</div><code class="d-block text-break">{{ session('token') }}</code></div>@endif
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mb-3"><div class="card-header">Adapter Eksternal</div><ul class="list-group list-group-flush">
            @foreach ($integrations as $key => $i)<li class="list-group-item bg-transparent"><div class="d-flex justify-content-between"><strong>{{ $i['name'] }}</strong>
                @php $status = $key === 'smtp' ? ($crs->bool('mail_enabled') ? 'configured' : 'not configured') : $i['status']; @endphp
                <span class="badge badge-soft-{{ ['sandbox' => 'warning', 'planned' => 'info', 'configured' => 'success'][$status] ?? 'secondary' }}">{{ strtoupper($status) }}</span></div><div class="small text-muted">{{ $i['note'] }}</div></li>@endforeach
        </ul></div>
        <div class="card"><div class="card-header">Adapter Pembayaran</div><ul class="list-group list-group-flush">
            @foreach ($adapters as $method => $a)<li class="list-group-item bg-transparent d-flex justify-content-between"><span>{{ $a->label() }}<div class="small text-muted mono">{{ $a::class }}</div></span>@if ($a->isSandbox())<span class="badge badge-soft-warning">SANDBOX</span>@else<span class="badge badge-soft-success">MANUAL / AKTIF</span>@endif</li>@endforeach
        </ul></div>
    </div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Token API (Sanctum)</div><div class="card-body border-bottom">
        <form method="POST" action="{{ route('admin.integrations.tokens.store') }}" class="row g-2">@csrf
            <div class="col-md-6"><select name="user_id" class="form-select" required>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }} — {{ $u->email }}</option>@endforeach</select></div>
            <div class="col-md-4"><input name="name" class="form-control" placeholder="Nama token" required></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Buat</button></div>
        </form><div class="small text-muted mt-2">Token mewarisi permission user pemiliknya. Dokumentasi: <span class="mono">docs/developer/api.md</span> · Base URL: <span class="mono">{{ url('/api/v1') }}</span></div></div>
        <div class="table-responsive"><table class="table"><thead><tr><th>Nama</th><th>User</th><th>Terakhir dipakai</th><th></th></tr></thead><tbody>
        @forelse ($tokens as $t)<tr><td>{{ $t->name }}</td><td class="small">{{ $t->tokenable?->email }}</td><td class="small">{{ $t->last_used_at ? crs_date($t->last_used_at, true) : '-' }}</td><td class="text-end"><form method="POST" action="{{ route('admin.integrations.tokens.destroy', $t) }}" data-confirm="Cabut token ini?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger">Cabut</button></form></td></tr>
        @empty<tr><td colspan="4"><x-empty text="Belum ada token." icon="key" /></td></tr>@endforelse
        </tbody></table></div></div></div>
</div>
@endsection
