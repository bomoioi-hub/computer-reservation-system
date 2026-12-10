@extends('layouts.app', ['title' => 'User'])
@section('content')
<x-page-head title="User" subtitle="Akun, role, cabang, dan status">
    @can('users.create')<a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Tambah User</a>@endcan
</x-page-head>
<div class="card">
    <div class="card-body border-bottom"><form class="filter-bar"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama / email"><select name="role" class="form-select"><option value="">Semua role</option>@foreach ($roles as $r)<option value="{{ $r->slug }}" @selected(request('role') === $r->slug)>{{ $r->name }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter</button></form></div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Nama</th><th>Role</th><th>Cabang</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead><tbody>
    @foreach ($users as $u)
        <tr><td class="fw-medium">{{ $u->name }}<div class="small text-muted">{{ $u->email }}</div></td><td>@foreach ($u->roles as $r)<span class="badge {{ $r->isSuperAdmin() ? 'badge-soft-danger' : 'badge-soft-primary' }} me-1">{{ $r->name }}</span>@endforeach</td>
            <td>{{ $u->branch?->name ?? 'Semua' }}</td><td class="small">{{ $u->last_login_at ? crs_date($u->last_login_at, true) : '-' }}</td><td><x-status :status="$u->is_active ? 'active' : 'inactive'" /></td>
            <td class="text-end text-nowrap">@if (! $u->isSuperAdmin() || auth()->user()->isSuperAdmin())
                @can('users.update')<a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-light">Ubah</a>@endcan
                @can('users.deactivate')@if ($u->id !== auth()->id())<form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="d-inline" data-confirm="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $u->name }}?">@csrf<button class="btn btn-sm btn-light">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif @endcan
            @endif</td></tr>
    @endforeach
    </tbody></table></div>
    @if ($users->hasPages())<div class="card-body border-top">{{ $users->links() }}</div>@endif
</div>
@endsection
