@extends('layouts.app', ['title' => 'Validasi Tiket'])
@section('content')
<x-page-head title="Validasi Tiket / Voucher" subtitle="Pindai QR dengan kamera atau masukkan nomor tiket secara manual" />
<div class="row g-3">
    <div class="col-lg-6"><div class="card"><div class="card-body">
        <div id="reader" class="mb-3 rounded-3 overflow-hidden" style="min-height:40px"></div>
        <button type="button" class="btn btn-outline-primary w-100 mb-3" id="startScan"><i class="bi bi-camera me-1"></i>Aktifkan kamera</button>
        <form method="POST" action="{{ route('tickets.validate.post') }}" id="validateForm">@csrf
            <label class="form-label">Token QR / Nomor tiket / Kode voucher</label>
            <div class="input-group input-group-lg"><input name="token" id="token" class="form-control mono" autofocus autocomplete="off" required><button class="btn btn-primary">Validasi</button></div>
        </form>
    </div></div></div>
    <div class="col-lg-6">
        @if (session('success'))
            <div class="card border-success"><div class="card-body text-center py-5"><i class="bi bi-check-circle-fill text-success" style="font-size:3rem"></i><h2 class="h4 mt-2">VALID</h2><p class="mb-0">{{ session('success') }}</p></div></div>
        @elseif (session('error'))
            <div class="card border-danger"><div class="card-body text-center py-5"><i class="bi bi-x-octagon-fill text-danger" style="font-size:3rem"></i><h2 class="h4 mt-2">DITOLAK</h2><p class="mb-0">{{ session('error') }}</p></div></div>
        @else
            <div class="card"><x-empty text="Hasil validasi akan tampil di sini." icon="qr-code" /></div>
        @endif
    </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/html5-qrcode/html5-qrcode.min.js') }}"></script>
<script>
document.getElementById('startScan').addEventListener('click', function () {
    if (!window.Html5Qrcode) { crsToast('error', 'Pustaka pemindai tidak termuat.'); return; }
    const scanner = new Html5Qrcode('reader');
    scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 240 }, function (text) {
        scanner.stop(); document.getElementById('token').value = text; document.getElementById('validateForm').submit();
    }).catch(() => crsToast('error', 'Kamera tidak dapat diakses. Gunakan input manual.'));
    this.remove();
});
</script>
@endpush
