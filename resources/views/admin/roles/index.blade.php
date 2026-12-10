@extends('layouts.app', ['title' => 'Role & Permission'])
@section('content')
<x-page-head title="Role & Permission" subtitle="Granular RBAC — akses diperiksa di backend untuk setiap rute">
    @can('roles.manage')<a href="{{ route('admin.roles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Role</a>@endcan
</x-page-head>
<div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Role</th><th>Deskripsi</th><th class="text-end">User</th><th class="text-end">Permission</th><th></th></tr></thead><tbody>
@foreach ($roles as $r)
    <tr><td class="fw-medium">{{ $r->name }} @if ($r->is_system)<span class="chip ms-1">sistem</span>@endif<div class="mono small text-muted">{{ $r->slug }}</div></td><td class="small">{{ $r->description }}</td><td class="text-end">{{ $r->users_count }}</td>
        <td class="text-end">{{ $r->isSuperAdmin() ? 'Semua' : $r->permissions_count }}</td>
        <td class="text-end text-nowrap">@can('roles.manage')@unless ($r->isSuperAdmin())<a href="{{ route('admin.roles.edit', $r) }}" class="btn btn-sm btn-light">Atur permission</a>@endunless
            @unless ($r->is_system)<form method="POST" action="{{ route('admin.roles.destroy', $r) }}" class="d-inline" data-confirm="Hapus role {{ $r->name }}?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>@endunless @endcan</td></tr>
@endforeach
</tbody></table></div></div>
@endsection
