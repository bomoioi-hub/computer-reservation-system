@extends('layouts.app', ['title' => $def['title']])
@php $listFields = array_filter($def['fields'], fn ($f) => ! empty($f['list'])); @endphp
@section('content')
<x-page-head :title="$def['title']">
    @can($def['manage'])<a href="{{ route('master.create', $resource) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah</a>@endcan
</x-page-head>
<div class="card">
    <div class="card-body border-bottom"><form class="filter-bar"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama / kode"><button class="btn btn-outline-primary">Cari</button></form></div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr>@foreach ($listFields as $f)<th>{{ $f['label'] }}</th>@endforeach @if (collect($def['fields'])->contains('name', 'is_active'))<th>Aktif</th>@endif<th></th></tr></thead><tbody>
    @forelse ($items as $item)
        <tr>@foreach ($listFields as $f)
                @php $v = isset($f['display']) ? $f['display']($item) : $item->{$f['name']}; @endphp
                <td>@if ($f['name'] === 'status')<x-status :status="$v" />@elseif ($f['name'] === 'code')<span class="mono">{{ $v }}</span>@elseif (($f['type'] ?? '') === 'select' && ! isset($f['display']) && is_array($f['options']))<span>{{ $f['options'][$v] ?? $v }}</span>@else{{ $v }}@endif</td>
            @endforeach
            @if (collect($def['fields'])->contains('name', 'is_active'))<td><x-status :status="$item->is_active ? 'active' : 'inactive'" /></td>@endif
            <td class="text-end text-nowrap">
                @if (! empty($def['show']))<a href="{{ route($def['show'], $item) }}" class="btn btn-sm btn-light">Detail</a>@endif
                @can($def['manage'])<a href="{{ route('master.edit', [$resource, $item->id]) }}" class="btn btn-sm btn-light">Ubah</a>
                <form method="POST" action="{{ route('master.destroy', [$resource, $item->id]) }}" class="d-inline" data-confirm="Hapus data ini? Data yang sudah dipakai transaksi akan dinonaktifkan.">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>@endcan
            </td></tr>
    @empty <tr><td colspan="{{ count($listFields) + 2 }}"><x-empty /></td></tr> @endforelse
    </tbody></table></div>
    @if ($items->hasPages())<div class="card-body border-top">{{ $items->links() }}</div>@endif
</div>
@endsection
