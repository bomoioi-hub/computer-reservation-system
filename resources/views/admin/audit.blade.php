@extends('layouts.app', ['title' => 'Audit Log'])
@section('content')
<x-page-head title="Audit Log" subtitle="Jejak perubahan konfigurasi, hak akses, dan transaksi" />
<div class="card">
    <div class="card-body border-bottom"><form class="filter-bar"><select name="action" class="form-select"><option value="">Semua aksi</option>@foreach ($actions as $a)<option @selected(request('action') === $a)>{{ $a }}</option>@endforeach</select><input name="user" value="{{ request('user') }}" class="form-control" placeholder="Email user"><input type="date" name="from" value="{{ request('from') }}" class="form-control"><input type="date" name="to" value="{{ request('to') }}" class="form-control"><button class="btn btn-outline-primary">Filter</button></form></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Objek</th><th>Perubahan</th><th>IP</th></tr></thead><tbody>
    @forelse ($logs as $l)
        <tr><td class="small text-nowrap">{{ crs_date($l->created_at, true) }}</td><td class="small">{{ $l->user?->email ?? 'Sistem' }}</td><td><span class="mono small">{{ $l->action }}</span></td><td class="small">{{ $l->auditable_type ? class_basename($l->auditable_type).' #'.$l->auditable_id : '-' }}</td>
            <td class="small" style="max-width:380px">@if ($l->old_values || $l->new_values)<details><summary class="text-muted">lihat</summary><pre class="small mb-0 text-wrap">{{ json_encode(['old' => $l->old_values, 'new' => $l->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details>@endif</td>
            <td class="small mono">{{ $l->ip_address }}</td></tr>
    @empty <tr><td colspan="6"><x-empty /></td></tr> @endforelse
    </tbody></table></div>
    @if ($logs->hasPages())<div class="card-body border-top">{{ $logs->links() }}</div>@endif
</div>
@endsection
