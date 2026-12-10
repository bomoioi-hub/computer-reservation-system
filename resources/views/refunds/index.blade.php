@extends('layouts.app', ['title' => 'Refund'])
@section('content')
<x-page-head title="Refund" subtitle="Alur: diajukan → disetujui/ditolak → dieksekusi" />
<div class="card">
    <div class="card-body border-bottom"><form class="filter-bar"><select name="status" class="form-select"><option value="">Semua</option>@foreach (['requested', 'approved', 'rejected', 'executed'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter</button></form></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Referensi</th><th>Booking</th><th>Status</th><th class="text-end">Diajukan</th><th class="text-end">Disetujui</th><th style="width:340px"></th></tr></thead><tbody>
    @forelse ($refunds as $r)
        <tr><td class="mono">{{ $r->reference }}<div class="small text-muted">{{ $r->reason }}</div></td>
            <td><a href="{{ route('bookings.show', $r->booking) }}" class="mono">{{ $r->booking->reference }}</a><div class="small text-muted">{{ $r->booking->customer->name }}</div></td>
            <td><x-status :status="$r->status" />@if ($r->execution_reference)<div class="small mono text-muted">{{ $r->execution_reference }}</div>@endif</td>
            <td class="text-end">{{ crs_money($r->amount_requested) }}</td><td class="text-end">{{ $r->amount_approved ? crs_money($r->amount_approved) : '-' }}</td>
            <td>
                @if ($r->status === 'requested')@can('refunds.approve')
                    <form method="POST" action="{{ route('refunds.approve', $r) }}" class="d-flex gap-1 mb-1" data-confirm="Setujui refund ini?">@csrf<input type="number" step="0.01" name="amount" value="{{ $r->amount_requested }}" max="{{ $r->amount_requested }}" class="form-control form-control-sm"><button class="btn btn-sm btn-success text-nowrap">Setujui</button></form>
                    <form method="POST" action="{{ route('refunds.reject', $r) }}" class="d-flex gap-1">@csrf<input name="notes" class="form-control form-control-sm" placeholder="Alasan tolak" required><button class="btn btn-sm btn-outline-danger">Tolak</button></form>
                @endcan @endif
                @if ($r->status === 'approved')@can('refunds.execute')
                    <form method="POST" action="{{ route('refunds.execute', $r) }}" class="d-flex gap-1" data-confirm="Eksekusi refund {{ crs_money($r->amount_approved) }}? Pastikan dana sudah ditransfer.">@csrf<input name="execution_reference" class="form-control form-control-sm" placeholder="No. referensi transfer (opsional)"><button class="btn btn-sm btn-primary">Eksekusi</button></form>
                @endcan @endif
            </td></tr>
    @empty <tr><td colspan="6"><x-empty text="Belum ada refund." /></td></tr> @endforelse
    </tbody></table></div>
    @if ($refunds->hasPages())<div class="card-body border-top">{{ $refunds->links() }}</div>@endif
</div>
@endsection
