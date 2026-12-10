@extends('layouts.app', ['title' => 'Role'])
@section('content')
<x-page-head :title="$role->exists ? 'Role: '.$role->name : 'Tambah Role'"><a href="{{ route('admin.roles.index') }}" class="btn btn-light">Kembali</a></x-page-head>
<form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}">@csrf @if ($role->exists) @method('PUT') @endif
<div class="card mb-3"><div class="card-body row g-3">
    <div class="col-md-5"><label class="form-label">Nama role</label><input name="name" value="{{ old('name', $role->name) }}" class="form-control" required></div>
    <div class="col-md-7"><label class="form-label">Deskripsi</label><input name="description" value="{{ old('description', $role->description) }}" class="form-control"></div>
</div></div>
<div class="card"><div class="card-header d-flex justify-content-between"><span>Matriks Permission</span><button type="button" class="btn btn-sm btn-light" onclick="document.querySelectorAll('.perm').forEach(c => c.checked = true)">Pilih semua</button></div>
<div class="table-responsive"><table class="table"><tbody>
@foreach ($groups as $group => $perms)
    <tr><td style="width:180px" class="fw-medium text-capitalize">{{ str_replace('_', ' ', $group) }}</td><td>
        @foreach ($perms as $p)<div class="form-check form-check-inline"><input class="form-check-input perm" type="checkbox" name="permissions[]" value="{{ $p->id }}" id="p{{ $p->id }}" @checked(in_array($p->id, old('permissions', $selected)))><label class="form-check-label small" for="p{{ $p->id }}" title="{{ $p->slug }}">{{ $p->name }}</label></div>@endforeach
    </td></tr>
@endforeach
</tbody></table></div>
<div class="card-body border-top"><button class="btn btn-primary">Simpan</button></div></div>
</form>
@endsection
