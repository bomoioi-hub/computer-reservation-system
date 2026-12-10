@extends('layouts.app', ['title' => 'Modul'])
@section('content')
<x-page-head title="Module Manager" subtitle="Aktif/nonaktif diterapkan di backend (middleware), bukan sekadar menyembunyikan menu" />
<div class="card"><div class="table-responsive"><table class="table"><thead><tr><th>Modul</th><th>Tipe</th><th>Status</th><th>Versi</th><th class="text-end">Aktif</th></tr></thead><tbody>
@foreach ($modules as $m)
    <tr><td class="fw-medium">{{ $m->name }}<div class="small text-muted">{{ $m->description }}</div>
        @if ($m->type === 'extension' && ($ext = $extensions->get($m->code)))<details class="small mt-1"><summary class="text-muted">Entitas yang direncanakan</summary><div class="mt-1">@foreach ($ext->plannedEntities() as $e)<span class="chip me-1 mb-1">{{ $e }}</span>@endforeach</div></details>@endif</td>
        <td><span class="chip">{{ $m->type }}</span></td><td><x-status :status="$m->status" /></td><td class="small">{{ $m->version ?? '-' }}</td>
        <td class="text-end">@if ($m->is_required)<span class="small text-muted">wajib</span>
            @elseif ($m->status !== 'installed')<span class="small text-muted">tidak tersedia</span>
            @else<form method="POST" action="{{ route('admin.modules.toggle', $m) }}" data-confirm="{{ $m->is_enabled ? 'Nonaktifkan' : 'Aktifkan' }} modul {{ $m->name }}?">@csrf<div class="form-check form-switch d-inline-block"><input class="form-check-input" type="checkbox" onchange="this.form.requestSubmit()" @checked($m->is_enabled)></div></form>@endif</td></tr>
@endforeach
</tbody></table></div></div>
@endsection
