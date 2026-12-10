@extends('layouts.app', ['title' => 'Pembayaran'])
@section('content')
<x-page-head title="Pembayaran" subtitle="Antrean verifikasi tampil paling atas" />
<div class="card">
    <div class="card-body border-bottom"><form class="filter-bar">
        <select name="status" class="form-select"><option value="">Semua status</option>@foreach (['pending', 'awaiting_verification', 'paid', 'failed', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ str_replace('_', ' ', $s) }}</option>@endforeach</select>
        <select name="method" class="form-select"><option value="">Semua metode</option>@foreach ($methods as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filter</button></form></div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Referensi</th><th>Booking</th><th>Metode</th><th>Status</th><th class="text-end">Nominal</th><th></th></tr></thead><tbody>
        @forelse ($payments as $p)
            <tr><td class="mono">{{ $p->reference }}<div class="small text-muted">{{ crs_date($p->created_at, true) }}</div></td>
                <td><a href="{{ route('bookings.show', $p->booking) }}" class="mono">{{ $p->booking->reference }}</a><div class="small text-muted">{{ $p->booking->customer->name }}</div></td>
                <td>{{ $methods[$p->method] ?? $p->method }}</td><td><x-status :status="$p->status" /></td><td class="text-end">{{ crs_money($p->amount, $p->currency) }}</td>
                <td class="text-end text-nowrap">
                    @if ($p->proof_path)<a href="{{ route('payments.proof.show', $p) }}" target="_blank" class="btn btn-sm btn-light">Bukti</a>@endif
                    @if ($p->status === 'awaiting_verification')@can('payments.verify')
                        <form method="POST" action="{{ route('payments.verify', $p) }}" class="d-inline" data-confirm="Setujui pembayaran {{ $p->reference }}?">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-success">Setujui</button></form>
                        <a href="{{ route('bookings.show', $p->booking) }}" class="btn btn-sm btn-outline-danger">Tolak…</a>
                    @endcan @endif
                </td></tr>
        @empty <tr><td colspan="6"><x-empty text="Belum ada pembayaran." /></td></tr> @endforelse
        </tbody></table></div>
    @if ($payments->hasPages())<div class="card-body border-top">{{ $payments->links() }}</div>@endif
</div>
@endsection
