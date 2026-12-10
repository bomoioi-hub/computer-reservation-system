@extends('layouts.app', ['title' => 'Dashboard'])
@section('content')
<x-page-head title="Dashboard Operasional" subtitle="Tugas dan reservasi yang membutuhkan tindakan">
    @can('bookings.create')<a href="{{ route('bookings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Booking Baru</a>@endcan
    @can('tickets.validate')<a href="{{ route('tickets.validate') }}" class="btn btn-outline-primary"><i class="bi bi-qr-code-scan me-1"></i>Validasi QR</a>@endcan
</x-page-head>
<div class="row g-3 mb-3">
    <div class="col-6 col-lg"><x-stat label="Booking Baru Hari Ini" icon="plus-circle" :value="$stats['new']" /></div>
    <div class="col-6 col-lg"><x-stat label="Menunggu Verifikasi" icon="hourglass-split" :value="$stats['pending_verification']" /></div>
    <div class="col-6 col-lg"><x-stat label="Siap Diterbitkan Tiket" icon="ticket-perforated" :value="$stats['to_ticket']" /></div>
    <div class="col-6 col-lg"><x-stat label="Refund Diajukan" icon="arrow-counterclockwise" :value="$stats['refunds']" /></div>
    <div class="col-12 col-lg"><x-stat label="Reservasi Layanan Hari Ini" icon="calendar-check" :value="$stats['today_service']" /></div>
</div>
<div class="row g-3">
    <div class="col-lg-6"><div class="card"><div class="card-header">Reservasi Hari Ini</div>
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Referensi</th><th>Layanan</th><th>Jam</th><th>Status</th></tr></thead><tbody>
        @forelse ($today as $b)
            @php $item = $b->items->first(); @endphp
            <tr><td><a class="mono" href="{{ route('bookings.show', $b) }}">{{ $b->reference }}</a><div class="small text-muted">{{ $b->customer->name }}</div></td><td>{{ $item?->schedule?->service?->name }}</td><td>{{ $item?->schedule?->starts_at?->format('H:i') }}</td><td><x-status :status="$b->status" /></td></tr>
        @empty <tr><td colspan="4"><x-empty text="Tidak ada reservasi untuk hari ini." /></td></tr> @endforelse
        </tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Pending Tasks</div>
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Referensi</th><th>Tindakan</th><th>Status</th></tr></thead><tbody>
        @forelse ($tasks as $b)
            <tr><td><a class="mono" href="{{ route('bookings.show', $b) }}">{{ $b->reference }}</a><div class="small text-muted">{{ $b->customer->name }}</div></td>
                <td class="small">{{ match ($b->status->value) { 'payment_verification' => 'Verifikasi bukti bayar', 'confirmed' => 'Terbitkan tiket', 'refund_requested' => 'Putuskan refund', default => '-' } }}</td>
                <td><x-status :status="$b->status" /></td></tr>
        @empty <tr><td colspan="3"><x-empty text="Tidak ada tugas tertunda." icon="check2-all" /></td></tr> @endforelse
        </tbody></table></div></div></div>
</div>
@endsection
