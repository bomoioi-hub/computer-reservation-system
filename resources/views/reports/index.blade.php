@extends('layouts.app', ['title' => 'Laporan'])
@section('content')
<x-page-head title="Laporan" subtitle="Ekspor ke PDF, Excel (XLSX), atau CSV">
    @can('reports.export')
    <div class="btn-group">
        @foreach (['pdf' => 'PDF', 'xlsx' => 'Excel', 'csv' => 'CSV'] as $f => $l)<a href="{{ route('reports.export', request()->query() + ['format' => $f, 'type' => $type]) }}" class="btn btn-outline-primary"><i class="bi bi-download me-1"></i>{{ $l }}</a>@endforeach
    </div>
    @endcan
</x-page-head>
<div class="card">
    <div class="card-body border-bottom"><form class="filter-bar">
        <select name="type" class="form-select">@foreach ($types as $k => $v)<option value="{{ $k }}" @selected($type === $k)>{{ $v }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control">
        <button class="btn btn-primary">Tampilkan</button></form></div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr>@foreach ($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
    @forelse ($rows as $row)<tr>@foreach ($row as $v)<td class="{{ is_float($v) ? 'text-end' : '' }}">{{ is_float($v) ? number_format($v, 0, ',', '.') : $v }}</td>@endforeach</tr>
    @empty<tr><td colspan="{{ count($headers) }}"><x-empty text="Tidak ada data pada periode ini." /></td></tr>@endforelse
    </tbody></table></div>
    <div class="card-body border-top small text-muted">Menampilkan {{ $rows->count() }} dari {{ $total }} baris. Ekspor berisi seluruh baris.</div>
</div>
@endsection
