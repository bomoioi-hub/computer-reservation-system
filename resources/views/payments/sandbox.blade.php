@extends('layouts.app', ['title' => 'Simulator Pembayaran'])
@section('content')
<div class="mx-auto" style="max-width:520px">
    <div class="alert alert-warning"><i class="bi bi-cone-striped me-1"></i><strong>MODE SANDBOX.</strong> Halaman ini hanya simulasi. Tidak ada dana nyata yang berpindah dan tidak terhubung ke bank/PJP mana pun.</div>
    <div class="card"><div class="card-body text-center p-4">
        <div class="text-muted small">Pembayaran</div><div class="mono fs-5">{{ $payment->reference }}</div>
        <div class="display-6 fw-semibold my-3">{{ crs_money($payment->amount, $payment->currency) }}</div>
        <div class="small text-muted mb-4">Booking <span class="mono">{{ $payment->booking->reference }}</span> · metode {{ $payment->method }}</div>
        <div class="d-flex gap-2 justify-content-center">
            <form method="POST" action="{{ route('sandbox.simulate', $payment->external_reference) }}">@csrf<input type="hidden" name="status" value="paid"><button class="btn btn-success">Simulasikan Berhasil</button></form>
            <form method="POST" action="{{ route('sandbox.simulate', $payment->external_reference) }}">@csrf<input type="hidden" name="status" value="failed"><button class="btn btn-outline-danger">Simulasikan Gagal</button></form>
        </div>
    </div></div>
</div>
@endsection
